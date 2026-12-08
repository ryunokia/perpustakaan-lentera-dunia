<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
  $isEdit = isset($category);
  $action = $isEdit ? site_url('admin/categories/update/' . $category['id']) : site_url('admin/categories/store');
?>
<div class="card" style="padding: 24px; max-width: 680px;">
  <h2><?= esc($title) ?></h2>
  <?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert bad" role="alert"><?= esc($message) ?></div>
  <?php endif; ?>
  <?php if ($errors = session()->getFlashdata('errors')): ?>
    <div class="alert bad" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <div class="f">
      <label for="nama">Nama Kategori</label>
      <input id="nama" name="nama" maxlength="100" value="<?= esc(old('nama', $category['nama'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="deskripsi">Deskripsi</label>
      <textarea id="deskripsi" name="deskripsi" maxlength="255"><?= esc(old('deskripsi', $category['deskripsi'] ?? '')) ?></textarea>
    </div>
    <div class="btn-row" style="margin-top: 20px;">
      <button class="btn" type="submit">Simpan</button>
      <a class="btn ghost" href="<?= site_url('admin/categories') ?>">Batal</a>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
