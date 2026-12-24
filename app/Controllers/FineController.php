<?php

namespace App\Controllers;

use App\Libraries\MidtransException;
use App\Libraries\MidtransSnapClient;
use App\Models\FineModel;
use App\Models\UserModel;
use Config\Payment;

class FineController extends BaseController
{
    public function index()
    {
        return view('fines/index', [
            'title'   => 'Denda Saya',
            'fines'   => (new FineModel())->getFinesDetail((int) session()->get('user_id')),
            'payment' => config('Payment'),
        ]);
    }

    /**
     * Halaman pembayaran denda menggunakan QR Code DANA.
     */
    public function checkout(int $id)
    {
        $userId = (int) session()->get('user_id');
        $fine   = $this->findOwnFine($id, $userId);
        $back   = $this->backUrlFromQuery();

        if (!$fine) {
            return redirect()->to($back)->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to($back)->with('success', 'Denda ini sudah lunas.');
        }

        $fineModel = new FineModel();
        if (empty($fine['midtrans_order_id']) || !str_starts_with((string) $fine['midtrans_order_id'], 'DANA-')) {
            $orderId = $this->generateOrderId($id);
            $current = (string) ($fine['midtrans_transaction_status'] ?? '');
            $data    = [
                'midtrans_order_id'     => $orderId,
                'midtrans_payment_type' => 'dana_qr',
            ];

            if (!in_array($current, ['waiting_verification', 'rejected'], true)) {
                $data['midtrans_transaction_status'] = 'awaiting_proof';
                $data['midtrans_snap_token']         = null;
                $data['midtrans_redirect_url']       = null;
            }

            if ($fineModel->update($id, $data)) {
                $fine = $this->findOwnFine($id, $userId) ?? $fine;
            }
        }

        $user    = (new UserModel())->find($userId);
        $payment = config('Payment');
        $kembali = $this->request->getGet('kembali') === 'home' ? 'home' : 'fines';

        return view('fines/pay', [
            'title'   => 'Bayar Denda via QR Code DANA',
            'fine'    => $fine,
            'user'    => $user,
            'payment' => $payment,
            'kembali' => $kembali,
        ]);
    }

    /**
     * Memulai pembayaran denda dan mengarahkan anggota ke halaman QR Code DANA.
     */
    public function pay(int $id)
    {
        $back    = $this->backUrl();
        $kembali = $this->request->getPost('kembali') === 'home' ? 'home' : 'fines';
        $userId  = (int) session()->get('user_id');
        $fine    = $this->findOwnFine($id, $userId);

        if (!$fine) {
            return redirect()->to($back)->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to($back)->with('success', 'Denda ini sudah lunas.');
        }

        if (empty($fine['midtrans_order_id']) || !str_starts_with((string) $fine['midtrans_order_id'], 'DANA-')) {
            $orderId = $this->generateOrderId($id);
            $current = (string) ($fine['midtrans_transaction_status'] ?? '');
            $data    = [
                'midtrans_order_id'     => $orderId,
                'midtrans_payment_type' => 'dana_qr',
            ];

            if (!in_array($current, ['waiting_verification', 'rejected'], true)) {
                $data['midtrans_transaction_status'] = 'awaiting_proof';
                $data['midtrans_snap_token']         = null;
                $data['midtrans_redirect_url']       = null;
            }

            if (!(new FineModel())->update($id, $data)) {
                log_message('error', 'Gagal membuat kode pembayaran DANA untuk denda ' . $id);
                return redirect()->to($back)->with('error', 'Pembayaran belum dapat diproses. Silakan coba kembali.');
            }
        }

        $query = $kembali === 'home' ? '?kembali=home' : '';
        return redirect()->to(site_url('fines/pay/' . $id) . $query);
    }

    /**
     * Menerima konfirmasi transfer DANA beserta bukti pembayaran dari anggota.
     */
    public function confirm(int $id)
    {
        $userId  = (int) session()->get('user_id');
        $kembali = $this->request->getPost('kembali') === 'home' ? 'home' : 'fines';
        $back    = $kembali === 'home' ? $this->homeUrl() : site_url('fines');
        $payUrl  = site_url('fines/pay/' . $id) . ($kembali === 'home' ? '?kembali=home' : '');
        $fine    = $this->findOwnFine($id, $userId);

        if (!$fine) {
            return redirect()->to($back)->with('error', 'Data denda tidak ditemukan.');
        }

        if ($fine['status_bayar'] === 'lunas') {
            return redirect()->to($back)->with('success', 'Denda ini sudah lunas.');
        }

        if (($fine['midtrans_transaction_status'] ?? '') === 'waiting_verification') {
            return redirect()->to($payUrl)->with('info', 'Bukti pembayaran Anda sedang menunggu verifikasi admin.');
        }

        $payment = config('Payment');

        $namaPengirim = trim((string) $this->request->getPost('nama_pengirim'));
        $catatan      = trim((string) $this->request->getPost('catatan_pembayaran'));

        if (mb_strlen($namaPengirim) < 2 || mb_strlen($namaPengirim) > 100) {
            return redirect()->to($payUrl)->withInput()->with('error', 'Nama pengirim / akun DANA wajib diisi (2–100 karakter).');
        }

        if (mb_strlen($catatan) > 255) {
            return redirect()->to($payUrl)->withInput()->with('error', 'Catatan / nomor referensi maksimal 255 karakter.');
        }

        $file = $this->request->getFile('bukti_pembayaran');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            $errMsg = $file ? $file->getErrorString() : 'File tidak ditemukan.';
            return redirect()->to($payUrl)->withInput()->with('error', 'Bukti transfer wajib diunggah (' . $errMsg . ').');
        }

        if ($file->getSizeByUnit('kb') > $payment->maxUploadKb) {
            return redirect()->to($payUrl)->withInput()->with('error', 'Ukuran bukti transfer maksimal ' . ($payment->maxUploadKb / 1024) . ' MB.');
        }

        $mime = (string) $file->getMimeType();
        if (!in_array($mime, $payment->allowedMimeTypes, true)) {
            return redirect()->to($payUrl)->withInput()->with('error', 'Format bukti transfer harus JPG, PNG, atau WEBP.');
        }

        $ext = strtolower((string) ($file->guessExtension() ?: $file->getClientExtension()));
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if (!in_array($ext, $payment->allowedExtensions, true)) {
            return redirect()->to($payUrl)->withInput()->with('error', 'Ekstensi file bukti transfer tidak didukung.');
        }

        $uploadDir = $payment->uploadDir;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            log_message('error', 'Gagal membuat direktori upload bukti denda: ' . $uploadDir);
            return redirect()->to($payUrl)->withInput()->with('error', 'Folder penyimpanan bukti transfer tidak tersedia. Hubungi admin.');
        }

        $newName = 'dana-' . $id . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!$file->move($uploadDir, $newName)) {
            log_message('error', 'Gagal memindahkan file bukti transfer denda ' . $id);
            return redirect()->to($payUrl)->withInput()->with('error', 'Bukti transfer gagal disimpan. Silakan coba lagi.');
        }

        // Hapus bukti lama jika anggota mengunggah ulang setelah ditolak
        $oldProof = (string) ($fine['bukti_pembayaran'] ?? '');
        if ($oldProof !== '') {
            $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename($oldProof);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $orderId = !empty($fine['midtrans_order_id']) && str_starts_with((string) $fine['midtrans_order_id'], 'DANA-')
            ? (string) $fine['midtrans_order_id']
            : $this->generateOrderId($id);

        $updateData = [
            'midtrans_order_id'           => $orderId,
            'midtrans_transaction_status' => 'waiting_verification',
            'midtrans_payment_type'       => 'dana_qr',
            'midtrans_snap_token'         => null,
            'midtrans_redirect_url'       => null,
            'bukti_pembayaran'            => $newName,
            'nama_pengirim'               => $namaPengirim,
            'catatan_pembayaran'          => $catatan !== '' ? $catatan : null,
            'dibayar_pada'                => date('Y-m-d H:i:s'),
            'catatan_admin'               => null,
            'diverifikasi_oleh'           => null,
            'diverifikasi_pada'           => null,
        ];

        $fineModel = new FineModel();
        if (!$fineModel->update($id, $updateData)) {
            @unlink($uploadDir . DIRECTORY_SEPARATOR . $newName);
            log_message('error', 'Gagal menyimpan konfirmasi DANA denda ' . $id . ': ' . json_encode($fineModel->errors()));
            return redirect()->to($payUrl)->withInput()->with('error', 'Konfirmasi pembayaran gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->to($back)->with('success', 'Bukti pembayaran DANA berhasil dikirim. Admin akan segera memverifikasi pembayaran Anda.');
    }

    /**
     * Menampilkan gambar bukti pembayaran secara aman hanya untuk pemilik denda atau admin.
     */
    public function proof(int $id)
    {
        $userId  = (int) session()->get('user_id');
        $isAdmin = session()->get('peran') === 'admin';

        $fine = $isAdmin
            ? (new FineModel())->find($id)
            : $this->findOwnFine($id, $userId);

        if (!$fine || empty($fine['bukti_pembayaran'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Bukti pembayaran tidak ditemukan.');
        }

        $payment  = config('Payment');
        $baseDir  = realpath($payment->uploadDir);
        $filePath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . basename((string) $fine['bukti_pembayaran'])) : false;

        if (!$baseDir || !$filePath || !str_starts_with($filePath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File bukti pembayaran tidak ditemukan.');
        }

        $mime = mime_content_type($filePath) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($filePath));
    }

    /**
     * Tombol "Periksa status": memeriksa status pembayaran DANA QR (database)
     * atau fallback ke Midtrans bila transaksi lama berasal dari Midtrans.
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
     * Tujuan "finish" untuk transaksi lama Midtrans.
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

    /**
     * Webhook Midtrans (dipertahankan untuk kompatibilitas mundur).
     */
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

    private function generateOrderId(int $fineId): string
    {
        return 'DANA-' . $fineId . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    private function backUrl(): string
    {
        return $this->request->getPost('kembali') === 'home' ? $this->homeUrl() : '/fines';
    }

    private function backUrlFromQuery(): string
    {
        return $this->request->getGet('kembali') === 'home' ? $this->homeUrl() : '/fines';
    }

    private function homeUrl(): string
    {
        return rtrim(base_url(), '/') . '/#anggota-denda';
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
            log_message('error', 'Gagal memperbarui status pembayaran denda ' . $fine['id']);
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
            return ['tipe' => 'success', 'pesan' => 'Pembayaran denda sudah diverifikasi dan lunas. Terima kasih.', 'lunas' => true];
        }

        $status = (string) ($fine['midtrans_transaction_status'] ?? '');
        $type   = (string) ($fine['midtrans_payment_type'] ?? '');

        // Status pembayaran QR Code DANA
        if ($type === 'dana_qr' || str_starts_with((string) ($fine['midtrans_order_id'] ?? ''), 'DANA-')) {
            if ($status === 'waiting_verification') {
                return ['tipe' => 'info', 'pesan' => 'Bukti transfer DANA sudah diterima dan sedang menunggu verifikasi admin.', 'lunas' => false];
            }
            if ($status === 'rejected') {
                $alasan = !empty($fine['catatan_admin']) ? ' Alasan: ' . $fine['catatan_admin'] : '';
                return ['tipe' => 'error', 'pesan' => 'Bukti pembayaran sebelumnya ditolak.' . $alasan . ' Silakan unggah ulang bukti transfer yang valid.', 'lunas' => false];
            }
            return ['tipe' => 'info', 'pesan' => 'Belum ada bukti transfer yang dikirim. Silakan scan QR Code DANA dan unggah bukti pembayaran.', 'lunas' => false];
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
            return ['tipe' => 'info', 'pesan' => 'Pembayaran belum diterima. Selesaikan pembayaran terlebih dahulu, lalu periksa lagi.', 'lunas' => false];
        }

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
            return ['tipe' => 'info', 'pesan' => 'Pembayaran masih menunggu konfirmasi.', 'lunas' => false];
        }

        return ['tipe' => 'error', 'pesan' => 'Pembayaran tidak berhasil (status: ' . $status . '). Anda bisa membayar lagi via QR Code DANA.', 'lunas' => false];
    }
}
