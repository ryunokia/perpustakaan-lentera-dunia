<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card" style="background: #ffffff; padding: 24px; border-radius: 8px; border: 1px solid var(--border);">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h3 style="margin: 0; color: #1E5631;">Kelola Kategori Buku</h3>
      <p style="color: #475569; font-size: 13.5px; margin: 4px 0 0 0;">Daftar kategori pengelompokan buku perpustakaan.</p>
    </div>
    <a href="<?= site_url('admin/categories/create') ?>" class="btn" style="background: #1E5631; color: #fff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
      + Tambah Kategori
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
          <th style="padding: 10px;">Nama Kategori</th>
          <th style="padding: 10px;">Deskripsi</th>
          <th style="padding: 10px; text-align: center;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($categories)): ?>
          <?php $no = 1; foreach ($categories as $row): ?>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><?= $no++ ?></td>
              <td style="padding: 12px 10px; font-weight: 600;"><?= esc($row['nama']) ?></td>
              <td style="padding: 12px 10px; color: #64748b;"><?= esc($row['deskripsi'] ?? '-') ?></td>
              <td style="padding: 12px 10px; text-align: center;">
                <a href="<?= site_url('admin/categories/edit/' . $row['id']) ?>" style="color: #2563eb; text-decoration: none; margin-right: 10px; font-weight: 600;">Edit</a>
                <form action="<?= site_url('admin/categories/delete/' . $row['id']) ?>" method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                  <?= csrf_field() ?>
                  <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: 600; padding: 0;">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" style="padding: 20px; text-align: center; color: #64748b;">Belum ada data kategori.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?= $this->endSection() ?>