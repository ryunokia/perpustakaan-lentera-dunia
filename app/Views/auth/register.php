<?php
  $errors = session()->getFlashdata('errors') ?? [];
  $flashError = session()->getFlashdata('error');
  $eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  $jenis = old('jenis_anggota') ?: 's1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#264D3B">
  <title>Daftar Anggota | Perpustakaan Lentera Dunia</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/auth.css') ?>">
</head>
<body>
  <div class="ld-bubbles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>

  <div class="ld-card wide">
    <section class="ld-left">
      <a href="<?= site_url('beranda') ?>" aria-label="Lentera Dunia">
        <img class="ld-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="Lentera Dunia">
      </a>
      <div class="ld-illus"><?= $this->include('auth/_ilustrasi') ?></div>
      <p class="ld-copy">&copy; 2026 Perpustakaan Lentera Dunia &mdash; Institut Widya Pratama</p>
    </section>

    <section class="ld-right">
      <h1>Daftar Anggota</h1>
      <p class="ld-sub">Akun baru otomatis berperan sebagai Anggota.</p>

      <?php if ($flashError): ?><div class="ld-alert bad" role="alert"><?= esc($flashError) ?></div><?php endif; ?>
      <div class="ld-alert bad" id="pwNote" role="alert" style="display:none"></div>

      <form class="ld-form" id="registerForm" method="post" action="<?= site_url('register') ?>" autocomplete="off" novalidate>
        <?= csrf_field() ?>

        <div class="ld-two">
          <div class="ld-field <?= isset($errors['nama']) ? 'bad' : '' ?>">
            <label for="nama">Nama lengkap</label>
            <div class="ld-input">
              <input id="nama" type="text" name="nama" placeholder="Masukkan nama lengkap" value="<?= esc(old('nama')) ?>" autocomplete="off" required>
            </div>
            <?php if (isset($errors['nama'])): ?><span class="ld-err"><?= esc($errors['nama']) ?></span><?php endif; ?>
          </div>

          <div class="ld-field <?= isset($errors['nim']) ? 'bad' : '' ?>">
            <label for="nim">ID Anggota (NIM)</label>
            <div class="ld-input">
              <input id="nim" type="text" name="nim" placeholder="Contoh: 25.240.0003" value="<?= esc(old('nim')) ?>" autocomplete="off" required>
            </div>
            <?php if (isset($errors['nim'])): ?><span class="ld-err"><?= esc($errors['nim']) ?></span><?php endif; ?>
          </div>
        </div>

        <div class="ld-two">
          <div class="ld-field <?= isset($errors['email']) ? 'bad' : '' ?>">
            <label for="email">Email</label>
            <div class="ld-input">
              <input id="email" type="email" name="email" placeholder="Masukkan email" value="<?= esc(old('email')) ?>" autocomplete="off" required>
            </div>
            <?php if (isset($errors['email'])): ?><span class="ld-err"><?= esc($errors['email']) ?></span><?php endif; ?>
          </div>

          <div class="ld-field <?= isset($errors['jenis_anggota']) ? 'bad' : '' ?>">
            <label for="jenis_anggota">Jenis anggota</label>
            <div class="ld-input">
              <select id="jenis_anggota" name="jenis_anggota">
                <option value="s1" <?= $jenis === 's1' ? 'selected' : '' ?>>S.1 (Maks 4 buku, 7 hari)</option>
                <option value="s1_skripsi" <?= $jenis === 's1_skripsi' ? 'selected' : '' ?>>S.1 Skripsi (Maks 8 buku, 21 hari)</option>
                <option value="s2" <?= $jenis === 's2' ? 'selected' : '' ?>>S.2 (Maks 6 buku, 7 hari)</option>
                <option value="s2_tesis" <?= $jenis === 's2_tesis' ? 'selected' : '' ?>>S.2 Tesis (Maks 10 buku, 21 hari)</option>
              </select>
            </div>
            <?php if (isset($errors['jenis_anggota'])): ?><span class="ld-err"><?= esc($errors['jenis_anggota']) ?></span><?php endif; ?>
          </div>
        </div>

        <div class="ld-field <?= isset($errors['kata_sandi']) ? 'bad' : '' ?>">
          <label for="kata_sandi">Kata Sandi</label>
          <div class="ld-input">
            <input id="kata_sandi" type="password" name="kata_sandi" placeholder="Minimal 6 karakter, huruf + angka"
                   autocomplete="new-password" required>
            <button type="button" class="ld-eye" data-toggle-pw="kata_sandi" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= $eye ?></button>
          </div>
          <?php if (isset($errors['kata_sandi'])): ?><span class="ld-err"><?= esc($errors['kata_sandi']) ?></span><?php endif; ?>
        </div>

        <div class="ld-field <?= isset($errors['konfirmasi_kata_sandi']) ? 'bad' : '' ?>">
          <label for="konfirmasi_kata_sandi">Konfirmasi Kata Sandi</label>
          <div class="ld-input">
            <input id="konfirmasi_kata_sandi" type="password" name="konfirmasi_kata_sandi" placeholder="Ulangi kata sandi"
                   autocomplete="new-password" required>
            <button type="button" class="ld-eye" data-toggle-pw="konfirmasi_kata_sandi" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= $eye ?></button>
          </div>
          <?php if (isset($errors['konfirmasi_kata_sandi'])): ?><span class="ld-err"><?= esc($errors['konfirmasi_kata_sandi']) ?></span><?php endif; ?>
        </div>

        <ul class="ld-rules" aria-live="polite">
          <li id="r-len">Minimal 6 karakter</li>
          <li id="r-letter">Mengandung huruf</li>
          <li id="r-num">Mengandung angka</li>
          <li id="r-match">Konfirmasi cocok</li>
        </ul>

        <button type="submit" class="ld-btn">Daftar</button>
      </form>

      <div class="ld-links">
        <span>Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></span>
      </div>
    </section>
  </div>

  <script src="<?= base_url('assets/js/auth.js') ?>"></script>
</body>
</html>