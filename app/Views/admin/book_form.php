<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
  $isEdit = isset($book);
  $action = $isEdit ? site_url('admin/books/update/' . $book['id']) : site_url('admin/books/store');
?>
<div class="card" style="padding: 24px; max-width: 760px;">
  <h2><?= esc($title) ?></h2>
  <?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert bad" role="alert"><?= esc($message) ?></div>
  <?php endif; ?>
  <?php if ($errors = session()->getFlashdata('errors')): ?>
    <div class="alert bad" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="f">
      <label for="kategori_id">Kategori</label>
      <select id="kategori_id" name="kategori_id" required>
        <option value="">Pilih kategori</option>
        <?php foreach ($categories as $category): ?>
          <?php $selectedCategory = old('kategori_id', $book['kategori_id'] ?? ''); ?>
          <option value="<?= esc($category['id']) ?>" <?= (string) $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>>
            <?= esc($category['nama']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="f">
      <label for="kode">Kode Buku</label>
      <input id="kode" name="kode" maxlength="30" value="<?= esc(old('kode', $book['kode'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="judul">Judul</label>
      <input id="judul" name="judul" maxlength="200" value="<?= esc(old('judul', $book['judul'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="pengarang">Pengarang</label>
      <input id="pengarang" name="pengarang" maxlength="100" value="<?= esc(old('pengarang', $book['pengarang'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="penerbit">Penerbit</label>
      <input id="penerbit" name="penerbit" maxlength="100" value="<?= esc(old('penerbit', $book['penerbit'] ?? '')) ?>">
    </div>
    <div class="f">
      <label for="isbn">ISBN</label>
      <input id="isbn" name="isbn" maxlength="30" value="<?= esc(old('isbn', $book['isbn'] ?? '')) ?>" placeholder="Contoh: 978-602-1234-56-7">
    </div>
    <div class="f">
      <label for="lokasi_rak">Lokasi Rak</label>
      <input id="lokasi_rak" name="lokasi_rak" maxlength="100" value="<?= esc(old('lokasi_rak', $book['lokasi_rak'] ?? '')) ?>" placeholder="Contoh: Rak A2 - Lantai 1">
    </div>
    <div class="f">
      <label for="deskripsi">Deskripsi Buku</label>
      <textarea id="deskripsi" name="deskripsi" maxlength="5000" rows="5"><?= esc(old('deskripsi', $book['deskripsi'] ?? '')) ?></textarea>
    </div>
    <div class="f">
      <label for="sampul">Sampul Buku</label>
      <?php if ($isEdit && !empty($book['sampul'])): ?>
        <div style="margin-bottom:10px;">
          <img src="<?= base_url($book['sampul']) ?>" alt="Sampul <?= esc($book['judul']) ?>" style="width:120px;height:160px;object-fit:cover;border-radius:8px;border:1px solid #d7e0d8;">
        </div>
      <?php endif; ?>
      <input id="sampul" name="sampul" type="file" accept="image/jpeg,image/png,image/webp">
      <small class="muted">JPG, JPEG, PNG, atau WebP; maksimal 2 MB.</small>
    </div>
    <div class="f">
      <label for="tahun">Tahun</label>
      <input id="tahun" name="tahun" inputmode="numeric" maxlength="4" value="<?= esc(old('tahun', $book['tahun'] ?? '')) ?>">
    </div>
    <div class="f">
      <label for="stok">Stok</label>
      <input id="stok" name="stok" type="number" min="0" value="<?= esc(old('stok', $book['stok'] ?? 0)) ?>" required>
    </div>
    <div class="btn-row" style="margin-top: 20px;">
      <button class="btn" type="submit">Simpan</button>
      <a class="btn ghost" href="<?= site_url('admin/books') ?>">Batal</a>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
