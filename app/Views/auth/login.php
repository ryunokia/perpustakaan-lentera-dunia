<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="authbg">
  <form class="auth" method="post" action="<?= site_url('login') ?>">
    <?= csrf_field() ?>
    <h1>Masuk</h1>
    <p class="sub">Gunakan ID Anggota (NIM) dan kata sandi Anda.</p>

    <?php if (session()->getFlashdata('error')): ?>
      <div class="alert"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
      <div class="alert ok"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <div class="f <?= isset($errors['login_id']) ? 'bad' : '' ?>">
      <label for="login_id">ID Anggota (NIM)</label>
      <input id="login_id" class="num" type="text" name="login_id" placeholder="25.240.0003" value="<?= old('login_id') ?>" required>
      <?php if (isset($errors['login_id'])): ?><span class="err"><?= esc($errors['login_id']) ?></span><?php endif; ?>
    </div>

    <div class="f <?= isset($errors['kata_sandi']) ? 'bad' : '' ?>">
      <label for="kata_sandi">Kata sandi</label>
      <input id="kata_sandi" type="password" name="kata_sandi" placeholder="••••••••" required>
      <?php if (isset($errors['kata_sandi'])): ?><span class="err"><?= esc($errors['kata_sandi']) ?></span><?php endif; ?>
    </div>

    <?php if (session()->has('message')): ?>
  <div class="alert ok" style="margin-bottom: 15px;">
    <?= session()->get('message') ?>
  </div>
<?php endif; ?>

    <button type="submit" class="btn">Masuk</button>
    <p class="link">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar</a></p>
  </form>
</div>
<?= $this->endSection() ?>

