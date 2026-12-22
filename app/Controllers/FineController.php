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
        $back      = $this->backUrl();
        $fineModel = new FineModel();
        $userId    = (int) session()->get('user_id');
        $fine      = $this->findOwnFine($id, $userId);

        if (!$fine) {
            return redirect()->to($back)->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to($back)->with('success', 'Denda ini sudah lunas.');
        }

        if ($fine['midtrans_transaction_status'] === 'pending' && $fine['midtrans_redirect_url']) {
            return redirect()->to($fine['midtrans_redirect_url']);
        }

        if ($fine['midtrans_transaction_status'] === 'creating') {
            return redirect()->to($back)->with('error', 'Pembayaran sebelumnya masih diproses. Muat ulang halaman beberapa saat lagi.');
        }

        $user = (new UserModel())->find($userId);
        if (!$user) {
            return redirect()->to($back)->with('error', 'Data anggota tidak ditemukan.');
        }

        $orderId = 'FINE-' . $id . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
        if (!$fineModel->update($id, [
            'midtrans_order_id'           => $orderId,
            'midtrans_transaction_status' => 'creating',
            'midtrans_snap_token'         => null,
            'midtrans_redirect_url'       => null,
        ])) {
            log_message('error', 'Gagal menyimpan order pembayaran denda ' . $id . ': ' . json_encode($fineModel->errors()));
            return redirect()->to($back)->with('error', 'Pembayaran belum dapat diproses. Silakan coba kembali.');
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
                return redirect()->to($back)->with('error', 'Transaksi terbentuk, tetapi tautan pembayaran gagal disimpan. Hubungi administrator.');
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

            return redirect()->to($back)->with('error', 'Payment gateway belum dapat memproses pembayaran. Periksa konfigurasi dan coba lagi.');
        }
    }

    /**
     * Tombol "Periksa status": tanya langsung ke Midtrans.
     * Berguna di localhost, saat Midtrans tidak bisa mengirim notifikasi ke server ini.
     */
    public function sync(int $id)
    {
        $back = $this->backUrl();
        $fine = $this->findOwnFine($id, (int) session()->get('user_id'));

        if (!$fine) {
            return redirect()->to($back)->with('error', 'Data denda tidak ditemukan.');
        }

        $hasil = $this->syncFine($fine);

        return redirect()->to($back)->with($hasil['tipe'], $hasil['pesan']);
    }

    /**
     * Tujuan "finish" Midtrans: pengguna kembali ke sini setelah selesai di halaman pembayaran.
     * Status diperiksa langsung ke Midtrans, lalu pengguna dikembalikan ke Area Anggota.
     */
    public function returned()
    {
        $userId  = (int) session()->get('user_id');
        $orderId = (string) $this->request->getGet('order_id');

        $diperiksa = 0;
        $lunas     = false;

        foreach ((new FineModel())->getFinesDetail($userId) as $fine) {
            if ($fine['status_bayar'] === 'lunas' || empty($fine['midtrans_order_id'])) {
                continue;
            }
            if ($orderId !== '' && $fine['midtrans_order_id'] !== $orderId) {
                continue;
            }
            if ($orderId === '' && $fine['midtrans_transaction_status'] !== 'pending') {
                continue;
            }

            $diperiksa++;
            if ($this->syncFine($fine)['lunas']) {
                $lunas = true;
            }
        }

        $redirect = redirect()->to($this->homeUrl());

        if ($lunas) {
            return $redirect->with('success', 'Pembayaran denda berhasil. Terima kasih.');
        }
        if ($diperiksa > 0) {
            return $redirect->with('info', 'Pembayaran belum terkonfirmasi. Jika Anda sudah membayar, tunggu sebentar lalu klik Periksa status.');
        }

        return $redirect;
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

        if (!$this->applyTransaction($fine, $payload)) {
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Status pembayaran gagal disimpan.']);
        }

        return $this->response->setJSON(['status' => 'ok']);
    }

    /* ---------------------------------------------------------------
     * Helper
     * ------------------------------------------------------------- */

    // Tujuan setelah aksi: beranda (#anggota) bila dipanggil dari one-page, selain itu /fines
    private function backUrl(): string
    {
        return $this->request->getPost('kembali') === 'home' ? $this->homeUrl() : '/fines';
    }

    private function homeUrl(): string
    {
        return rtrim(base_url(), '/') . '/#anggota';
    }

    private function findOwnFine(int $id, int $userId): ?array
    {
        foreach ((new FineModel())->getFinesDetail($userId) as $detail) {
            if ((int) $detail['id'] === $id) {
                return $detail;
            }
        }

        return null;
    }

    private function isPaid(array $payload): bool
    {
        $status = (string) ($payload['transaction_status'] ?? '');

        return $status === 'settlement'
            || ($status === 'capture' && ($payload['fraud_status'] ?? '') === 'accept');
    }

    /**
     * Terapkan data transaksi Midtrans ke baris denda.
     * Dipakai oleh notifikasi (sudah diverifikasi signature) dan sinkronisasi status (API server-to-server).
     */
    private function applyTransaction(array $fine, array $payload): bool
    {
        $changes = [];

        if ($fine['status_bayar'] !== 'lunas') {
            $changes['midtrans_transaction_status'] = (string) ($payload['transaction_status'] ?? '');

            if ($this->isPaid($payload)) {
                $changes['status_bayar']     = 'lunas';
                $changes['midtrans_paid_at'] = date('Y-m-d H:i:s');
            }
        }

        if (isset($payload['payment_type']) && is_scalar($payload['payment_type'])) {
            $changes['midtrans_payment_type'] = (string) $payload['payment_type'];
        }

        if ($changes === []) {
            return true;
        }

        $fineModel = new FineModel();
        if (!$fineModel->update($fine['id'], $changes)) {
            log_message('error', 'Gagal memperbarui status pembayaran Midtrans untuk denda ' . $fine['id']);
            return false;
        }

        return true;
    }

    /**
     * @return array{tipe: string, pesan: string, lunas: bool}
     */
    private function syncFine(array $fine): array
    {
        if ($fine['status_bayar'] === 'lunas') {
            return ['tipe' => 'success', 'pesan' => 'Denda ini sudah lunas.', 'lunas' => true];
        }

        if (empty($fine['midtrans_order_id'])) {
            return ['tipe' => 'error', 'pesan' => 'Belum ada transaksi pembayaran untuk denda ini.', 'lunas' => false];
        }

        try {
            $payload = (new MidtransSnapClient())->transactionStatus((string) $fine['midtrans_order_id']);
        } catch (MidtransException $exception) {
            log_message('error', 'Gagal memeriksa status Midtrans denda ' . $fine['id'] . ': ' . $exception->getMessage());
            return ['tipe' => 'error', 'pesan' => 'Status pembayaran belum dapat diperiksa. Coba lagi beberapa saat.', 'lunas' => false];
        }

        if (empty($payload['transaction_status'])) {
            return ['tipe' => 'info', 'pesan' => 'Pembayaran belum diterima. Selesaikan pembayaran di halaman Midtrans, lalu periksa lagi.', 'lunas' => false];
        }

        // Pastikan transaksi cocok dengan denda ini
        if ((string) ($payload['order_id'] ?? '') !== (string) $fine['midtrans_order_id']
            || (int) ($payload['gross_amount'] ?? 0) !== (int) $fine['jumlah_denda']) {
            log_message('error', 'Data status Midtrans tidak cocok untuk denda ' . $fine['id']);
            return ['tipe' => 'error', 'pesan' => 'Data transaksi tidak cocok. Hubungi administrator.', 'lunas' => false];
        }

        if (!$this->applyTransaction($fine, $payload)) {
            return ['tipe' => 'error', 'pesan' => 'Status pembayaran gagal disimpan. Coba lagi.', 'lunas' => false];
        }

        if ($this->isPaid($payload)) {
            return ['tipe' => 'success', 'pesan' => 'Pembayaran denda berhasil. Terima kasih.', 'lunas' => true];
        }

        $status = (string) $payload['transaction_status'];
        if ($status === 'pending') {
            return ['tipe' => 'info', 'pesan' => 'Pembayaran masih menunggu. Selesaikan pembayaran di halaman Midtrans.', 'lunas' => false];
        }

        return ['tipe' => 'error', 'pesan' => 'Pembayaran tidak berhasil (status: ' . $status . '). Anda bisa membayar lagi.', 'lunas' => false];
    }
}