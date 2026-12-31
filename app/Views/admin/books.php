<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card" style="padding: 24px;">
  <div class="row-head">
    <div>
      <h2>Kelola Data Buku</h2>
      <p class="small muted">Data buku yang tersimpan di katalog perpustakaan.</p>
    </div>
    <a class="btn" href="<?= site_url('admin/books/create') ?>">+ Tambah Buku</a>
  </div>

  <?php if ($message = session()->getFlashdata('success')): ?>
    <div class="alert ok" role="status"><?= esc($message) ?></div>
  <?php endif; ?>
  <?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert bad" role="alert"><?= esc($message) ?></div>
  <?php endif; ?>

  <form method="get" action="<?= site_url('admin/books') ?>" class="card filters" style="margin: 16px 0;">
    <div class="f grow">
      <label for="q">Cari buku</label>
      <input id="q" name="q" value="<?= esc($keyword ?? '') ?>" placeholder="Kode, judul, atau pengarang">
    </div>
    <div class="f">
      <label for="kategori_id">Kategori</label>
      <select id="kategori_id" name="kategori_id">
        <option value="">Semua kategori</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= esc($category['id']) ?>" <?= (string) ($kategoriId ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
            <?= esc($category['nama']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn" type="submit">Filter</button>
    <a class="btn ghost" href="<?= site_url('admin/books') ?>">Reset</a>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Judul</th>
          <th>Pengarang</th>
          <th>ISBN</th>
          <th>Lokasi Rak</th>
          <th>Kategori</th>
          <th>Tahun</th>
          <th>Stok</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($books)): ?>
          <?php foreach ($books as $book): ?>
            <tr>
              <td class="num"><?= esc($book['kode']) ?></td>
              <td><?= esc($book['judul']) ?></td>
              <td><?= esc($book['pengarang']) ?></td>
              <td><?= esc($book['isbn'] ?? '-') ?></td>
              <td><?= esc($book['lokasi_rak'] ?? '-') ?></td>
              <td><?= esc($book['nama_kategori'] ?? '-') ?></td>
              <td class="num"><?= esc(!empty($book['tahun']) ? $book['tahun'] : '-') ?></td>
              <td class="num"><?= (int) $book['stok'] ?></td>
              <td style="white-space: nowrap;">
                <a href="<?= site_url('admin/books/edit/' . $book['id']) ?>" style="color: #2563eb; text-decoration: none; margin-right: 10px; font-weight: 600;">Edit</a>
                <form method="post" action="<?= site_url('admin/books/delete/' . $book['id']) ?>" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                  <?= csrf_field() ?>
                  <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: 600; padding: 0;">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="9" class="empty-row">Belum ada data buku.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= $pager->links() ?>
</div>
<?= $this->endSection() ?>