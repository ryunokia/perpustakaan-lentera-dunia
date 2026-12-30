<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>

<?php
  $stats          = $stats ?? [];
  $categories     = $categories ?? [];
  $latestDisplay  = $latest ?? [];

  $totalBuku      = (int) ($stats['buku'] ?? 0);
  $totalReferensi = (int) ($stats['referensi'] ?? 0);
  $totalTa        = (int) ($stats['tugas_akhir'] ?? 0);
  $totalAnggota   = (int) ($stats['anggota'] ?? 0);
?>

<main>
  <section class="view on" id="v-beranda">
    <!-- Hero Section -->
    <div class="hero">
      <span class="tag soft" style="width:fit-content">Sistem Informasi Sirkulasi &amp; Katalog</span>
      <h1>Temukan koleksi akademik, cek stok, dan ajukan peminjaman.</h1>
      <p>Telusuri ketersediaan buku secara langsung melalui katalog OPAC, pantau batas waktu peminjaman, dan kelola perpanjangan koleksi secara mandiri.</p>

      <!-- Form Pencarian ke OPAC -->
      <form class="search" id="berandaSearchForm" method="get" action="<?= site_url('books') ?>">
        <input type="text" id="berandaQ" name="q" placeholder="Cari judul buku, pengarang, atau kode koleksi (mis. BK001)..." aria-label="Kata kunci pencarian">
        <select id="berandaCat" name="kategori_id" aria-label="Pilih kategori">
          <option value="">Semua kategori</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= esc($c['id']) ?>"><?= esc($c['nama']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Cari Koleksi</button>
      </form>
    </div>

    <div class="body">
      <!-- 4 Kartu Statistik Koleksi & Anggota -->
      <div class="grid4">
        <div class="card stat">
          <b class="num"><?= number_format((int)$totalBuku, 0, ',', '.') ?></b>
          <span>Judul Buku</span>
        </div>
        <div class="card stat">
          <b class="num"><?= number_format((int)$totalReferensi, 0, ',', '.') ?></b>
          <span>Koleksi Referensi</span>
        </div>
        <div class="card stat">
          <b class="num"><?= number_format((int)$totalTa, 0, ',', '.') ?></b>
          <span>Tugas Akhir</span>
        </div>
        <div class="card stat">
          <b class="num"><?= number_format((int)$totalAnggota, 0, ',', '.') ?></b>
          <span>Anggota Terdaftar</span>
        </div>
      </div>

      <!-- Layanan Utama Perpustakaan -->
      <div>
        <div class="row">
          <h2>Layanan Perpustakaan</h2>
          <a class="more" href="<?= site_url('layanan') ?>">Lihat ketentuan sirkulasi &rarr;</a>
        </div>

        <div class="grid3">
          <a class="card svc" href="<?= site_url('books') ?>">
            <div class="ico" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
            </div>
            <div>
              <h3>Katalog Online (OPAC)</h3>
              <p>Telusuri koleksi berdasarkan judul, pengarang, kode buku, atau kategori beserta jumlah stok tersedia.</p>
            </div>
          </a>

          <a class="card svc" href="<?= site_url('books') ?>">
            <div class="ico" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
              </svg>
            </div>
            <div>
              <h3>Sirkulasi Peminjaman</h3>
              <p>Ajukan peminjaman buku yang tersedia sesuai kuota jenis keanggotaan dengan pembaruan stok otomatis.</p>
            </div>
          </a>

          <a class="card svc" href="<?= rtrim(base_url(), '/') . '/#anggota' ?>">
            <div class="ico" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div>
              <h3>Area Anggota</h3>
              <p>Pantau pinjaman aktif, tanggal jatuh tempo, ajukan perpanjangan 1 kali, dan cek riwayat denda.</p>
            </div>
          </a>
        </div>
      </div>

      <!-- Koleksi Terbaru -->
      <div>
        <div class="row">
          <h2>Koleksi Terbaru</h2>
          <a class="more" href="<?= site_url('books') ?>">Semua koleksi &rarr;</a>
        </div>

        <div class="grid3">
          <?php if (empty($latestDisplay)): ?>
            <p class="small muted">Belum ada koleksi. Admin dapat menambahkan buku lewat Panel Admin.</p>
          <?php endif; ?>
          <?php foreach ($latestDisplay as $b): ?>
            <?php
              $kode      = $b['kode'] ?? '-';
              $judul     = $b['judul'] ?? '-';
              $pengarang = $b['pengarang'] ?? '-';
              $tahun     = $b['tahun'] ?? '-';
              $kategori  = $b['nama_kategori'] ?? $b['kategori'] ?? 'Umum';
              $stok      = (int)($b['stok'] ?? 0);
            ?>
            <article class="card book">
              <div class="cover" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                  <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                </svg>
              </div>
              <div class="row" style="margin-bottom:0">
                <span class="tag soft"><?= esc($kategori) ?></span>
                <span class="small muted num"><?= esc($kode) ?> &middot; <?= esc($tahun) ?></span>
              </div>
              <h3><?= esc($judul) ?></h3>
              <p class="meta"><?= esc($pengarang) ?></p>
              <div class="foot">
                <?php if ($stok > 0): ?>
                  <span class="tag ok">Tersedia (<?= $stok ?>)</span>
                <?php else: ?>
                  <span class="tag bad">Stok Habis</span>
                <?php endif; ?>
                <a class="btn xs ghost" href="<?= site_url('books?q=' . urlencode($kode)) ?>">Detail</a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<script>
(function () {
  var qInput = document.getElementById('berandaQ');
  var catSelect = document.getElementById('berandaCat');
  if (!catSelect) return;

  catSelect.addEventListener('change', function () {
    var params = new URLSearchParams();
    var qVal = qInput ? qInput.value.trim() : '';
    var catVal = this.value;

    if (qVal) params.set('q', qVal);
    if (catVal) params.set('kategori_id', catVal);

    var targetUrl = "<?= site_url('books') ?>";
    var queryStr = params.toString();
    window.location.href = queryStr ? (targetUrl + '?' + queryStr) : targetUrl;
  });
})();
</script>
<?= $this->endSection() ?>