<?php
  $roleRaw = strtolower((string)($role ?? $peran ?? session()->get('peran') ?? session()->get('role') ?? 'anggota'));
  $isAdmin = ($roleRaw === 'admin');
?>
<?php if ($isAdmin): ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1E5631">
  <title><?= esc($title ?? 'Dashboard Admin') ?> | Perpustakaan Lentera Dunia</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/perpustakaan.css') ?>">
  <?= $this->renderSection('head') ?>
</head>
<body>
  <?php
    $adminName = $nama ?? session()->get('nama') ?? 'Admin Perpustakaan';
    $stats     = $stats ?? [];

    $totalJudulBuku    = (int)($stats['total_judul_buku'] ?? $total_buku ?? 0);
    $bukuDipinjam      = (int)($stats['buku_dipinjam'] ?? $total_dipinjam ?? 0);
    $anggotaTerdaftar  = (int)($stats['anggota_terdaftar'] ?? $total_anggota ?? 0);
    $pinjamanTerlambat = (int)($stats['pinjaman_terlambat'] ?? $total_terlambat ?? 0);

    $overdueLoans = $overdue_loans ?? $peminjaman_terlambat ?? [];
    $flashSuccess = session()->getFlashdata('success');
    $flashError   = session()->getFlashdata('error');
  ?>

  <div class="app-shell">
    <?php
  $currentSeg = service('uri')->getSegment(1);
?>
    <aside class="sidebar" aria-label="Navigasi Admin">
      <a class="brand" href="<?= site_url('beranda') ?>">
        <span class="logo" aria-hidden="true">
          <img class="brand-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="">
        </span>
        <span class="brand-text">Perpustakaan<small>Panel Admin</small></span>
      </a>

      <nav class="side-menu" aria-label="Menu utama admin">
        <a href="<?= site_url('dashboard') ?>"
           class="<?= ($currentSeg === 'dashboard' || $currentSeg === '') ? 'on' : '' ?>"
           <?= ($currentSeg === 'dashboard' || $currentSeg === '') ? 'aria-current="page"' : '' ?>>Ringkasan</a>
        <a href="<?= site_url('books') ?>"
           class="<?= ($currentSeg === 'books') ? 'on' : '' ?>"
           <?= ($currentSeg === 'books') ? 'aria-current="page"' : '' ?>>Katalog &amp; Kelola Buku</a>
        <a href="<?= site_url('beranda') ?>">Lihat Beranda Publik</a>
      </nav>
    </aside>

    <div class="main-area">
      <header class="topbar-int">
        <h1>Dashboard Admin</h1>
        <div class="user-pill">
          <span class="role-badge">Admin</span>
          <span><?= esc($adminName) ?></span>
          <a class="btn xs ghost" href="<?= site_url('logout') ?>">Log Out</a>
        </div>
      </header>

      <main class="content-int" id="konten">
        <?php if ($flashSuccess): ?>
          <div class="alert ok" role="status"><?= esc($flashSuccess) ?></div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="alert bad" role="alert"><?= esc($flashError) ?></div>
        <?php endif; ?>

        <div class="grid4">
          <div class="card stat">
            <b class="num"><?= number_format($totalJudulBuku, 0, ',', '.') ?></b>
            <span>Total Judul Buku</span>
          </div>
          <div class="card stat">
            <b class="num"><?= number_format($bukuDipinjam, 0, ',', '.') ?></b>
            <span>Buku Dipinjam</span>
          </div>
          <div class="card stat">
            <b class="num"><?= number_format($anggotaTerdaftar, 0, ',', '.') ?></b>
            <span>Anggota Terdaftar</span>
          </div>
          <div class="card stat <?= $pinjamanTerlambat > 0 ? 'bad' : '' ?>">
            <b class="num"><?= number_format($pinjamanTerlambat, 0, ',', '.') ?></b>
            <span>Pinjaman Terlambat</span>
          </div>
        </div>

        <div>
          <div class="row-head">
            <h2>Peringatan Peminjaman Terlambat</h2>
            <span class="small muted">Tarif denda: Rp1.000 / hari / eksemplar</span>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>NIM</th>
                  <th>Peminjam</th>
                  <th>Judul Buku</th>
                  <th>Jatuh Tempo</th>
                  <th>Terlambat</th>
                  <th>Denda</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($overdueLoans)): ?>
                  <?php foreach ($overdueLoans as $row): ?>
                    <?php
                      $nimPeminjam  = $row['nim'] ?? '-';
                      $namaPeminjam = $row['nama'] ?? $row['nama_peminjam'] ?? '-';
                      $judulBuku    = $row['judul'] ?? $row['judul_buku'] ?? '-';
                      $kodeBuku     = $row['kode'] ?? $row['kode_buku'] ?? '';
                      $jatuhTempo   = $row['jatuh_tempo'] ?? '-';
                      $hariTelat    = (int)($row['hari_terlambat'] ?? 0);
                      $nominalDenda = (int)($row['jumlah_denda'] ?? ($hariTelat * 1000));
                    ?>
                    <tr>
                      <td class="num"><?= esc($nimPeminjam) ?></td>
                      <td><div class="t"><?= esc($namaPeminjam) ?></div></td>
                      <td>
                        <div class="t"><?= esc($judulBuku) ?></div>
                        <?php if ($kodeBuku !== ''): ?>
                          <div class="s num"><?= esc($kodeBuku) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="num"><?= esc($jatuhTempo) ?></td>
                      <td><span class="tag bad num"><?= $hariTelat ?> hari</span></td>
                      <td class="num">Rp <?= number_format($nominalDenda, 0, ',', '.') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="empty-row">Tidak ada peminjaman yang terlambat saat ini.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  <?= $this->renderSection('scripts') ?>
</body>
</html>
<?php else: ?>
<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php
  $member         = $member ?? $user ?? [];
  $nama           = $member['nama'] ?? session()->get('nama') ?? 'Anggota Perpustakaan';
  $nim            = $member['nim'] ?? session()->get('nim') ?? '-';
  $jenisRaw       = strtolower((string)($member['jenis_anggota'] ?? session()->get('jenis_anggota') ?? 's1'));

  $jenisLabelMap = [
      's1'         => 'S.1 (Maks. 4 buku · 7 hari)',
      's1_skripsi' => 'S.1 Skripsi (Maks. 8 buku · 21 hari)',
      's2'         => 'S.2 (Maks. 6 buku · 7 hari)',
      's2_tesis'   => 'S.2 Tesis (Maks. 10 buku · 21 hari)',
  ];
  $kuotaDefaultMap = [
      's1'         => 4,
      's1_skripsi' => 8,
      's2'         => 6,
      's2_tesis'   => 10,
  ];

  $jenisLabel     = $jenisLabelMap[$jenisRaw] ?? strtoupper(str_replace('_', ' ', $jenisRaw));
  $kuotaMaks      = (int)($kuota_maks ?? $kuotaDefaultMap[$jenisRaw] ?? 4);

  $rawAktif       = $active_loans ?? $pinjaman_aktif ?? [];
  $rawPending     = $pending_loans ?? $pinjaman_menunggu ?? [];
  $rawHistory     = $history_loans ?? $riwayat_pinjaman ?? [];

  $aktifLoans = $rawAktif;
  $pendingLoans = $rawPending;
  $historyLoans = $rawHistory;

  $pinjamanAktifCount = (int)($pinjaman_aktif_count ?? count($aktifLoans));
  $jatuhTempoTerdekat = $jatuh_tempo_terdekat ?? ($aktifLoans[0]['jatuh_tempo'] ?? '-');
  $totalDenda         = (int)($total_denda ?? 0);
  $terlambatCount     = (int)($terlambat_count ?? 0);
  $loanNotifications  = $loan_notifications ?? [];
  $tarifDendaPerHari  = (int) ($tarif_denda_per_hari ?? 1000);

  $inisial = mb_strtoupper(mb_substr(trim($nama), 0, 1)) ?: 'A';
  $flashSuccess = session()->getFlashdata('success');
  $flashError   = session()->getFlashdata('error');
?>
<section class="view on" id="v-anggota">
  <div class="hero short">
    <h1>Area Anggota</h1>
    <p>Pantau batas peminjaman, tanggal jatuh tempo, perpanjangan pinjaman, serta status denda Anda.</p>
  </div>

  <div class="body">
    <div class="alert ok" id="anggotaFeedback" style="display:none;" role="status"></div>

    <?php if ($flashSuccess): ?>
      <div class="alert ok" role="status"><?= esc($flashSuccess) ?></div>
    <?php endif; ?>

    <?php if ($flashError): ?>
      <div class="alert bad" role="alert"><?= esc($flashError) ?></div>
    <?php endif; ?>

    <?php foreach ($loanNotifications as $notification): ?>
      <div class="alert <?= $notification['status'] === 'ditolak' ? 'bad' : 'ok' ?>" role="status">
        Pengajuan buku <strong><?= esc($notification['judul_buku']) ?></strong>
        <?= $notification['status'] === 'ditolak' ? 'ditolak.' : 'telah disetujui dan siap dipinjam.' ?>
      </div>
    <?php endforeach; ?>

    <?php if ($terlambatCount > 0): ?>
      <div class="alert bad" role="alert">
        Terdapat <strong><?= $terlambatCount ?></strong> pinjaman yang melewati jatuh tempo. Denda keterlambatan dihitung Rp<?= number_format($tarifDendaPerHari, 0, ',', '.') ?> per hari per eksemplar.
      </div>
    <?php endif; ?>

    <!-- Kartu Profil Anggota -->
    <div class="card">
      <div class="profile">
        <div class="avatar" aria-hidden="true"><?= esc($inisial) ?></div>
        <div style="flex:1; min-width:220px;">
          <h3><?= esc($nama) ?></h3>
          <p class="small muted num">NIM: <?= esc($nim) ?> &middot; <?= esc($jenisLabel) ?></p>
        </div>
        <div class="btn-row">
          <a class="btn sm" href="<?= site_url('books') ?>">Cari Buku di OPAC</a>
        </div>
      </div>
    </div>

    <!-- 3 Kartu Ringkasan -->
    <div class="grid3">
      <div class="card stat">
        <b class="num"><?= $pinjamanAktifCount ?> / <?= $kuotaMaks ?></b>
        <span>Pinjaman Aktif</span>
      </div>
      <div class="card stat <?= $terlambatCount > 0 ? 'bad' : '' ?>">
        <b class="num"><?= esc($jatuhTempoTerdekat ?: '-') ?></b>
        <span>Jatuh Tempo Terdekat</span>
      </div>
      <div class="card stat <?= $totalDenda > 0 ? 'bad' : '' ?>">
        <b class="num">Rp <?= number_format($totalDenda, 0, ',', '.') ?></b>
        <span>Total Denda</span>
      </div>
    </div>

    <!-- Navigasi Tab -->
    <div>
      <div class="tabs" role="tablist" aria-label="Daftar peminjaman anggota">
        <button type="button" class="on" role="tab" aria-selected="true" data-tab="tab-aktif">
          Pinjaman Aktif (<?= count($aktifLoans) ?>)
        </button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab="tab-menunggu">
          Menunggu Persetujuan (<?= count($pendingLoans) ?>)
        </button>
        <button type="button" class="tab-btn" role="tab" aria-selected="false" data-tab="tab-riwayat">
          Riwayat Peminjaman (<?= count($historyLoans) ?>)
        </button>
      </div>

      <!-- Tab 1: Pinjaman Aktif -->
      <div class="pane on" id="tab-aktif" role="tabpanel" style="margin-top:16px;">
        <div class="tablebox">
          <div class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Buku</th>
                  <th>Tgl Pinjam</th>
                  <th>Jatuh Tempo</th>
                  <th>Perpanjangan</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($aktifLoans)): ?>
                  <?php foreach ($aktifLoans as $loan): ?>
                    <?php
                      $loanId        = $loan['id'] ?? '';
                      $judulBuku     = $loan['judul'] ?? $loan['judul_buku'] ?? '-';
                      $kodeBuku      = $loan['kode'] ?? $loan['kode_buku'] ?? '';
                      $tglPinjam     = $loan['tanggal_pinjam'] ?? '-';
                      $jatuhTempo    = $loan['jatuh_tempo'] ?? '-';
                      $jmlPerpanjang = (int)($loan['jumlah_perpanjangan'] ?? 0);
                      $isTerlambat   = !empty($loan['terlambat']) || ($jatuhTempo !== '-' && $jatuhTempo < date('Y-m-d'));
                      $canExtend     = ($jmlPerpanjang < 1) && !$isTerlambat && !empty($loanId);
                    ?>
                    <tr>
                      <td>
                        <div class="t"><?= esc($judulBuku) ?></div>
                        <?php if ($kodeBuku !== ''): ?>
                          <div class="s num"><?= esc($kodeBuku) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="num"><?= esc($tglPinjam) ?></td>
                      <td class="num due-col"><?= esc($jatuhTempo) ?></td>
                      <td class="num renew-col"><?= $jmlPerpanjang ?> / 1 kali</td>
                      <td>
                        <?php if ($isTerlambat): ?>
                          <span class="tag bad">Terlambat</span>
                        <?php else: ?>
                          <span class="tag ok">Dipinjam</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($canExtend): ?>
                          <form method="post" action="<?= site_url('loans/extend/' . $loanId) ?>" style="display:inline;">
                            <?= csrf_field() ?>
                            <button class="btn xs ghost" type="submit">Perpanjang</button>
                          </form>
                        <?php else: ?>
                          <button class="btn xs ghost" type="button" disabled>Perpanjang</button>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="empty-row">Belum ada pinjaman aktif saat ini.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <p class="small muted" style="margin-top:10px;">
          Ketentuan: perpanjangan berlaku maksimal 1 kali (7 hari) sebelum jatuh tempo dan selama tidak melewati batas waktu.
        </p>
      </div>

      <!-- Tab 2: Menunggu Persetujuan -->
      <div class="pane" id="tab-menunggu" role="tabpanel" style="margin-top:16px;">
        <div class="tablebox">
          <div class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Buku</th>
                  <th>Tgl Pengajuan</th>
                  <th>Jatuh Tempo Rencana</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($pendingLoans)): ?>
                  <?php foreach ($pendingLoans as $loan): ?>
                    <?php
                      $judulBuku  = $loan['judul'] ?? $loan['judul_buku'] ?? '-';
                      $kodeBuku   = $loan['kode'] ?? $loan['kode_buku'] ?? '';
                      $tglAjuan   = $loan['tanggal_pinjam'] ?? $loan['dibuat_pada'] ?? '-';
                      $jatuhTempo = $loan['jatuh_tempo'] ?? '-';
                    ?>
                    <tr>
                      <td>
                        <div class="t"><?= esc($judulBuku) ?></div>
                        <?php if ($kodeBuku !== ''): ?>
                          <div class="s num"><?= esc($kodeBuku) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="num"><?= esc($tglAjuan) ?></td>
                      <td class="num"><?= esc($jatuhTempo) ?></td>
                      <td><span class="tag wait">Menunggu</span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="4" class="empty-row">Tidak ada pengajuan peminjaman yang menunggu persetujuan.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Tab 3: Riwayat Peminjaman -->
      <div class="pane" id="tab-riwayat" role="tabpanel" style="margin-top:16px;">
        <div class="tablebox">
          <div class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Buku</th>
                  <th>Tgl Pinjam</th>
                  <th>Tgl Kembali</th>
                  <th>Status</th>
                  <th>Denda</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($historyLoans)): ?>
                  <?php foreach ($historyLoans as $loan): ?>
                    <?php
                      $judulBuku  = $loan['judul'] ?? $loan['judul_buku'] ?? '-';
                      $kodeBuku   = $loan['kode'] ?? $loan['kode_buku'] ?? '';
                      $tglPinjam  = $loan['tanggal_pinjam'] ?? '-';
                      $tglKembali = $loan['tanggal_kembali'] ?? '-';
                      $statusLoan = strtolower((string)($loan['status'] ?? 'dikembalikan'));
                      $dendaLoan  = (int)($loan['jumlah_denda'] ?? $loan['denda'] ?? 0);
                    ?>
                    <tr>
                      <td>
                        <div class="t"><?= esc($judulBuku) ?></div>
                        <?php if ($kodeBuku !== ''): ?>
                          <div class="s num"><?= esc($kodeBuku) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="num"><?= esc($tglPinjam) ?></td>
                      <td class="num"><?= esc($tglKembali) ?></td>
                      <td>
                        <?php if ($statusLoan === 'ditolak'): ?>
                          <span class="tag bad">Ditolak</span>
                        <?php elseif ($statusLoan === 'dikembalikan'): ?>
                          <span class="tag soft">Dikembalikan</span>
                        <?php else: ?>
                          <span class="tag ok"><?= esc(ucfirst($statusLoan)) ?></span>
                        <?php endif; ?>
                      </td>
                      <td class="num">Rp <?= number_format($dendaLoan, 0, ',', '.') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="5" class="empty-row">Belum ada riwayat peminjaman.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
  var tabButtons = document.querySelectorAll('.tabs button[data-tab]');
  var panes = document.querySelectorAll('.pane');

  if (tabButtons.length && panes.length) {
    tabButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-tab');
        tabButtons.forEach(function (b) {
          b.classList.remove('on');
          b.setAttribute('aria-selected', 'false');
        });
        panes.forEach(function (p) {
          p.classList.remove('on');
        });

        btn.classList.add('on');
        btn.setAttribute('aria-selected', 'true');
        var targetPane = document.getElementById(targetId);
        if (targetPane) targetPane.classList.add('on');
      });
    });
  }

})();
</script>
<?= $this->endSection() ?>
<?php endif; ?>