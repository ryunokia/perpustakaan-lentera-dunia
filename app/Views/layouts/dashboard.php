<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="grid4">
  <div class="card stat">
    <span>Total Judul Buku</span>
    <b class="num"><?= number_format($total_buku ?? 0, 0, ',', '.') ?></b>
  </div>
  <div class="card stat">
    <span>Buku Dipinjam</span>
    <b class="num"><?= number_format($buku_dipinjam ?? 0, 0, ',', '.') ?></b>
  </div>
  <div class="card stat">
    <span>Anggota Terdaftar</span>
    <b class="num"><?= number_format($total_anggota ?? 0, 0, ',', '.') ?></b>
  </div>
  <div class="card stat">
    <span>Pinjaman Terlambat</span>
    <b class="num" style="color: var(--bad);"><?= number_format($pinjaman_terlambat ?? 0, 0, ',', '.') ?></b>
  </div>
</div>

<div>
  <div class="row-head">
    <h2>Peringatan Peminjaman Terlambat</h2>
    <span class="small muted">Tarif denda: Rp<?= number_format((int) ($tarif_denda_per_hari ?? 1000), 0, ',', '.') ?> / hari / eksemplar</span>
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
        <?php if (!empty($daftar_terlambat)): ?>
          <?php foreach ($daftar_terlambat as $row): ?>
            <tr>
              <td class="num"><?= esc($row['nim']) ?></td>
              <td><?= esc($row['nama']) ?></td>
              <td><?= esc($row['judul']) ?></td>
              <td class="num"><?= esc($row['jatuh_tempo']) ?></td>
              <td><span class="badge bad num"><?= esc($row['hari_terlambat']) ?> hari</span></td>
              <td class="num"><strong>Rp <?= number_format($row['jumlah_denda'] ?? 0, 0, ',', '.') ?></strong></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" style="text-align: center; color: var(--muted); padding: 24px;">
              Tidak ada peminjaman yang melewati jatuh tempo saat ini.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?= $this->endSection() ?>