<?php
/**
 * app/Views/landing.php
 * One-page website Perpustakaan Lentera Dunia (route "/").
 */
$stats        = $stats ?? [];
$categories   = $categories ?? [];
$books        = $books ?? [];
$aturan       = $aturan ?? [];
$tarifDenda   = (int) ($tarifDenda ?? 1000);
$keyword      = (string) ($keyword ?? '');
$kategoriId   = $kategoriId ?? null;
$statusFilter = (string) ($statusFilter ?? '');
$totalHasil   = (int) ($totalHasil ?? count($books));
$curPage      = (int) ($curPage ?? 1);
$pageCount    = (int) ($pageCount ?? 1);
$isLoggedIn   = (bool) ($isLoggedIn ?? false);
$isAdmin      = (bool) ($isAdmin ?? false);
$namaUser     = (string) ($namaUser ?? '');
$member       = $member ?? null;
$isFiltered   = $keyword !== '' || !empty($kategoriId) || $statusFilter !== '';

$home = rtrim(base_url(), '/') . '/';

/* ---------- Ikon & helper kecil ---------- */
$ic = [
    'search'  => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
    'reset'   => '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>',
    'x'       => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    'check'   => '<polyline points="20 6 9 17 4 12"/>',
    'alert'   => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    'info'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    'card'    => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
    'book'    => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V4H6.5A2.5 2.5 0 0 0 4 6.5z"/><path d="M4 6.5v13A2.5 2.5 0 0 0 6.5 22H20"/>',
    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
    'refresh' => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
    'up'      => '<polyline points="7 11 12 6 17 11"/><polyline points="7 17 12 12 17 17"/>',
    'accessibility' => '<circle cx="12" cy="4" r="2"/><path d="M6 7h12"/><path d="M12 7v5"/><path d="M8.5 20l3.5-8 3.5 8"/><path d="M8 12l4 2 4-2"/>',
];
$svg = static fn (string $inner, int $s = 18): string =>
    '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
$tip = static fn (string $id, string $text, string $pos = 'top'): string =>
    '<span id="' . $id . '" role="tooltip" class="lp-tooltip lp-tooltip--' . $pos . '">' . esc($text) . '</span>';

$nf  = static fn ($n): string => number_format((int) $n, 0, ',', '.');
$rp  = static fn ($n): string => 'Rp ' . number_format((int) $n, 0, ',', '.');
$tgl = static fn (?string $d): string => $d ? date('d-m-Y', strtotime($d)) : '-';

/* ---------- Pemberitahuan (flash) sebagai toast ---------- */
$welcome = null;
$toasts  = [];
if ($m = session()->getFlashdata('success')) {
    if (preg_match('/^Selamat datang,\s*(.+?)\.?$/u', (string) $m, $mm)) {
        $welcome = $mm[1];
    } else {
        $toasts[] = ['ok', $m];
    }
}
if ($m = session()->getFlashdata('info'))  { $toasts[] = ['info', $m]; }
if ($m = session()->getFlashdata('error')) { $toasts[] = ['bad', $m]; }
$toastIcon = ['ok' => 'check', 'info' => 'info', 'bad' => 'alert'];
$toastN    = 0;

// Informasi kontak (sama dengan footer layouts/public.php)
$alamat   = 'Institut Widya Pratama Pekalongan';
$email    = 'perpustakaan@widyapratama.ac.id';
$telp     = '(0285) 423-1234';
$gmapsUrl = 'https://www.google.com/maps/search/?api=1&query=-6.875530693123198,109.66215077475636';
$gmapsEmbedUrl = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.125774220463!2d109.66215077475636!3d-6.875530693123198!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7025d80e03b5e9%3A0x3be4e1ed9ecee65c!2sInstitut%20Widya%20Pratama!5e0!3m2!1sid!2sid!4v1796561453846!5m2!1sid!2sid';

// URL OPAC: tetap di halaman ini, lalu melompat ke #koleksi
$koleksiUrl = static function (array $override = []) use ($home, $keyword, $kategoriId, $statusFilter): string {
    $q = [
        'q'           => $keyword !== '' ? $keyword : null,
        'kategori_id' => !empty($kategoriId) ? (int) $kategoriId : null,
        'status'      => $statusFilter !== '' ? $statusFilter : null,
    ];
    foreach ($override as $k => $v) {
        $q[$k] = $v;
    }
    $q = array_filter($q, static fn ($v) => $v !== null && $v !== '');
    return $home . ($q ? '?' . http_build_query($q) : '') . '#koleksi';
};

$services = [
    [
        'judul' => 'Katalog online (OPAC)',
        'isi'   => 'Cari buku berdasarkan judul, pengarang, kode, atau kategori, lengkap dengan status stok yang selalu diperbarui.',
        'ikon'  => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'target'=> '#koleksi',
    ],
    [
        'judul' => 'Peminjaman buku online',
        'isi'   => 'Ajukan peminjaman dari akun anggota. Pustakawan memverifikasi pengajuan, lalu stok berkurang otomatis.',
        'ikon'  => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'target'=> $isLoggedIn ? site_url('loans') : site_url('login'),
    ],
    [
        'judul' => 'Ruang baca yang nyaman',
        'isi'   => 'Tempat membaca dan mengerjakan tugas di kampus. Jam layanan tercantum di bagian kontak.',
        'ikon'  => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'target'=> '#kontak',
    ],
    [
        'judul' => 'Keanggotaan digital',
        'isi'   => 'Satu akun NIM untuk mengajukan pinjaman, memperpanjang, dan membayar denda online. Batas pinjam menyesuaikan jenis anggota.',
        'ikon'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'target'=> $isLoggedIn ? '#anggota' : site_url('login'),
    ],
];

$langkah = [
    ['Masuk akun', 'Login dengan NIM dan kata sandi, atau daftar sebagai anggota baru.'],
    ['Cari di katalog', 'Pilih buku yang diinginkan dan pastikan stoknya masih tersedia.'],
    ['Ajukan pinjaman', 'Klik Pinjam. Pustakawan memverifikasi, lalu stok berkurang otomatis.'],
    ['Kembalikan tepat waktu', 'Pantau jatuh tempo di Area Anggota atau perpanjang sebelum terlambat.'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1E5631">
  <meta name="description" content="Perpustakaan Lentera Dunia, Institut Widya Pratama Pekalongan. Telusuri katalog, ajukan peminjaman, dan pantau jatuh tempo secara online.">
  <title><?= esc($title ?? 'Beranda') ?> | Perpustakaan Lentera Dunia</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/landing.css') ?>">
</head>
<body>
  <a class="lp-skip" href="#konten">Lewati ke konten</a>

  <!-- ===== NAVBAR ===== -->
  <header class="lp-top" id="lpTop">
    <div class="lp-top__in">
      <a class="lp-brand" href="#beranda" aria-label="Perpustakaan Lentera Dunia, kembali ke beranda">
        <img class="lp-brand__logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="" width="40" height="40">
        <span class="lp-brand__text">Perpustakaan<small>Lentera Dunia</small></span>
      </a>

      <button type="button" class="lp-burger" id="lpBurger"
              aria-controls="lpMenu" aria-expanded="false" aria-label="Buka menu">
        <span></span><span></span><span></span>
      </button>

      <div class="lp-menu" id="lpMenu">
        <nav class="lp-nav" aria-label="Menu halaman">
          <a href="#beranda">Beranda</a>
          <a href="#tentang">Tentang Kami</a>
          <a href="#layanan">Layanan &amp; Fitur</a>
          <a href="#koleksi">Koleksi (OPAC)</a>
          <a href="#anggota">Area Anggota</a>
          <a href="#kontak">Jam &amp; Kontak</a>
        </nav>

        <div class="lp-actions">
          <?php if ($isLoggedIn): ?>
            <a class="lp-btn lp-btn--ghost lp-btn--sm" href="<?= site_url('logout') ?>">Log Out</a>
          <?php else: ?>
            <a class="lp-btn lp-btn--ghost lp-btn--sm" href="<?= site_url('login') ?>">Login</a>
            <a class="lp-btn lp-btn--sm" href="<?= site_url('register') ?>">Daftar</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <?php if ($welcome !== null || $toasts): ?>
    <div class="lp-toasts" aria-live="polite">
      <?php if ($welcome !== null): ?>
        <?php $toastN++; ?>
        <div class="lp-toast" role="status">
          <span class="lp-toast__ico"><?= $svg($ic['check'], 18) ?></span>
          <div class="lp-toast__txt">
            <strong>Selamat datang, <?= esc($welcome) ?></strong>
            <?php if ($isAdmin): ?>
              <span>Anda berhasil masuk. Kelola perpustakaan di <a href="<?= site_url('admin/dashboard') ?>">Panel Admin</a>.</span>
            <?php else: ?>
              <span>Anda berhasil masuk. Pinjaman dan denda ada di <a href="#anggota">Area Anggota</a>.</span>
            <?php endif; ?>
          </div>
          <span class="lp-tipwrap">
            <button type="button" class="lp-iconbtn" data-toast-close aria-label="Tutup pemberitahuan" aria-describedby="tip-toast-<?= $toastN ?>"><?= $svg($ic['x'], 18) ?></button>
            <?= $tip('tip-toast-' . $toastN, 'Tutup pemberitahuan', 'below') ?>
          </span>
        </div>
      <?php endif; ?>

      <?php foreach ($toasts as [$tipe, $pesan]): ?>
        <?php $toastN++; ?>
        <div class="lp-toast lp-toast--<?= $tipe === 'ok' ? 'ok' : $tipe ?>" role="<?= $tipe === 'bad' ? 'alert' : 'status' ?>">
          <span class="lp-toast__ico"><?= $svg($ic[$toastIcon[$tipe]], 18) ?></span>
          <div class="lp-toast__txt"><strong><?= esc($pesan) ?></strong></div>
          <span class="lp-tipwrap">
            <button type="button" class="lp-iconbtn" data-toast-close aria-label="Tutup pemberitahuan" aria-describedby="tip-toast-<?= $toastN ?>"><?= $svg($ic['x'], 18) ?></button>
            <?= $tip('tip-toast-' . $toastN, 'Tutup pemberitahuan', 'below') ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <main id="konten">

    <!-- ===== #beranda : HERO ===== -->
    <section class="lp-hero" id="beranda" aria-labelledby="heroTitle">
      <div class="lp-wrap lp-hero__grid">
        <div class="lp-hero__copy">
          <h1 id="heroTitle">Menyalakan kebiasaan membaca di seluruh kampus.</h1>
          <p class="lp-lead">
            Telusuri koleksi lewat katalog online, ajukan peminjaman dari akun anggota,
            lalu pantau jatuh tempo dan denda tanpa antre di meja sirkulasi.
          </p>
          <div class="lp-cta">
            <a class="lp-btn lp-btn--lg" href="#koleksi">Telusuri katalog</a>
            <?php if ($isLoggedIn && $isAdmin): ?>
              <a class="lp-btn lp-btn--lg lp-btn--ghost" href="<?= site_url('admin/dashboard') ?>">Buka Panel Admin</a>
            <?php elseif ($isLoggedIn): ?>
              <a class="lp-btn lp-btn--lg lp-btn--ghost" href="#anggota">Area Anggota</a>
            <?php else: ?>
              <a class="lp-btn lp-btn--lg lp-btn--ghost" href="<?= site_url('login') ?>">Login anggota</a>
            <?php endif; ?>
          </div>
          <?php if ($isLoggedIn && !$isAdmin): ?>
            <p class="lp-hint">
              Halo, <strong><?= esc($namaUser) ?></strong>.
              Pinjaman dan denda Anda ada di <a href="#anggota">Area Anggota</a>.
            </p>
          <?php elseif (!$isLoggedIn): ?>
            <p class="lp-hint">
              Mahasiswa Institut Widya Pratama?
              <a href="<?= site_url('register') ?>">Daftar sebagai anggota</a>
              atau <a href="<?= site_url('login') ?>">masuk ke akun Anda</a>.
            </p>
          <?php endif; ?>
        </div>

        <div class="lp-illus">
          <?= $this->include('auth/_ilustrasi') ?>
        </div>
      </div>
    </section>

    <!-- ===== #tentang ===== -->
    <section class="lp-sec" id="tentang" aria-labelledby="tentangTitle">
      <div class="lp-wrap lp-about">
        <div class="lp-about__text">
          <h2 id="tentangTitle">Tentang perpustakaan</h2>
          <p>
            Perpustakaan Lentera Dunia melayani mahasiswa S.1 dan S.2 Institut Widya Pratama
            Pekalongan. Buku teks, referensi, serta skripsi dan tesis dikelola dalam satu sistem
            sirkulasi, sehingga stok dan status pinjaman di katalog selalu sama dengan kondisi di rak.
          </p>
          <p>
            Visi kami sederhana: buku mudah ditemukan, mudah dipinjam, dan dikembalikan tepat waktu.
            Semua proses itu bisa Anda lakukan dari satu akun.
          </p>
        </div>

        <dl class="lp-stats">
          <div class="lp-stat">
            <span class="lp-stat__icon" aria-hidden="true">&#128218;</span>
            <dt>Judul buku</dt>
            <dd class="num" data-count="<?= (int) ($stats['buku'] ?? 0) ?>">0</dd>
          </div>
          <div class="lp-stat">
            <span class="lp-stat__icon" aria-hidden="true">&#128214;</span>
            <dt>Koleksi referensi</dt>
            <dd class="num" data-count="<?= (int) ($stats['referensi'] ?? 0) ?>">0</dd>
          </div>
          <div class="lp-stat">
            <span class="lp-stat__icon" aria-hidden="true">&#127891;</span>
            <dt>Skripsi dan tesis</dt>
            <dd class="num" data-count="<?= (int) ($stats['tugas_akhir'] ?? 0) ?>">0</dd>
          </div>
          <div class="lp-stat">
            <span class="lp-stat__icon" aria-hidden="true">&#128101;</span>
            <dt>Anggota terdaftar</dt>
            <dd class="num" data-count="<?= (int) ($stats['anggota'] ?? 0) ?>">0</dd>
          </div>
        </dl>
      </div>
    </section>

    <!-- ===== #layanan ===== -->
    <section class="lp-sec lp-sec--soft" id="layanan" aria-labelledby="layananTitle">
      <div class="lp-wrap">
        <div class="lp-head">
          <h2 id="layananTitle">Layanan dan fitur</h2>
          <p>Yang bisa Anda lakukan di Perpustakaan Lentera Dunia, di kampus maupun dari ponsel.</p>
        </div>

        <ul class="lp-services">
          <?php foreach ($services as $svc): ?>
            <li>
              <a class="lp-service-card" href="<?= esc($svc['target']) ?>">
                <span class="lp-ico" aria-hidden="true"><?= $svg($svc['ikon'], 22) ?></span>
                <span class="lp-service-card__copy">
                  <strong><?= esc($svc['judul']) ?></strong>
                  <span><?= esc($svc['isi']) ?></span>
                </span>
                <span class="lp-service-card__arrow" aria-hidden="true">&rarr;</span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>

        <h3 class="lp-sub">Alur peminjaman buku</h3>
        <ol class="lp-steps">
          <?php foreach ($langkah as [$judulLangkah, $isiLangkah]): ?>
            <li tabindex="0">
              <div>
                <h4><?= esc($judulLangkah) ?></h4>
                <p><?= esc($isiLangkah) ?></p>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>

        <?php if (!empty($aturan)): ?>
          <h3 class="lp-sub">Aturan peminjaman berdasarkan jenis keanggotaan</h3>
          <div class="lp-tablebox">
            <table class="lp-table">
              <thead>
                <tr>
                  <th scope="col">Jenis keanggotaan</th>
                  <th scope="col">Maksimal pinjam</th>
                  <th scope="col">Masa pinjam</th>
                  <th scope="col">Perpanjangan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($aturan as $row): ?>
                  <tr>
                    <th scope="row"><?= esc($row['label']) ?></th>
                    <td class="num"><?= (int) $row['max_buku'] ?> eksemplar</td>
                    <td class="num"><?= (int) $row['masa_pinjam_hari'] ?> hari</td>
                    <td>
                      <?= !empty($row['bisa_perpanjang'])
                          ? '1 kali (' . (int) $row['hari_perpanjang'] . ' hari)'
                          : 'Tidak dapat diperpanjang' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="lp-note">Denda keterlambatan: <?= $rp($tarifDenda) ?> per hari per eksemplar.</p>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===== #koleksi : OPAC LENGKAP ===== -->
    <section class="lp-sec" id="koleksi" aria-labelledby="koleksiTitle">
      <div class="lp-wrap">
        <div class="lp-head">
          <h2 id="koleksiTitle">Katalog koleksi (OPAC)</h2>
          <p>Cari judul, pengarang, atau kode buku, cek ketersediaannya, lalu ajukan peminjaman langsung dari sini.</p>
        </div>

        <form class="lp-filter" method="get" action="<?= $home ?>#koleksi" role="search">
          <div class="lp-field lp-field--grow">
            <label for="lpQ">Judul, pengarang, atau kode</label>
            <input id="lpQ" type="search" name="q" value="<?= esc($keyword) ?>" placeholder="Contoh: basis data">
          </div>
          <div class="lp-field">
            <label for="lpStatus">Status</label>
            <select id="lpStatus" name="status">
              <option value="">Semua status</option>
              <option value="tersedia" <?= $statusFilter === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
              <option value="dipinjam" <?= $statusFilter === 'dipinjam' ? 'selected' : '' ?>>Stok habis</option>
            </select>
          </div>
          <?php if (!empty($kategoriId)): ?>
            <input type="hidden" name="kategori_id" value="<?= (int) $kategoriId ?>">
          <?php endif; ?>

          <div class="lp-filter__actions">
            <button class="lp-btn" type="submit"><?= $svg($ic['search'], 16) ?>Cari</button>
            <span class="lp-tipwrap">
              <a class="lp-iconbtn" href="<?= esc($home . '#koleksi', 'attr') ?>" aria-label="Reset filter" aria-describedby="tip-reset"><?= $svg($ic['reset'], 18) ?></a>
              <?= $tip('tip-reset', 'Reset filter', 'top') ?>
            </span>
          </div>
        </form>

        <?php if (!empty($categories)): ?>
          <ul class="lp-chips" aria-label="Filter kategori">
            <li>
              <a class="lp-chip" href="<?= esc($koleksiUrl(['kategori_id' => null]), 'attr') ?>"
                 <?= empty($kategoriId) ? 'aria-current="true"' : '' ?>>Semua kategori</a>
            </li>
            <?php foreach ($categories as $c): ?>
              <li>
                <a class="lp-chip" href="<?= esc($koleksiUrl(['kategori_id' => (int) $c['id']]), 'attr') ?>"
                   <?= (int) $kategoriId === (int) $c['id'] ? 'aria-current="true"' : '' ?>>
                  <?= esc($c['nama']) ?>
                  <span class="lp-chip__n num"><?= (int) $c['jumlah'] ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <p class="lp-resultmeta" role="status">
          <span class="num"><?= $nf($totalHasil) ?></span> koleksi ditemukan<?= $pageCount > 1 ? ', halaman ' . $curPage . ' dari ' . $pageCount : '' ?>.
          <?php if ($isFiltered): ?>
            <a class="lp-link" href="<?= esc($home . '#koleksi', 'attr') ?>">Hapus filter</a>
          <?php endif; ?>
        </p>

        <?php if (!empty($books)): ?>
          <ul class="lp-books">
            <?php foreach ($books as $b): ?>
              <?php
                $stok = (int) ($b['stok'] ?? 0);
                $meta = trim(($b['nama_kategori'] ?? '') . (!empty($b['tahun']) ? ', ' . $b['tahun'] : ''), ', ');
                $lokasiRak = trim((string) ($b['lokasi_rak'] ?? ''));
              ?>
              <li class="lp-book">
                <span class="lp-book__spine" aria-hidden="true"></span>
                <div class="lp-book__body">
                  <strong><a href="<?= site_url('books/detail/' . (int) $b['id']) ?>" style="color:inherit;text-decoration:none"><?= esc($b['judul']) ?></a></strong>
                  <span><?= esc($b['pengarang']) ?></span>
                  <small><?= esc($meta) ?></small>
                  <small class="num">Kode <?= esc($b['kode']) ?></small>
                  <small>Lokasi rak: <?= esc($lokasiRak !== '' ? $lokasiRak : '-') ?></small>
                </div>
                <div class="lp-book__side">
                  <span class="lp-tag <?= $stok > 0 ? 'lp-tag--ok' : 'lp-tag--bad' ?>">
                    <?= $stok > 0 ? 'Tersedia ' . $stok : 'Stok habis' ?>
                  </span>

                  <?php if ($stok > 0 && !$isLoggedIn): ?>
                    <a class="lp-btn lp-btn--sm" href="<?= site_url('login') ?>">Pinjam</a>
                  <?php elseif ($stok > 0 && !$isAdmin): ?>
                    <form method="post" action="<?= site_url('loans/store') ?>" data-jump="koleksi" data-once>
                      <?= csrf_field() ?>
                      <input type="hidden" name="buku_id" value="<?= (int) $b['id'] ?>">
                      <input type="hidden" name="kembali" value="home">
                      <button class="lp-btn lp-btn--sm" type="submit">Pinjam</button>
                    </form>
                  <?php endif; ?>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>

          <?php if ($pageCount > 1): ?>
            <?php
              $from = max(1, $curPage - 2);
              $to   = min($pageCount, $curPage + 2);
            ?>
            <nav class="lp-pager" aria-label="Halaman katalog">
              <?php if ($curPage > 1): ?>
                <a href="<?= esc($koleksiUrl(['page' => $curPage - 1]), 'attr') ?>" rel="prev">Sebelumnya</a>
              <?php endif; ?>
              <?php for ($p = $from; $p <= $to; $p++): ?>
                <a href="<?= esc($koleksiUrl(['page' => $p]), 'attr') ?>"
                   <?= $p === $curPage ? 'aria-current="page"' : '' ?>><?= $p ?></a>
              <?php endfor; ?>
              <?php if ($curPage < $pageCount): ?>
                <a href="<?= esc($koleksiUrl(['page' => $curPage + 1]), 'attr') ?>" rel="next">Berikutnya</a>
              <?php endif; ?>
            </nav>
          <?php endif; ?>

        <?php elseif ($isFiltered): ?>
          <div class="lp-empty">
            <p><strong>Tidak ada buku yang cocok.</strong></p>
            <p>Coba kata kunci lain, ubah status, atau pilih kategori yang berbeda.</p>
            <a class="lp-btn lp-btn--sm" href="<?= esc($home . '#koleksi', 'attr') ?>">Tampilkan semua koleksi</a>
          </div>
        <?php else: ?>
          <div class="lp-empty">
            <p><strong>Katalog belum berisi buku.</strong></p>
            <p>Koleksi akan tampil di sini setelah pustakawan menambahkannya.</p>
            <?php if ($isLoggedIn && $isAdmin): ?>
              <a class="lp-btn lp-btn--sm" href="<?= site_url('admin/books/create') ?>">Tambah buku</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===== #anggota : AREA ANGGOTA ===== -->
    <section class="lp-sec lp-sec--soft" id="anggota" aria-labelledby="anggotaTitle">
      <div class="lp-wrap">

        <?php if ($member): ?>
          <?php
            $ar       = $member['aturan'];
            $kuota    = max(1, (int) $member['kuota']);
            $terpakai = (int) $member['terpakai'];
            $persen   = min(1, $terpakai / $kuota);
            $dendaStatus = [
                'belum'      => ['Belum dibayar', 'lp-tag--bad'],
                'verifikasi' => ['Menunggu verifikasi', 'lp-tag--wait'],
                'ditolak'    => ['Bukti ditolak', 'lp-tag--bad'],
                'pending'    => ['Menunggu pembayaran', 'lp-tag--wait'],
                'proses'     => ['Sedang diproses', 'lp-tag--wait'],
                'gagal'      => ['Pembayaran gagal', 'lp-tag--bad'],
                'lunas'      => ['Lunas', 'lp-tag--ok'],
            ];
          ?>
          <div class="lp-head lp-head--row">
            <div>
              <span class="lp-eyebrow">Dashboard anggota</span>
              <h2 id="anggotaTitle">Halo, <?= esc($member['nama']) ?>!</h2>
              <p>Pantau aktivitas perpustakaan, kelola pinjaman, dan lihat status denda dari satu tempat.</p>
            </div>
            <a class="lp-btn lp-btn--sm" href="#koleksi"><?= $svg($ic['search'], 16) ?>Cari buku</a>
          </div>

          <div class="lp-me">
            <div class="lp-me__id">
              <span class="lp-avatar" aria-hidden="true"><?= esc($member['inisial']) ?></span>
              <div>
                <p class="lp-me__name"><?= esc($member['nama']) ?></p>
                <p class="lp-me__meta">NIM <span class="num"><?= esc($member['nim']) ?></span>, anggota <?= esc($ar['label']) ?></p>
                <p class="lp-me__meta">Maksimal <?= (int) $ar['max_buku'] ?> buku, masa pinjam <?= (int) $ar['masa_pinjam_hari'] ?> hari.</p>
              </div>
            </div>
            <div class="lp-me__quota">
              <p>Kuota pinjaman terpakai <strong class="num"><?= $terpakai ?> / <?= $kuota ?></strong></p>
              <div class="lp-meter <?= $terpakai >= $kuota ? 'is-full' : '' ?>" role="img" aria-label="Kuota terpakai <?= $terpakai ?> dari <?= $kuota ?>">
                <span style="--p:<?= round($persen, 3) ?>"></span>
              </div>
              <small>Termasuk pengajuan yang menunggu persetujuan.</small>
            </div>
          </div>

          <nav class="lp-quick" aria-label="Menu cepat area anggota">
            <a href="#koleksi">
              <?= $svg($ic['search'], 18) ?>
              <span><strong>Cari buku</strong><small>Telusuri katalog OPAC</small></span>
            </a>
            <a href="#anggota-pinjaman">
              <?= $svg($ic['book'], 18) ?>
              <span><strong>Pinjaman saya</strong><small><?= count($member['aktif']) ?> buku aktif</small></span>
            </a>
            <a href="#anggota-denda">
              <?= $svg($ic['card'], 18) ?>
              <span><strong>Denda & pembayaran</strong><small><?= $rp($member['total_denda']) ?> belum dibayar</small></span>
            </a>
            <a href="#anggota-riwayat">
              <?= $svg($ic['history'], 18) ?>
              <span><strong>Riwayat</strong><small>Aktivitas peminjaman</small></span>
            </a>
          </nav>

          <?php if ($member['terlambat'] > 0): ?>
            <p class="lp-alert lp-alert--bad" role="alert">
              <?= (int) $member['terlambat'] ?> pinjaman sudah melewati jatuh tempo. Denda berjalan <?= $rp($tarifDenda) ?> per hari per eksemplar.
              Kembalikan buku ke meja sirkulasi. Denda bisa dibayar online setelah pengembalian dicatat pustakawan.
            </p>
          <?php endif; ?>
          <?php if ($member['notifikasi'] > 0): ?>
            <p class="lp-alert lp-alert--ok" role="status">
              Ada <?= (int) $member['notifikasi'] ?> pembaruan pada pengajuan peminjaman Anda.
              <a href="#anggota-pinjaman">Lihat pengajuan pinjaman</a>.
            </p>
          <?php endif; ?>

          <ul class="lp-summary">
            <li>
              <span class="lp-tile__val num"><?= count($member['aktif']) ?> / <?= $kuota ?></span>
              <span class="lp-tile__label">Pinjaman aktif</span>
            </li>
            <li>
              <span class="lp-tile__val num"><?= count($member['menunggu_list']) ?></span>
              <span class="lp-tile__label">Menunggu persetujuan</span>
            </li>
            <li class="<?= $member['terlambat'] > 0 ? 'is-bad' : '' ?>">
              <span class="lp-tile__val num"><?= esc($tgl($member['terdekat'])) ?></span>
              <span class="lp-tile__label">Jatuh tempo terdekat</span>
              <?php if ($member['terlambat'] > 0): ?>
                <span class="lp-tile__note">Ada pinjaman yang sudah terlambat.</span>
              <?php endif; ?>
            </li>
            <li class="<?= ($member['total_denda'] > 0 || $member['estimasi_denda'] > 0) ? 'is-bad' : '' ?>">
              <span class="lp-tile__val num"><?= $rp($member['total_denda']) ?></span>
              <span class="lp-tile__label">Denda belum dibayar</span>
              <?php if ($member['estimasi_denda'] > 0): ?>
                <span class="lp-tile__note">Ditambah estimasi <?= $rp($member['estimasi_denda']) ?> dari pinjaman yang terlambat.</span>
              <?php endif; ?>
              <?php if ($member['total_denda'] > 0): ?>
                <a class="lp-btn lp-btn--sm" href="#anggota-denda"><?= $svg($ic['card'], 16) ?>Lihat dan bayar</a>
              <?php endif; ?>
            </li>
          </ul>

          <!-- Pinjaman aktif -->
          <div class="lp-block" id="anggota-pinjaman">
            <div class="lp-subhead">
              <h3 class="lp-sub lp-sub--tight">Pinjaman aktif</h3>
              <span class="lp-muted"><?= count($member['aktif']) ?> buku aktif</span>
            </div>
            <?php if (!empty($member['aktif'])): ?>
              <ul class="lp-loans">
                <?php foreach ($member['aktif'] as $loan): ?>
                  <li class="lp-loan <?= $loan['terlambat'] ? 'is-late' : '' ?>">
                    <div class="lp-loan__body">
                      <strong><?= esc($loan['judul_buku']) ?></strong>
                      <span class="num">Kode <?= esc($loan['kode_buku']) ?></span>
                      <small>
                        Jatuh tempo <span class="num"><?= esc($tgl($loan['jatuh_tempo'])) ?></span>
                        <?php if ($loan['terlambat']): ?>
                          , terlambat <?= (int) $loan['hari_terlambat'] ?> hari, estimasi denda <?= $rp($loan['estimasi_denda']) ?>
                        <?php endif; ?>
                      </small>
                    </div>
                    <div class="lp-loan__side">
                      <span class="lp-tag <?= $loan['terlambat'] ? 'lp-tag--bad' : 'lp-tag--ok' ?>">
                        <?= $loan['terlambat'] ? 'Terlambat' : 'Dipinjam' ?>
                      </span>
                      <?php if ($loan['bisa_perpanjang']): ?>
                        <form method="post" action="<?= site_url('loans/extend/' . (int) $loan['id']) ?>" data-jump="anggota" data-once>
                          <?= csrf_field() ?>
                          <input type="hidden" name="kembali" value="home">
                          <button class="lp-btn lp-btn--ghost lp-btn--sm" type="submit">Perpanjang</button>
                        </form>
                      <?php else: ?>
                        <span class="lp-muted"><?= esc($loan['catatan']) ?></span>
                      <?php endif; ?>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <div class="lp-empty">
                <p><strong>Belum ada pinjaman aktif.</strong></p>
                <p>Cari buku di katalog, lalu klik Pinjam untuk mengajukan peminjaman.</p>
                <a class="lp-btn lp-btn--sm" href="#koleksi">Cari buku</a>
              </div>
            <?php endif; ?>

            <div class="lp-subhead lp-subhead--section">
              <h3 class="lp-sub lp-sub--tight">Menunggu persetujuan</h3>
              <span class="lp-muted"><?= count($member['menunggu_list']) ?> pengajuan</span>
            </div>
            <?php if (!empty($member['menunggu_list'])): ?>
              <ul class="lp-loans">
                <?php foreach ($member['menunggu_list'] as $loan): ?>
                  <li class="lp-loan is-wait">
                    <div class="lp-loan__body">
                      <strong><?= esc($loan['judul_buku']) ?></strong>
                      <span class="num">Kode <?= esc($loan['kode_buku']) ?></span>
                      <small>Diajukan <span class="num"><?= esc($tgl($loan['tanggal_pinjam'])) ?></span>, menunggu persetujuan pustakawan.</small>
                    </div>
                    <div class="lp-loan__side"><span class="lp-tag lp-tag--wait">Menunggu</span></div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <div class="lp-empty lp-empty--compact">
                <p><strong>Tidak ada pengajuan yang menunggu.</strong></p>
              </div>
            <?php endif; ?>
          </div>

          <!-- Riwayat peminjaman -->
          <div class="lp-block" id="anggota-riwayat">
            <div class="lp-subhead">
              <h3 class="lp-sub lp-sub--tight">Riwayat peminjaman</h3>
              <span class="lp-muted">Aktivitas terbaru</span>
            </div>
            <?php if (!empty($member['riwayat'])): ?>
              <ul class="lp-history">
                <?php foreach ($member['riwayat'] as $loan): ?>
                  <?php
                    $statusRiwayat = (string) ($loan['status'] ?? '');
                    $riwayatClass = $statusRiwayat === 'ditolak' || $statusRiwayat === 'dibatalkan'
                      ? 'lp-tag--bad'
                      : 'lp-tag--ok';
                    $riwayatLabel = ucfirst(str_replace('_', ' ', $statusRiwayat));
                  ?>
                  <li>
                    <div>
                      <strong><?= esc($loan['judul_buku']) ?></strong>
                      <small><?= esc($loan['kode_buku']) ?> · Tgl pinjam <?= esc($tgl($loan['tanggal_pinjam'])) ?></small>
                    </div>
                    <span class="lp-tag <?= $riwayatClass ?>"><?= esc($riwayatLabel) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <div class="lp-empty lp-empty--compact">
                <p><strong>Belum ada riwayat peminjaman.</strong></p>
                <p>Aktivitas pengembalian dan penolakan akan muncul di sini.</p>
              </div>
            <?php endif; ?>
          </div>

          <!-- Denda & pembayaran (QRIS) -->
          <div class="lp-block" id="anggota-denda">
            <h3 class="lp-sub lp-sub--tight">Denda dan pembayaran</h3>
            <?php if (!empty($member['denda'])): ?>
              <ul class="lp-fines">
                <?php foreach ($member['denda'] as $f): ?>
                  <?php [$labelDenda, $kelasDenda] = $dendaStatus[$f['state']] ?? ['Belum dibayar', 'lp-tag--bad']; ?>
                  <li class="lp-fine is-<?= esc($f['state'], 'attr') ?>">
                    <div class="lp-fine__body">
                      <strong><?= esc($f['judul']) ?></strong>
                      <small>Terlambat <?= (int) $f['hari'] ?> hari, jatuh tempo <span class="num"><?= esc($tgl($f['tenggat'])) ?></span></small>
                      <?php if ($f['state'] === 'lunas'): ?>
                        <small>Dibayar<?= $f['metode'] !== '' ? ' via ' . esc($f['metode']) : '' ?><?= $f['dibayar'] ? ' pada ' . esc(date('d-m-Y H:i', strtotime($f['dibayar']))) : '' ?>.</small>
                      <?php elseif ($f['state'] === 'verifikasi'): ?>
                        <small>Bukti pembayaran QRIS sudah dikirim dan sedang menunggu verifikasi admin.</small>
                      <?php elseif ($f['state'] === 'ditolak'): ?>
                        <small style="color:var(--bad);">Bukti ditolak<?= $f['catatan'] !== '' ? ': ' . esc($f['catatan']) : '' ?>. Silakan unggah ulang bukti pembayaran QRIS.</small>
                      <?php elseif ($f['state'] === 'gagal'): ?>
                        <small>Transaksi sebelumnya kedaluwarsa atau gagal. Anda bisa membayar via QRIS.</small>
                      <?php elseif ($f['state'] === 'pending'): ?>
                        <small>Lanjutkan pembayaran melalui QRIS, lalu unggah bukti pembayaran.</small>
                      <?php endif; ?>
                    </div>

                    <p class="lp-fine__amt num"><?= $rp($f['jumlah']) ?></p>

                    <div class="lp-fine__side">
                      <span class="lp-tag <?= $kelasDenda ?>"><?= esc($labelDenda) ?></span>

                      <?php if (in_array($f['state'], ['belum', 'ditolak', 'gagal', 'pending'], true)): ?>
                        <form method="post" action="<?= site_url('fines/pay/' . (int) $f['id']) ?>" data-once>
                          <?= csrf_field() ?>
                          <button class="lp-btn lp-btn--sm" type="submit">
                            <?= $svg($ic['card'], 16) ?><?= $f['state'] === 'ditolak' ? 'Upload ulang bukti' : 'Bayar QRIS' ?>
                          </button>
                        </form>
                      <?php endif; ?>

                      <?php if ($f['state'] === 'verifikasi'): ?>
                        <?php if (!empty($f['bukti'])): ?>
                          <a class="lp-btn lp-btn--ghost lp-btn--sm"
                             href="<?= site_url('fines/proof/' . (int) $f['id']) ?>"
                             target="_blank"
                             rel="noopener">Lihat bukti</a>
                        <?php endif; ?>
                        <form method="post" action="<?= site_url('fines/sync/' . (int) $f['id']) ?>" data-once>
                          <?= csrf_field() ?>
                          <button class="lp-btn lp-btn--ghost lp-btn--sm" type="submit"><?= $svg($ic['refresh'], 16) ?>Periksa status</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
              <p class="lp-payinfo">
                Pembayaran denda menggunakan <strong>QRIS</strong> (NMID <?= esc(config('Payment')->qrisNumber) ?>). Scan QRIS dan bayar sesuai nominal, lalu unggah bukti pembayaran untuk diverifikasi admin.
              </p>
            <?php else: ?>
              <div class="lp-empty">
                <p><strong>Tidak ada denda tercatat.</strong></p>
                <p>Denda dibuat saat pustakawan mencatat pengembalian buku yang melewati jatuh tempo. Setelah itu, tombol bayar muncul di sini.</p>
              </div>
            <?php endif; ?>
          </div>


        <?php elseif ($isLoggedIn && $isAdmin): ?>
          <div class="lp-head">
            <h2 id="anggotaTitle">Area anggota</h2>
            <p>Anda masuk sebagai admin. Kelola buku, transaksi peminjaman, denda, dan pengguna dari Panel Admin.</p>
          </div>
          <a class="lp-btn" href="<?= site_url('admin/dashboard') ?>">Buka Panel Admin</a>

        <?php elseif ($isLoggedIn): ?>
          <div class="lp-head">
            <h2 id="anggotaTitle">Area anggota</h2>
            <p>Data anggota tidak ditemukan. Silakan login ulang atau hubungi pustakawan.</p>
          </div>
          <a class="lp-btn" href="#anggota">Buka Area Anggota</a>

        <?php else: ?>
          <div class="lp-head">
            <h2 id="anggotaTitle">Area anggota</h2>
            <p>Masuk dengan NIM untuk melihat pinjaman aktif, jatuh tempo, dan membayar denda online. Anggota baru bisa mendaftar dalam satu menit.</p>
          </div>
          <div class="lp-cta">
            <a class="lp-btn" href="<?= site_url('login') ?>">Login</a>
            <a class="lp-btn lp-btn--ghost" href="<?= site_url('register') ?>">Daftar sebagai anggota</a>
          </div>
        <?php endif; ?>

      </div>
    </section>

    <!-- ===== #kontak : INFORMASI & FOOTER ===== -->
    <section class="lp-contact" id="kontak" aria-labelledby="kontakTitle">
      <div class="lp-wrap lp-contact__grid">
        <div>
          <h2 id="kontakTitle">Jam operasional dan kontak</h2>

          <h3>Jam layanan</h3>
          <dl class="lp-hours">
            <div><dt>Senin sampai Jumat</dt><dd class="num">08.00 sampai 16.00 WIB</dd></div>
            <div><dt>Sabtu</dt><dd class="num">08.00 sampai 12.00 WIB</dd></div>
            <div><dt>Minggu dan hari libur</dt><dd>Tutup</dd></div>
          </dl>

          <h3>Hubungi kami</h3>
          <address class="lp-address">
            <p><?= esc($alamat) ?></p>
            <p><a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a></p>
            <p><a class="num" href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $telp), 'attr') ?>"><?= esc($telp) ?></a></p>
          </address>
        </div>

        <div class="lp-map">
          <iframe title="Peta lokasi Institut Widya Pratama Pekalongan"
                  src="<?= esc($gmapsEmbedUrl, 'attr') ?>"
                  loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          <a class="lp-map__link" href="<?= esc($gmapsUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Buka di Google Maps</a>
        </div>
      </div>

      <footer class="lp-foot">
        <div class="lp-wrap lp-foot__in">
          <nav aria-label="Tautan cepat">
            <a href="#beranda">Beranda</a>
            <a href="#tentang">Tentang</a>
            <a href="#layanan">Layanan</a>
            <a href="#koleksi">Koleksi (OPAC)</a>
            <a href="#anggota">Area Anggota</a>
            <?php if ($isLoggedIn && $isAdmin): ?>
              <a href="<?= site_url('admin/dashboard') ?>">Panel Admin</a>
            <?php elseif (!$isLoggedIn): ?>
              <a href="<?= site_url('login') ?>">Login</a>
              <a href="<?= site_url('register') ?>">Daftar</a>
            <?php endif; ?>
          </nav>
          <p>&copy; <?= date('Y') ?> Perpustakaan Lentera Dunia, Institut Widya Pratama Pekalongan. Semua hak dilindungi.</p>
        </div>
      </footer>
    </section>

  </main>

  <div class="lp-floating-actions" aria-label="Tindakan cepat">
    <div class="lp-a11y">
      <button type="button" class="lp-a11y__trigger" id="lpA11yTrigger" aria-expanded="false" aria-controls="lpA11yPanel" aria-label="Buka menu aksesibilitas">
        <?= $svg($ic['accessibility'], 26) ?>
      </button>
      <section class="lp-a11y__panel" id="lpA11yPanel" aria-label="Pengaturan aksesibilitas" hidden>
        <div class="lp-a11y__head">
          <strong>Accessibility Menu (CTRL + U)</strong>
          <button type="button" class="lp-a11y__close" id="lpA11yClose" aria-label="Tutup pengaturan aksesibilitas"><?= $svg($ic['x'], 18) ?></button>
        </div>
        <div class="lp-a11y__body">
          <button type="button" class="lp-a11y__guide" id="lpA11yGuide">
            <span class="lp-a11y__guide-icon">&#9654;</span>
            <strong>How UserWay Works</strong>
          </button>
          <div class="lp-a11y__guide-pop" id="lpA11yGuidePop" hidden>
            <strong>Cara memakai menu</strong>
            <p>Pilih pengaturan yang Anda butuhkan, lalu tekan lagi untuk menonaktifkannya. Pengaturan tersimpan otomatis dan dapat dikembalikan dengan tombol reset.</p>
          </div>

          <div class="lp-a11y__widget-row">
            <strong>Oversized Widget</strong>
            <button type="button" class="lp-a11y__switch" data-a11y="oversized" aria-label="Ubah ukuran widget" aria-pressed="false"><span></span></button>
          </div>

          <div class="lp-a11y__options">
            <button type="button" data-a11y="contrast" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#9680;</span><strong>Contrast +</strong></button>
            <button type="button" data-a11y="links" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#128279;</span><strong>Highlight Links</strong></button>
            <button type="button" data-a11y="large" aria-pressed="false"><span class="lp-a11y__icon lp-a11y__icon--text" aria-hidden="true">TT</span><strong>Bigger Text</strong></button>
            <button type="button" data-a11y="spacing" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#8596;</span><strong>Text Spacing</strong></button>
            <button type="button" data-a11y="motion" aria-pressed="false"><span class="lp-a11y__icon lp-a11y__icon--text" aria-hidden="true">&#10074;&#10074;</span><strong>Pause Animations</strong></button>
            <button type="button" data-a11y="images" aria-pressed="false"><span class="lp-a11y__icon lp-a11y__icon--text" aria-hidden="true">&#9635;&#215;</span><strong>Hide Images</strong></button>
            <button type="button" data-a11y="dyslexia" aria-pressed="false"><span class="lp-a11y__icon lp-a11y__icon--text" aria-hidden="true">Df</span><strong>Dyslexia Friendly</strong></button>
            <button type="button" data-a11y="cursor" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#8599;</span><strong>Cursor</strong></button>
            <button type="button" data-a11y="tooltips" aria-pressed="false"><span class="lp-a11y__icon lp-a11y__icon--text" aria-hidden="true">i</span><strong>Tooltips</strong></button>
            <button type="button" data-a11y="lineHeight" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#8597;&#9776;</span><strong>Line Height</strong></button>
            <button type="button" data-a11y="align" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#9776;</span><strong>Text Align</strong></button>
            <button type="button" data-a11y="saturation" aria-pressed="false"><span class="lp-a11y__icon" aria-hidden="true">&#9681;</span><strong>Saturation</strong></button>
          </div>

          <button type="button" class="lp-a11y__reset" id="lpA11yReset"><span aria-hidden="true">&#8635;</span>Reset All Accessibility Settings</button>

          <button type="button" class="lp-a11y__position-toggle" id="lpA11yPositionToggle" aria-expanded="false">
            <span class="lp-a11y__gear" aria-hidden="true">&#9881;</span>
            Move/Hide Accessibility Widget
            <span class="lp-a11y__chevron" aria-hidden="true">&#9660;</span>
          </button>

          <div class="lp-a11y__position" id="lpA11yPosition" hidden>
            <label><span>Left</span><input type="radio" name="a11y-position" value="left"></label>
            <label><span>Right</span><input type="radio" name="a11y-position" value="right" checked></label>
            <label><span>Hide</span><input type="radio" name="a11y-position" value="hide"></label>
          </div>

          <section class="lp-a11y__hide-dialog" id="lpA11yHideDialog" aria-label="Opsi sembunyikan widget" hidden>
            <div class="lp-a11y__hide-head">
              <strong>Hide</strong>
              <button type="button" id="lpA11yHideX" aria-label="Tutup opsi sembunyikan">&#10005;</button>
            </div>
            <div class="lp-a11y__hide-body">
              <h3>Hide for</h3>
              <label><span>The current session</span><input type="radio" name="a11y-hide-duration" value="session" checked></label>
              <label><span>One day</span><input type="radio" name="a11y-hide-duration" value="day"></label>
              <label><span>One week</span><input type="radio" name="a11y-hide-duration" value="week"></label>
              <label><span>One month</span><input type="radio" name="a11y-hide-duration" value="month"></label>
              <label><span>Indefinitely</span><input type="radio" name="a11y-hide-duration" value="forever"></label>
              <div class="lp-a11y__hide-actions">
                <button type="button" class="lp-a11y__hide-cancel" id="lpA11yHideCancel">Cancel</button>
                <button type="button" class="lp-a11y__hide-confirm" id="lpA11yHideConfirm">Hide Widget</button>
              </div>
            </div>
          </section>
        </div>
      </section>
    </div>

    <button type="button" class="lp-scroll-top" id="lpScrollTop" aria-label="Kembali ke atas" title="Kembali ke atas" hidden>
      <?= $svg('<polyline points="18 15 12 9 6 15"/>', 26) ?>
    </button>
  </div>

  <script src="<?= base_url('assets/js/landing.js') ?>"></script>
</body>
</html>