<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<main>
  <section class="view on" id="v-opac">
    <div class="hero short">
      <h1>e-Resources: OPAC</h1>
      <p>Cari koleksi perpustakaan dan cek ketersediaannya secara langsung.</p>
    </div>

    <div class="body">
      <?php
        $books        = $books ?? $buku ?? [];
        $categories   = $categories ?? $kategori ?? [];
        $q            = $q ?? $keyword ?? ($_GET['q'] ?? '');
        $selectedCat  = $selectedCat ?? $kategoriId ?? ($_GET['kategori_id'] ?? '');
        $selectedStat = $selectedStat ?? ($_GET['status'] ?? '');
        $isSampleCatalog = (bool) ($isSampleCatalog ?? ($books === []));

        if ($isSampleCatalog) {
          $books = [
            ['id' => 0, 'kategori_id' => 1, 'kode' => 'MAT-001', 'judul' => 'Struktur Data & Algoritma', 'pengarang' => 'Rinaldi Munir', 'nama_kategori' => 'Algoritma & Struktur Data', 'tahun' => '2023', 'stok' => 3],
            ['id' => 0, 'kategori_id' => 2, 'kode' => 'MAT-002', 'judul' => 'Basis Data Lanjut & Optimasi Query', 'pengarang' => 'Budi Raharjo', 'nama_kategori' => 'Basis Data', 'tahun' => '2024', 'stok' => 3],
            ['id' => 0, 'kategori_id' => 3, 'kode' => 'MAT-003', 'judul' => 'Rekayasa Perangkat Lunak Terstruktur', 'pengarang' => 'Rosa A. S.', 'nama_kategori' => 'Rekayasa Perangkat Lunak', 'tahun' => '2022', 'stok' => 3],
            ['id' => 0, 'kategori_id' => 4, 'kode' => 'MAT-004', 'judul' => 'Jaringan Komputer & Keamanan Siber', 'pengarang' => 'Onno W. Purbo', 'nama_kategori' => 'Jaringan Komputer', 'tahun' => '2023', 'stok' => 3],
            ['id' => 0, 'kategori_id' => 5, 'kode' => 'MAT-005', 'judul' => 'Kecerdasan Buatan & Pembelajaran Mesin', 'pengarang' => 'Kusrini', 'nama_kategori' => 'Kecerdasan Buatan', 'tahun' => '2024', 'stok' => 3],
          ];
          $categories = [
            ['id' => '1', 'nama' => 'Algoritma & Struktur Data'],
            ['id' => '2', 'nama' => 'Basis Data'],
            ['id' => '3', 'nama' => 'Rekayasa Perangkat Lunak'],
            ['id' => '4', 'nama' => 'Jaringan Komputer'],
            ['id' => '5', 'nama' => 'Kecerdasan Buatan'],
          ];
        }

        if ($isSampleCatalog && ($q !== '' || $selectedCat !== '' || $selectedStat !== '')) {
          $books = array_values(array_filter($books, static function (array $book) use ($q, $selectedCat, $selectedStat): bool {
            $matchesQuery = $q === '' || stripos($book['judul'] . ' ' . $book['pengarang'], $q) !== false;
            $matchesCategory = $selectedCat === '' || (string) $selectedCat === (string) $book['kategori_id'];
            $matchesStatus = $selectedStat === '' || $selectedStat === 'tersedia';
            return $matchesQuery && $matchesCategory && $matchesStatus;
          }));
        }
      ?>

      <?php if ($isSampleCatalog): ?>
        <div class="alert wait" role="status">
          Ini katalog contoh untuk pratinjau. Jalankan <code>php spark db:seed OpacSampleSeeder</code> agar buku tersimpan dan bisa diajukan ke Admin.
        </div>
      <?php endif; ?>

      <!-- Form Filter -->
      <form class="card filters" id="opacForm" method="get" action="<?= site_url('books') ?>">
        <div class="f grow">
          <label for="q">Judul / pengarang</label>
          <input id="q" name="q" value="<?= esc($q) ?>" placeholder="Cari judul atau pengarang">
        </div>

        <div class="f">
          <label for="cat">Kategori</label>
          <select id="cat" name="kategori_id">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $c): ?>
              <?php
                $catId   = is_array($c) ? ($c['id'] ?? $c['nama'] ?? '') : $c;
                $catName = is_array($c) ? ($c['nama'] ?? $c['nama_kategori'] ?? $catId) : $c;
              ?>
              <option value="<?= esc($catId) ?>" <?= (string)$selectedCat === (string)$catId ? 'selected' : '' ?>>
                <?= esc($catName) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="f">
          <label for="stat">Status</label>
          <select id="stat" name="status">
            <option value="">Semua status</option>
            <option value="tersedia" <?= $selectedStat === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
            <option value="dipinjam" <?= $selectedStat === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
          </select>
        </div>

        <button class="btn" type="submit">Cari</button>
        <a class="btn ghost" href="<?= site_url('books') ?>" id="reset">Reset</a>
      </form>

      <!-- Tabel Hasil Pencarian -->
      <div>
        <div class="row">
          <h2>Hasil pencarian</h2>
          <span class="count num" id="count"><?= count($books) ?> koleksi ditemukan</span>
        </div>

        <div class="tablebox">
          <div class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Judul</th>
                  <th>Kategori</th>
                  <th>Tahun</th>
                  <th>Status</th>
                  <th style="text-align:right">Aksi</th>
                </tr>
              </thead>
              <tbody id="rows">
                <?php foreach ($books as $b): ?>
                  <?php
                    $id        = $b['id'] ?? 0;
                    $judul     = $b['judul'] ?? $b['t'] ?? '-';
                    $pengarang = $b['pengarang'] ?? $b['a'] ?? '-';
                    $kategori  = $b['nama_kategori'] ?? $b['kategori'] ?? $b['c'] ?? '-';
                    $tahun     = $b['tahun_terbit'] ?? $b['tahun'] ?? $b['y'] ?? '-';
                    $stok      = $b['stok'] ?? null;
                    $rawStat   = strtolower((string)($b['status'] ?? $b['s'] ?? ($stok !== null && (int)$stok > 0 ? 'tersedia' : 'dipinjam')));
                    $tersedia  = ($rawStat === 'tersedia' || ($stok !== null && (int)$stok > 0));
                  ?>
                  <tr data-title="<?= esc(strtolower($judul . ' ' . $pengarang)) ?>"
                      data-cat="<?= esc($kategori) ?>"
                      data-stat="<?= $tersedia ? 'tersedia' : 'dipinjam' ?>">
                    <td>
                      <div class="t"><?= esc($judul) ?></div>
                      <div class="s"><?= esc($pengarang) ?></div>
                    </td>
                    <td><?= esc($kategori) ?></td>
                    <td class="num"><?= esc($tahun) ?></td>
                    <td>
                      <?php if ($tersedia): ?>
                        <span class="tag ok status-badge">Tersedia</span>
                      <?php else: ?>
                        <span class="tag bad status-badge">Dipinjam</span>
                      <?php endif; ?>
                    </td>
                    <td style="text-align:right">
                      <?php if ($tersedia && !$isSampleCatalog): ?>
                        <form method="post" action="<?= site_url('loans/store') ?>" class="pinjam-form" style="display:inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="buku_id" value="<?= esc($id) ?>">
                          <button class="btn xs" type="submit">Pinjam</button>
                        </form>
                      <?php else: ?>
                        <button class="btn xs" disabled><?= $isSampleCatalog ? 'Contoh' : 'Pinjam' ?></button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php if (!empty($pager) && !$isSampleCatalog): ?>
              <div style="padding: 0 16px 16px;"><?= $pager->links() ?></div>
            <?php endif; ?>
          </div>

          <div class="empty" id="empty" style="<?= count($books) === 0 ? 'display:block' : 'display:none' ?>">
            Tidak ada koleksi yang cocok dengan pencarian Anda.
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<?= $this->endSection() ?>

