<?php
  $errors       = session()->getFlashdata('errors') ?? [];
  $flashError   = session()->getFlashdata('error');
  $flashSuccess = session()->getFlashdata('success');
  $flashMessage = session()->getFlashdata('message');
  $eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#264D3B">
  <title>Login | Perpustakaan Lentera Dunia</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/auth.css') ?>">
</head>
<body>
  <div class="ld-bubbles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

  <div class="ld-card">
    <!-- PANEL KIRI -->
    <section class="ld-left">
      <a href="<?= site_url('beranda') ?>" aria-label="Lentera Dunia">
        <img class="ld-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="Lentera Dunia">
      </a>
      <div class="ld-illus"><?= $this->include('auth/_ilustrasi') ?></div>
      <p class="ld-copy">&copy; 2026 Perpustakaan Lentera Dunia &mdash; Institut Widya Pratama</p>
    </section>

    <!-- PANEL KANAN -->
    <section class="ld-right">
      <h1>Login</h1>
      <p class="ld-sub">Gunakan ID Anggota (NIM) dan kata sandi Anda.</p>

      <?php if ($flashError): ?><div class="ld-alert bad" role="alert"><?= esc($flashError) ?></div><?php endif; ?>
      <?php if ($flashMessage): ?><div class="ld-alert bad" role="alert"><?= esc($flashMessage) ?></div><?php endif; ?>
      <?php if ($flashSuccess): ?><div class="ld-alert ok" role="status"><?= esc($flashSuccess) ?></div><?php endif; ?>

      <form class="ld-form" method="post" action="<?= site_url('login') ?>" autocomplete="off">
        <?= csrf_field() ?>

        <div class="ld-field <?= isset($errors['login_id']) ? 'bad' : '' ?>">
          <label for="login_id">ID Anggota (NIM)</label>
          <div class="ld-input">
            <input id="login_id" type="text" name="login_id" placeholder="Masukkan ID Anggota (NIM)"
                   autocomplete="off" readonly data-unlock required>
          </div>
          <?php if (isset($errors['login_id'])): ?><span class="ld-err"><?= esc($errors['login_id']) ?></span><?php endif; ?>
        </div>

        <div class="ld-field <?= isset($errors['kata_sandi']) ? 'bad' : '' ?>">
          <label for="kata_sandi">Kata Sandi</label>
          <div class="ld-input">
            <input id="kata_sandi" type="password" name="kata_sandi" placeholder="Masukkan kata sandi"
                   autocomplete="new-password" readonly data-unlock required>
            <button type="button" class="ld-eye" data-toggle-pw="kata_sandi" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= $eye ?></button>
          </div>
          <?php if (isset($errors['kata_sandi'])): ?><span class="ld-err"><?= esc($errors['kata_sandi']) ?></span><?php endif; ?>
        </div>

        <button type="submit" class="ld-btn">Masuk</button>
      </form>

      <div class="ld-links">
        <span>Belum punya akun? <a href="<?= site_url('register') ?>">Daftar</a></span>
        <a href="<?= site_url('login/admin') ?>">Login sebagai Admin</a>
      </div>

      <p class="ld-foot">Sistem Informasi Peminjaman Buku</p>
    </section>
  </div>

  <script src="<?= base_url('assets/js/auth.js') ?>"></script>
</body>
</html>