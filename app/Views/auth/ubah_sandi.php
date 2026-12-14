<?= $this->extend(session()->get('peran') === 'admin' ? 'layouts/admin' : 'layouts/anggota') ?>

<?= $this->section('content') ?>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>
<div class="card" style="padding: 24px; max-width: 520px;">
  <h2>Ubah Kata Sandi</h2>

  <?php if ($message = session()->getFlashdata('success')): ?>
    <div class="alert ok" role="status"><?= esc($message) ?></div>
  <?php endif; ?>
  <?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert bad" role="alert"><?= esc($message) ?></div>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="alert bad" role="alert">
      <ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= site_url('password') ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="f">
      <label for="kata_sandi_lama">Kata sandi lama</label>
      <input id="kata_sandi_lama" name="kata_sandi_lama" type="password" autocomplete="current-password" required>
    </div>
    <div class="f">
      <label for="kata_sandi_baru">Kata sandi baru</label>
      <input id="kata_sandi_baru" name="kata_sandi_baru" type="password" minlength="6" autocomplete="new-password" required>
    </div>
    <div class="f">
      <label for="konfirmasi_kata_sandi">Konfirmasi kata sandi baru</label>
      <input id="konfirmasi_kata_sandi" name="konfirmasi_kata_sandi" type="password" minlength="6" autocomplete="new-password" required>
    </div>
    <p class="small muted">Minimal 6 karakter, kombinasi huruf dan angka.</p>
    <div class="btn-row" style="margin-top: 20px;">
      <button class="btn" type="submit">Simpan</button>
    </div>
  </form>
</div>
<?= $this->endSection() ?>