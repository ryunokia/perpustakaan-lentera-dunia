<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<section class="lp-detail" style="max-width:1000px;margin:48px auto;padding:0 20px;">
  <a class="btn ghost sm" href="<?= rtrim(base_url(), '/') . '/#koleksi' ?>">&larr; Kembali ke katalog</a>
  <div class="card" style="display:grid;grid-template-columns:220px 1fr;gap:28px;padding:28px;margin-top:18px;">
    <div>
      <?php if (!empty($book['sampul'])): ?>
        <img src="<?= base_url($book['sampul']) ?>" alt="Sampul <?= esc($book['judul']) ?>" style="width:220px;aspect-ratio:3/4;object-fit:cover;border-radius:10px;border:1px solid #d7e0d8;">
      <?php else: ?>
        <div style="width:220px;aspect-ratio:3/4;border-radius:10px;background:#eaf1ec;display:flex;align-items:center;justify-content:center;text-align:center;padding:20px;color:#64748b;font-weight:700;">
          Sampul belum tersedia
        </div>
      <?php endif; ?>
    </div>
    <div>
      <h1 style="margin-top:0;"><?= esc($book['judul']) ?></h1>
      <p class="muted"><strong>Pengarang:</strong> <?= esc($book['pengarang']) ?></p>
      <dl style="display:grid;grid-template-columns:140px 1fr;gap:8px 12px;">
        <dt><strong>ISBN</strong></dt><dd><?= esc($book['isbn'] ?? '-') ?></dd>
        <dt><strong>Kode Buku</strong></dt><dd><?= esc($book['kode']) ?></dd>
        <dt><strong>Penerbit</strong></dt><dd><?= esc($book['penerbit'] ?? '-') ?></dd>
        <dt><strong>Tahun Terbit</strong></dt><dd><?= esc($book['tahun'] ?? '-') ?></dd>
        <dt><strong>Kategori</strong></dt><dd><?= esc($book['nama_kategori'] ?? '-') ?></dd>
        <dt><strong>Lokasi Rak</strong></dt><dd><?= esc($book['lokasi_rak'] ?? '-') ?></dd>
        <dt><strong>Ketersediaan</strong></dt>
        <dd><?= (int) $book['stok'] > 0 ? 'Tersedia (' . (int) $book['stok'] . ')' : 'Stok habis' ?></dd>
      </dl>
      <h2>Deskripsi</h2>
      <p><?= nl2br(esc($book['deskripsi'] ?? 'Deskripsi belum tersedia.')) ?></p>
    </div>
  </div>
</section>

<style>
@media (max-width: 700px) {
  .lp-detail .card { grid-template-columns: 1fr !important; }
  .lp-detail .card > div:first-child { text-align: center; }
  .lp-detail .card img,
  .lp-detail .card > div:first-child > div { margin: 0 auto; }
  .lp-detail dl { grid-template-columns: 1fr; }
  .lp-detail dd { margin: 0 0 8px; }
}
</style>
<?= $this->endSection() ?>
