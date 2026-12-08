<?php

namespace App\Controllers;

use App\Libraries\MidtransException;
use App\Libraries\MidtransSnapClient;
use App\Models\FineModel;
use App\Models\UserModel;

class FineController extends BaseController
{
    public function index()
    {
        return view('fines/index', [
            'title' => 'Denda Saya',
            'fines' => (new FineModel())->getFinesDetail((int) session()->get('user_id')),
        ]);
    }

    public function pay(int $id)
    {
        $fineModel = new FineModel();
        $userId     = (int) session()->get('user_id');
        $fine       = null;
        foreach ($fineModel->getFinesDetail($userId) as $detail) {
            if ((int) $detail['id'] === $id) {
                $fine = $detail;
                break;
            }
        }

        if (!$fine) {
            return redirect()->to('/fines')->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to('/fines')->with('success', 'Denda ini sudah lunas.');
        }

        if ($fine['midtrans_transaction_status'] === 'pending' && $fine['midtrans_redirect_url']) {
            return redirect()->to($fine['midtrans_redirect_url']);
        }

        if ($fine['midtrans_transaction_status'] === 'creating') {
            return redirect()->to('/fines')->with('error', 'Pembayaran sebelumnya masih diproses. Muat ulang halaman beberapa saat lagi.');
        }

        $user = (new UserModel())->find($userId);
        if (!$user) {
            return redirect()->to('/fines')->with('error', 'Data anggota tidak ditemukan.');
        }

        $orderId = 'FINE-' . $id . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
        if (!$fineModel->update($id, [
            'midtrans_order_id'           => $orderId,
            'midtrans_transaction_status' => 'creating',
            'midtrans_snap_token'         => null,
            'midtrans_redirect_url'       => null,
        ])) {
            log_message('error', 'Gagal menyimpan order pembayaran denda ' . $id . ': ' . json_encode($fineModel->errors()));
            return redirect()->to('/fines')->with('error', 'Pembayaran belum dapat diproses. Silakan coba kembali.');
        }

        try {
            $payment = (new MidtransSnapClient())->createPayment($orderId, [
                'name'   => (string) $user['nama'],
                'email'  => (string) $user['email'],
                'title'  => (string) $fine['judul_buku'],
                'amount' => (int) $fine['jumlah_denda'],
            ]);

            $db = \Config\Database::connect();
            $db->table('fines')
                ->where('id', $id)
                ->where('midtrans_order_id', $orderId)
                ->update([
                    'midtrans_snap_token'   => $payment['token'],
                    'midtrans_redirect_url' => $payment['redirect_url'],
                ]);

            if ($db->affectedRows() !== 1) {
                log_message('error', 'Gagal menyimpan tautan pembayaran Midtrans untuk denda ' . $id);
                return redirect()->to('/fines')->with('error', 'Transaksi terbentuk, tetapi tautan pembayaran gagal disimpan. Hubungi administrator.');
            }

            $db->table('fines')
                ->where('id', $id)
                ->where('midtrans_order_id', $orderId)
                ->where('midtrans_transaction_status', 'creating')
                ->update(['midtrans_transaction_status' => 'pending']);

            return redirect()->to($payment['redirect_url']);
        } catch (MidtransException $exception) {
            \Config\Database::connect()->table('fines')
                ->where('id', $id)
                ->where('midtrans_order_id', $orderId)
                ->where('midtrans_transaction_status', 'creating')
                ->update(['midtrans_transaction_status' => 'failed']);
            log_message('error', 'Midtrans gagal membuat pembayaran denda ' . $id . ': ' . $exception->getMessage());

            return redirect()->to('/fines')->with('error', 'Payment gateway belum dapat memproses pembayaran. Periksa konfigurasi dan coba lagi.');
        }
    }

    public function notification()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Notifikasi tidak valid.']);
        }

        $required = ['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'];
        foreach ($required as $field) {
            if (!isset($payload[$field]) || !is_scalar($payload[$field])) {
                return $this->response->setStatusCode(400)->setJSON(['error' => 'Notifikasi tidak lengkap.']);
            }
        }

        $config = config('Midtrans');
        if ($config->serverKey === '') {
            log_message('error', 'Notifikasi Midtrans ditolak karena MIDTRANS_SERVER_KEY belum dikonfigurasi.');
            return $this->response->setStatusCode(503)->setJSON(['error' => 'Konfigurasi payment gateway belum tersedia.']);
        }

        $expectedSignature = hash(
            'sha512',
            (string) $payload['order_id'] .
            (string) $payload['status_code'] .
            (string) $payload['gross_amount'] .
            $config->serverKey
        );

        if (!hash_equals($expectedSignature, (string) $payload['signature_key'])) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Signature notifikasi tidak valid.']);
        }

        $fineModel = new FineModel();
        $fine      = $fineModel->where('midtrans_order_id', (string) $payload['order_id'])->first();
        if (!$fine) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Transaksi denda tidak ditemukan.']);
        }

        if ((int) $payload['gross_amount'] !== (int) $fine['jumlah_denda']) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Nominal pembayaran tidak sesuai.']);
        }

        $transactionStatus = (string) $payload['transaction_status'];
        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && ($payload['fraud_status'] ?? '') === 'accept');

        $changes = [];
        if ($fine['status_bayar'] !== 'lunas') {
            $changes['midtrans_transaction_status'] = $transactionStatus;

            if ($isPaid) {
                $changes['status_bayar']       = 'lunas';
                $changes['midtrans_paid_at']   = date('Y-m-d H:i:s');
            }
        }

        if (isset($payload['payment_type']) && is_scalar($payload['payment_type'])) {
            $changes['midtrans_payment_type'] = (string) $payload['payment_type'];
        }

        if ($changes !== [] && !$fineModel->update($fine['id'], $changes)) {
            log_message('error', 'Gagal memperbarui status notifikasi Midtrans untuk denda ' . $fine['id']);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Status pembayaran gagal disimpan.']);
        }

        return $this->response->setJSON(['status' => 'ok']);
    }
}
