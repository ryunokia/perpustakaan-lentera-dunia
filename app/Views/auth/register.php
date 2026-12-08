<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="authbg">
  <form class="auth wide" method="post" action="<?= site_url('register') ?>">
    <?= csrf_field() ?>
    <h1>Daftar anggota</h1>
    <p class="sub">Akun baru otomatis berperan <span class="tag">Anggota</span></p>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="two">
      <div class="f <?= isset($errors['nama']) ? 'bad' : '' ?>">
        <label for="nama">Nama lengkap</label>
        <input id="nama" type="text" name="nama" value="<?= old('nama') ?>" required>
        <?php if (isset($errors['nama'])): ?><span class="err"><?= esc($errors['nama']) ?></span><?php endif; ?>
      </div>

      <div class="f <?= isset($errors['nim']) ? 'bad' : '' ?>">
        <label for="nim">ID Anggota (NIM)</label>
        <input id="nim" class="num" type="text" name="nim" placeholder="25.240.0003" value="<?= old('nim') ?>" required>
        <?php if (isset($errors['nim'])): ?><span class="err"><?= esc($errors['nim']) ?></span><?php endif; ?>
      </div>
    </div>

    <div class="two">
      <div class="f <?= isset($errors['email']) ? 'bad' : '' ?>">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= old('email') ?>" required>
        <?php if (isset($errors['email'])): ?><span class="err"><?= esc($errors['email']) ?></span><?php endif; ?>
      </div>

      <div class="f <?= isset($errors['jenis_anggota']) ? 'bad' : '' ?>">
        <label for="jenis_anggota">Jenis anggota</label>
        <select id="jenis_anggota" name="jenis_anggota">
          <option value="s1" <?= old('jenis_anggota') === 's1' ? 'selected' : '' ?>>S.1 (Maks 4 buku, 7 hari)</option>
          <option value="s1_skripsi" <?= old('jenis_anggota') === 's1_skripsi' ? 'selected' : '' ?>>S.1 Skripsi (Maks 8 buku, 21 hari)</option>
          <option value="s2" <?= old('jenis_anggota') === 's2' ? 'selected' : '' ?>>S.2 (Maks 6 buku, 7 hari)</option>
          <option value="s2_tesis" <?= old('jenis_anggota') === 's2_tesis' ? 'selected' : '' ?>>S.2 Tesis (Maks 10 buku, 21 hari)</option>
        </select>
        <?php if (isset($errors['jenis_anggota'])): ?><span class="err"><?= esc($errors['jenis_anggota']) ?></span><?php endif; ?>
      </div>
    </div>

    <div class="f <?= isset($errors['kata_sandi']) ? 'bad' : '' ?>">
      <label for="kata_sandi">Kata sandi (minimal 6 karakter)</label>
      <input id="kata_sandi" type="password" name="kata_sandi" required>
      <?php if (isset($errors['kata_sandi'])): ?><span class="err"><?= esc($errors['kata_sandi']) ?></span><?php endif; ?>
    </div>

    <button type="submit" class="btn">Daftar</button>
    <p class="link">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
  </form>
</div>
<?= $this->endSection() ?>

