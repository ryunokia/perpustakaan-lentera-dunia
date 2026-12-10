<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
  $jenisLabelMap = [
      's1'         => 'S1',
      's1_skripsi' => 'S1 Skripsi',
      's2'         => 'S2',
      's2_tesis'   => 'S2 Tesis',
  ];

  $currentPage = isset($pager) ? (int) $pager->getCurrentPage() : 1;
  $perPage     = isset($pager) ? (int) $pager->getPerPage() : 10;
  $no          = (($currentPage - 1) * $perPage) + 1;
?>
<div class="card" style="background: #ffffff; padding: 24px; border-radius: 8px; border: 1px solid var(--border);">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h3 style="margin: 0; color: #1E5631;">Kelola Pengguna &amp; Hak Akses</h3>
      <p style="color: #475569; font-size: 13.5px; margin: 4px 0 0 0;">Daftar akun yang terdaftar di dalam sistem perpustakaan.</p>
    </div>
    <a href="<?= site_url('admin/users/create') ?>" class="btn" style="background: #1E5631; color: #fff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
      + Tambah Pengguna
    </a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert ok" style="margin-bottom: 16px; padding: 10px 14px; background: #d1fae5; color: #065f46; border-radius: 6px;">
      <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert bad" role="alert" style="margin-bottom: 16px;"><?= esc($message) ?></div>
  <?php endif; ?>

  <div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 14px; text-align: left;">
      <thead>
        <tr style="border-bottom: 2px solid var(--border); color: #1E5631;">
          <th style="padding: 10px;">No</th>
          <th style="padding: 10px;">Nama Lengkap</th>
          <th style="padding: 10px;">Email</th>
          <th style="padding: 10px;">NIM</th>
          <th style="padding: 10px;">Jenis Anggota</th>
          <th style="padding: 10px;">Peran (Role)</th>
          <th style="padding: 10px; text-align: center;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($users)): ?>
          <?php foreach ($users as $row): ?>
            <?php
              $isAdmin  = strtolower((string) ($row['peran'] ?? '')) === 'admin';
              $jenisRaw = strtolower((string) ($row['jenis_anggota'] ?? ''));
              $jenisTxt = $jenisLabelMap[$jenisRaw] ?? ($jenisRaw !== '' ? strtoupper(str_replace('_', ' ', $jenisRaw)) : '-');
            ?>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><?= $no++ ?></td>
              <td style="padding: 12px 10px; font-weight: 600;"><?= esc($row['nama']) ?></td>
              <td style="padding: 12px 10px;"><?= esc($row['email']) ?></td>
              <td style="padding: 12px 10px;"><?= esc($row['nim'] ?: '-') ?></td>
              <td style="padding: 12px 10px;">
                <?php if ($isAdmin): ?>
                  <span style="color: #94a3b8;">-</span>
                <?php else: ?>
                  <?= esc($jenisTxt) ?>
                <?php endif; ?>
              </td>
              <td style="padding: 12px 10px;">
                <span style="background: <?= $isAdmin ? '#d1fae5' : '#fef3c7' ?>; color: <?= $isAdmin ? '#065f46' : '#d97706' ?>; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                  <?= $isAdmin ? 'Admin' : 'Anggota' ?>
                </span>
              </td>
              <td style="padding: 12px 10px; text-align: center;">
                <a href="<?= site_url('admin/users/edit/' . $row['id']) ?>" style="color: #2563eb; text-decoration: none; margin-right: 10px; font-weight: 600;">Edit</a>
                <form action="<?= site_url('admin/users/delete/' . $row['id']) ?>" method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">
                  <?= csrf_field() ?>
                  <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: 600; padding: 0;">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" style="padding: 20px; text-align: center; color: #64748b;">Belum ada data pengguna.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
    <div style="margin-top: 16px;">
      <?= $pager->links() ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>