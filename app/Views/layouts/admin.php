<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title ?? 'Dashboard Admin') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/perpustakaan.css') ?>">
</head>
<body>
  <?php $seg = service('uri')->getSegment(2); ?>
  <div class="app-shell">
    <aside class="sidebar" aria-label="Navigasi Admin">
      <a class="brand" href="<?= site_url('admin/dashboard') ?>">
        <span class="logo" aria-hidden="true">
          <img class="brand-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="">
        </span>
        <span class="brand-text">Perpustakaan<small>Panel Admin</small></span>
      </a>
      <nav class="side-menu" aria-label="Menu utama admin">
        <a href="<?= site_url('admin/dashboard') ?>" class="<?= empty($seg) || $seg === 'dashboard' ? 'on' : '' ?>" <?= empty($seg) || $seg === 'dashboard' ? 'aria-current="page"' : '' ?>>Dashboard</a>
        <a href="<?= site_url('admin/books') ?>" class="<?= $seg === 'books' ? 'on' : '' ?>" <?= $seg === 'books' ? 'aria-current="page"' : '' ?>>Data Buku</a>
        <a href="<?= site_url('admin/categories') ?>" class="<?= $seg === 'categories' ? 'on' : '' ?>" <?= $seg === 'categories' ? 'aria-current="page"' : '' ?>>Kategori</a>
        <a href="<?= site_url('admin/transactions') ?>" class="<?= $seg === 'transactions' ? 'on' : '' ?>" <?= $seg === 'transactions' ? 'aria-current="page"' : '' ?>>Peminjaman</a>
        <a href="<?= site_url('admin/fines') ?>" class="<?= $seg === 'fines' ? 'on' : '' ?>" <?= $seg === 'fines' ? 'aria-current="page"' : '' ?>>Denda</a>
        <a href="<?= site_url('admin/users') ?>" class="<?= $seg === 'users' ? 'on' : '' ?>" <?= $seg === 'users' ? 'aria-current="page"' : '' ?>>Pengguna</a>
      </nav>
    </aside>

    <div class="main-area">
      <header class="topbar-int">
        <h1><?= esc($title ?? 'Dashboard Admin') ?></h1>
        <div class="user-pill">
          <span class="role-badge">Admin</span>
          <span>Administrator Perpustakaan</span>
          <a class="btn xs ghost" href="<?= site_url('logout') ?>">Log Out</a>
        </div>
      </header>

      <main class="content-int">
        <?= $this->renderSection('content') ?>
      </main>
    </div>
  </div>
</body>
</html>