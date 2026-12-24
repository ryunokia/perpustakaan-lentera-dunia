<?= $this->extend('layouts/anggota') ?>

<?= $this->section('content') ?>
<?php
  $payment = $payment ?? config('Payment');
  $badgeClass = static function (string $state): string {
      return [
          'lunas'      => 'ok',
          'verifikasi' => 'wait',
          'pending'    => 'wait',
          'ditolak'    => 'bad',
          'gagal'      => 'bad',
          'belum'      => 'bad',
      ][$state] ?? 'bad';
  };
?>
<section class="view on">
  <div class="hero short">
    <h1>Denda Saya</h1>
    <p>Bayar denda keterlambatan dengan mudah menggunakan QR Code DANA resmi perpustakaan (<strong><?= esc($payment->danaNumber) ?></strong>).</p>
  </div>

  <div class="body">
    <?php if ($message = session()->getFlashdata('success')): ?>
      <div class="alert ok" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php if ($message = session()->getFlashdata('info')): ?>
      <div class="alert wait" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php if ($message = session()->getFlashdata('error')): ?>
      <div class="alert bad" role="alert"><?= esc($message) ?></div>
    <?php endif; ?>

    <div class="tablebox">
      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Buku</th>
              <th>Jatuh Tempo</th>
              <th>Hari Terlambat</th>
              <th>Jumlah Denda</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($fines)): ?>
              <?php foreach ($fines as $fine): ?>
                <?php
                  $state = $fine['payment_state'] ?? \App\Models\FineModel::paymentState($fine);
                  $label = $fine['status_denda'] ?? \App\Models\FineModel::paymentStateLabel($state);
                ?>
                <tr>
                  <td>
                    <div class="t"><?= esc($fine['judul_buku']) ?></div>
                    <?php if (!empty($fine['midtrans_order_id'])): ?>
                      <div class="s num">Ref: <?= esc($fine['midtrans_order_id']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="num"><?= esc($fine['tenggat'] ? date('d-m-Y', strtotime($fine['tenggat'])) : '-') ?></td>
                  <td class="num"><?= (int) $fine['hari_terlambat'] ?> hari</td>
                  <td class="num"><strong>Rp <?= number_format((int) $fine['jumlah_denda'], 0, ',', '.') ?></strong></td>
                  <td>
                    <span class="tag <?= $badgeClass($state) ?>"><?= esc($label) ?></span>
                    <?php if ($state === 'ditolak' && !empty($fine['catatan_admin'])): ?>
                      <div class="s" style="color:var(--bad);margin-top:4px;max-width:220px;">
                        <?= esc($fine['catatan_admin']) ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($state === 'lunas'): ?>
                      <span class="small muted">
                        <?= esc($fine['metode_label'] ?: 'Terverifikasi') ?>
                        <?php if (!empty($fine['midtrans_paid_at'])): ?>
                          <br><span class="num"><?= esc(date('d-m-Y H:i', strtotime($fine['midtrans_paid_at']))) ?></span>
                        <?php endif; ?>
                      </span>
                      <?php if (!empty($fine['bukti_pembayaran'])): ?>
                        <div style="margin-top:4px;">
                          <a class="small" style="color:var(--primary);font-weight:700;text-decoration:underline;" href="<?= site_url('fines/proof/' . (int) $fine['id']) ?>" target="_blank" rel="noopener">Lihat Bukti</a>
                        </div>
                      <?php endif; ?>
                    <?php elseif ($state === 'verifikasi'): ?>
                      <div class="btn-row" style="gap:6px;">
                        <a class="btn xs ghost" href="<?= site_url('fines/pay/' . (int) $fine['id']) ?>">Detail</a>
                        <?php if (!empty($fine['bukti_pembayaran'])): ?>
                          <a class="btn xs ghost" href="<?= site_url('fines/proof/' . (int) $fine['id']) ?>" target="_blank" rel="noopener">Bukti</a>
                        <?php endif; ?>
                      </div>
                    <?php else: ?>
                      <form method="post" action="<?= site_url('fines/pay/' . (int) $fine['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn xs" type="submit">
                          <?= $state === 'ditolak' ? 'Bayar / Upload Ulang' : 'Bayar via DANA QR' ?>
                        </button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="empty-row">Belum ada data denda.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="small muted" style="margin-top: 12px;">
      Setelah scan QR Code DANA dan mengunggah bukti transfer, admin perpustakaan akan memverifikasi pembayaran hingga status berubah menjadi <strong>Lunas</strong>.
    </p>
  </div>
</section>
<?= $this->endSection() ?>
