<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card" style="background: #ffffff; padding: 24px; border-radius: 8px; border: 1px solid var(--border);">
  <h3 style="margin-top: 0; color: #1E5631;">Manajemen Denda Otomatis</h3>
  <p style="color: #475569; font-size: 13.5px; margin-bottom: 20px;">
    Sistem secara otomatis memprioritaskan daftar keterlambatan di baris teratas dengan penanda warna merah.
  </p>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert ok" style="margin-bottom: 16px; padding: 10px 14px; background: #d1fae5; color: #065f46; border-radius: 6px;">
      <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert bad" role="alert" style="margin-bottom: 16px;"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 14px; text-align: left;">
      <thead>
        <tr style="border-bottom: 2px solid var(--border); color: #1E5631;">
          <th style="padding: 10px;">No</th>
          <th style="padding: 10px;">Nama Anggota</th>
          <th style="padding: 10px;">Judul Buku</th>
          <th style="padding: 10px;">Tanggal Tenggat</th>
          <th style="padding: 10px;">Jumlah Denda</th>
          <th style="padding: 10px;">Status</th>
          <th style="padding: 10px;">Pembayaran</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($fines)): ?>
          <?php $no = 1; foreach ($fines as $row): ?>
            <!-- Jika lewat tenggat (overdue), baris/teks diberi nuansa merah -->
            <tr style="border-bottom: 1px solid var(--border); <?= $row['is_overdue'] ? 'background-color: #fef2f2; color: #991b1b;' : '' ?>">
              <td style="padding: 12px 10px;"><?= $no++ ?></td>
              <td style="padding: 12px 10px; font-weight: 600;"><?= esc($row['nama_peminjam']) ?></td>
              <td style="padding: 12px 10px;"><?= esc($row['judul_buku']) ?></td>
              <td style="padding: 12px 10px;">
                <?= esc($row['tenggat']) ?>
                <?php if ($row['is_overdue']): ?>
                  <span style="display: block; font-size: 11px; font-weight: 700; color: #dc2626;">(Terlambat!)</span>
                <?php endif; ?>
              </td>
              <td style="padding: 12px 10px; font-weight: 600;">Rp <?= number_format($row['jumlah_denda'], 0, ',', '.') ?></td>
              <td style="padding: 12px 10px;">
                <span style="background: <?= $row['is_overdue'] ? '#fee2e2' : '#fef3c7' ?>; color: <?= $row['is_overdue'] ? '#b91c1c' : '#d97706' ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                  <?= esc($row['status_denda']) ?>
                </span>
              </td>
              <td style="padding: 12px 10px; text-align: center;">
                <?= esc($row['midtrans_transaction_status'] ?: 'Belum ada transaksi') ?>
                <?php if (!empty($row['midtrans_payment_type'])): ?>
                  <span style="display: block; font-size: 11px;">Metode: <?= esc($row['midtrans_payment_type']) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" style="padding: 20px; text-align: center; color: #64748b;">Tidak ada data denda aktif.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?= $this->endSection() ?>