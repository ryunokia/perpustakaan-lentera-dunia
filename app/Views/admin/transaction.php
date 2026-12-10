<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card" style="background: #ffffff; padding: 24px; border-radius: 8px; border: 1px solid var(--border);">
  <h3 style="margin-top: 0; color: #1E5631;">Daftar Transaksi &amp; Persetujuan Peminjaman</h3>
  <p style="color: #475569; font-size: 13.5px; margin-bottom: 20px;">
    Kelola pengajuan anggota: edit/hapus pengajuan yang menunggu, setujui atau tolak, dan catat pengembalian.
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
          <th style="padding: 10px;">Nama Peminjam</th>
          <th style="padding: 10px;">Judul Buku</th>
          <th style="padding: 10px;">Tanggal Pengajuan</th>
          <th style="padding: 10px;">Status</th>
          <th style="padding: 10px; text-align: center;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($loans)): ?>
          <?php $no = 1; foreach ($loans as $row): ?>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><?= $no++ ?></td>
              <td style="padding: 12px 10px; font-weight: 600;"><?= esc($row['nama_peminjam']) ?></td>
              <td style="padding: 12px 10px;"><?= esc($row['judul_buku']) ?></td>
              <td style="padding: 12px 10px;"><?= esc($row['dibuat_pada'] ?? $row['tanggal_pinjam']) ?></td>
              <td style="padding: 12px 10px;">
                <?php
                  $statusLabel = [
                    'menunggu' => 'Menunggu Persetujuan',
                    'dipinjam' => 'Dipinjam',
                    'dikembalikan' => 'Dikembalikan',
                    'ditolak' => 'Ditolak',
                  ][$row['status']] ?? $row['status'];
                  $statusColor = $row['status'] === 'menunggu' ? '#fef3c7' : ($row['status'] === 'ditolak' ? '#fee2e2' : '#d1fae5');
                  $statusTextColor = $row['status'] === 'menunggu' ? '#d97706' : ($row['status'] === 'ditolak' ? '#b91c1c' : '#065f46');
                ?>
                <span style="background: <?= $statusColor ?>; color: <?= $statusTextColor ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                  <?= esc($statusLabel) ?>
                </span>
              </td>
              <td style="padding: 12px 10px; text-align: center; white-space: nowrap;">
                <?php if ($row['status'] === 'menunggu'): ?>
                  <form action="<?= site_url('admin/transactions/accept/' . $row['id']) ?>" method="post" style="display: inline-block; margin-right: 10px;">
                    <?= csrf_field() ?>
                    <button type="submit" style="background: none; border: none; color: #2563eb; cursor: pointer; font-weight: 600; padding: 0;">
                      Setujui
                    </button>
                  </form>
                  <form action="<?= site_url('admin/transactions/reject/' . $row['id']) ?>" method="post" style="display: inline-block;">
                    <?= csrf_field() ?>
                    <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: 600; padding: 0;">
                      Tolak
                    </button>
                  </form>
                  <form action="<?= site_url('admin/transactions/cancel/' . $row['id']) ?>" method="post"
                        style="display: inline-block; margin-left: 10px;"
                        onsubmit="return confirm('Hapus pengajuan ini?')">
                    <?= csrf_field() ?>
                    <button type="submit" style="background: none; border: none; color: #64748b; cursor: pointer; font-weight: 600; padding: 0;">
                      Hapus
                    </button>
                  </form>
                <?php elseif ($row['status'] === 'dipinjam'): ?>
                  <form action="<?= site_url('admin/transactions/return/' . $row['id']) ?>" method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn sm ghost">Catat Pengembalian</button>
                  </form>
                <?php else: ?>
                  <span style="color: #94a3b8; font-size: 12px;">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" style="padding: 20px; text-align: center; color: #64748b;">Belum ada transaksi peminjaman.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?= $this->endSection() ?>