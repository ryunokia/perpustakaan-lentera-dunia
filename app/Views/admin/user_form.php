<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
  $isEdit = isset($user);
  $action = $isEdit ? site_url('admin/users/update/' . $user['id']) : site_url('admin/users/store');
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
      <label for="nama">Nama</label>
      <input id="nama" name="nama" maxlength="100" value="<?= esc(old('nama', $user['nama'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" maxlength="100" value="<?= esc(old('email', $user['email'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="nim">NIM</label>
      <input id="nim" name="nim" maxlength="20" value="<?= esc(old('nim', $user['nim'] ?? '')) ?>" required>
    </div>
    <div class="f">
      <label for="jenis_anggota">Jenis Anggota</label>
      <?php $selectedType = old('jenis_anggota', $user['jenis_anggota'] ?? 's1'); ?>
      <select id="jenis_anggota" name="jenis_anggota" required>
        <?php foreach (['s1' => 'S.1', 's1_skripsi' => 'S.1 Skripsi', 's2' => 'S.2', 's2_tesis' => 'S.2 Tesis'] as $value => $label): ?>
          <option value="<?= esc($value) ?>" <?= $selectedType === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="f">
      <label for="peran">Peran</label>
      <?php $selectedRole = old('peran', $user['peran'] ?? 'anggota'); ?>
      <select id="peran" name="peran" required>
        <option value="anggota" <?= $selectedRole === 'anggota' ? 'selected' : '' ?>>Anggota</option>
        <option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>>Admin</option>
      </select>
    </div>
    <div class="f">
      <label for="kata_sandi">Kata Sandi <?= $isEdit ? '(kosongkan jika tidak diubah)' : '' ?></label>
      <input id="kata_sandi" name="kata_sandi" type="password" minlength="6" <?= $isEdit ? '' : 'required' ?>>
    </div>
    <div class="btn-row" style="margin-top: 20px;">
      <button class="btn" type="submit">Simpan</button>
      <a class="btn ghost" href="<?= site_url('admin/users') ?>">Batal</a>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
