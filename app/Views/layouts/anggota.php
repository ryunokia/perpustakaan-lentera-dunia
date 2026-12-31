<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title ?? 'Area Anggota - Perpustakaan') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/perpustakaan.css') ?>">
</head>
<body>
  <?php $seg = service('uri')->getSegment(1); ?>

  <header class="top">
    <a class="brand" href="<?= rtrim(base_url(), '/') . '/#anggota' ?>">
      <span class="logo" aria-hidden="true">
        <img class="brand-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="">
      </span>
      <span class="brand-text">Perpustakaan</span>
    </a>
    <nav class="nav">
      <a href="<?= rtrim(base_url(), '/') . '/#anggota' ?>">Area Anggota</a>
      <a href="<?= rtrim(base_url(), '/') . '/#koleksi' ?>">Katalog OPAC</a>
      <a href="<?= site_url('loans') ?>" class="<?= $seg === 'loans' ? 'on' : '' ?>">Peminjaman</a>
    </nav>
    <div class="top-cta">
      <a class="btn ghost sm" href="<?= site_url('logout') ?>">Log Out</a>
    </div>
  </header>

  <div class="app-shell">
    <aside class="sidebar">
      <strong style="font-size: 16px; padding: 0 14px;">Area Anggota</strong>
      <nav class="side-menu">
        <a href="<?= site_url('loans') ?>" class="<?= $seg === 'loans' ? 'on' : '' ?>">Peminjaman</a>
        <a href="<?= site_url('fines') ?>" class="<?= $seg === 'fines' ? 'on' : '' ?>">Denda</a>
        <a href="<?= site_url('password') ?>" class="<?= $seg === 'password' ? 'on' : '' ?>">Ubah Kata Sandi</a>
        <a href="<?= rtrim(base_url(), '/') . '/#anggota' ?>">Kembali</a>
      </nav>
    </aside>

    <div class="main-area">
      <main class="content-int">
        <?= $this->renderSection('content') ?>
      </main>
    </div>
  </div>
</body>
</html>