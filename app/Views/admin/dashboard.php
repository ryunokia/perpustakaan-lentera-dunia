<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin - Perpustakaan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
</head>
<body>
  <div class="app-shell">
    <!-- SIDEBAR 6 MENU ADMIN -->
    <aside>
      <div class="sidebar-brand">
          Perpustakaan<br><small style="font-weight:normal; color:#64748B;">Panel Admin</small>
      </div>
      <ul class="sidebar-menu">
          <li><a href="#" class="active">Dashboard</a></li>
          <li><a href="#">Data Buku</a></li>
          <li><a href="#">Kategori</a></li>
          <li><a href="#">Peminjaman</a></li>
          <li><a href="#">Denda</a></li>
          <li><a href="#">Pengguna</a></li>
      </ul>
    </aside>

    <!-- MAIN AREA -->
    <div class="main-area">
      <header class="topbar-int">
        <h1>Dashboard Perpustakaan</h1>
        <div class="user-profile">
          <span>Administrator</span>
          <a class="btn ghost sm" href="<?= site_url('logout') ?>">Log Out</a>
        </div>
      </header>

      <main class="content-int">
        <div class="page-header" style="margin-bottom: 24px;">
          <h2>Ringkasan Aktivitas</h2>
          <p style="color: #64748b; font-size: 14px;">Pemantauan sistem dan data operasional perpustakaan.</p>
        </div>

        <!-- 4 Kartu Statistik -->
        <div class="stats-grid">
          <div class="stat-card">
            <span class="stat-label">Total Judul Buku</span>
            <h3 class="stat-value">120</h3>
          </div>
          <div class="stat-card">
            <span class="stat-label">Buku Dipinjam</span>
            <h3 class="stat-value">45</h3>
          </div>
          <div class="stat-card">
            <span class="stat-label">Anggota Terdaftar</span>
            <h3 class="stat-value">85</h3>
          </div>
          <div class="stat-card">
            <span class="stat-label" style="color: #ef4444;">Pinjaman Terlambat</span>
            <h3 class="stat-value" style="color: #ef4444;">3</h3>
          </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>