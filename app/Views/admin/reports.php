<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
  $tgl = static fn (?string $d): string => $d ? date('d-m-Y', strtotime($d)) : '-';
  $rp = static fn ($n): string => 'Rp ' . number_format((int) $n, 0, ',', '.');
  $statusLoan = [
      'menunggu' => 'Menunggu persetujuan',
      'dipinjam' => 'Dipinjam',
      'dikembalikan' => 'Dikembalikan',
      'ditolak' => 'Ditolak',
      'dibatalkan' => 'Dibatalkan',
  ];
?>

<div class="card report-filter no-print">
  <h2>Filter Periode Laporan</h2>
  <form id="reportFilterForm" method="get" action="<?= site_url('admin/reports') ?>" class="report-filter__form" style="display:flex !important; flex-wrap:nowrap !important; flex-direction:row !important; align-items:flex-end !important; width:100%; overflow-x:auto;">
    <div class="report-filter__dates" style="display:flex !important; flex-wrap:nowrap !important; flex:0 0 360px !important; gap:12px; align-items:flex-end;">
      <div class="f" style="flex:1 1 174px; min-width:160px; margin-bottom:0 !important;">
        <label for="from">Tanggal mulai</label>
        <input id="from" name="from" type="date" value="<?= esc($from) ?>" required>
      </div>
      <div class="f" style="flex:1 1 174px; min-width:160px; margin-bottom:0 !important;">
        <label for="to">Tanggal akhir</label>
        <input id="to" name="to" type="date" value="<?= esc($to) ?>" required>
      </div>
    </div>
    <div class="report-filter__actions" style="display:flex !important; flex-wrap:nowrap !important; flex:0 0 auto !important; gap:12px; align-items:center;">
      <button class="btn ghost" type="button" onclick="window.print()">Cetak</button>
      <a class="btn ghost" href="<?= site_url('admin/reports/export/loans') ?>?from=<?= esc($from) ?>&amp;to=<?= esc($to) ?>">Ekspor Peminjaman CSV</a>
      <a class="btn ghost" href="<?= site_url('admin/reports/export/fines') ?>?from=<?= esc($from) ?>&amp;to=<?= esc($to) ?>">Ekspor Denda CSV</a>
    </div>
  </form>
</div>

<div class="grid4 print-summary">
  <div class="card stat">
    <span>Total peminjaman</span>
    <b class="num"><?= count($loans) ?></b>
  </div>
  <div class="card stat">
    <span>Masih dipinjam</span>
    <b class="num"><?= count(array_filter($loans, static fn ($row) => $row['status'] === 'dipinjam')) ?></b>
  </div>
  <div class="card stat">
    <span>Total denda tercatat</span>
    <b class="num"><?= $rp(array_sum(array_column($fines, 'jumlah_denda'))) ?></b>
  </div>
  <div class="card stat">
    <span>Denda lunas</span>
    <b class="num"><?= $rp(array_sum(array_map(static fn ($row) => $row['payment_state'] === 'lunas' ? (int) $row['jumlah_denda'] : 0, $fines))) ?></b>
  </div>
</div>

<section class="report-print">
  <div class="row-head">
    <h2>Laporan Peminjaman</h2>
    <span class="small muted">Periode <?= esc($tgl($from)) ?> sampai <?= esc($tgl($to)) ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Peminjam</th>
          <th>Buku</th>
          <th>Tanggal Pinjam</th>
          <th>Jatuh Tempo</th>
          <th>Tanggal Kembali</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($loans)): ?>
          <?php foreach ($loans as $i => $row): ?>
            <tr>
              <td class="num"><?= $i + 1 ?></td>
              <td>
                <strong><?= esc($row['nama_peminjam']) ?></strong>
                <div class="small muted num"><?= esc($row['nim']) ?></div>
              </td>
              <td>
                <?= esc($row['judul_buku']) ?>
                <div class="small muted num"><?= esc($row['kode_buku']) ?></div>
              </td>
              <td class="num"><?= esc($tgl($row['tanggal_pinjam'])) ?></td>
              <td class="num"><?= esc($tgl($row['jatuh_tempo'])) ?></td>
              <td class="num"><?= esc($tgl($row['tanggal_kembali'] ?? null)) ?></td>
              <td><?= esc($statusLoan[$row['status']] ?? $row['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" class="empty-row">Tidak ada peminjaman pada periode ini.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="report-print">
  <div class="row-head">
    <h2>Laporan Denda</h2>
    <span class="small muted">Periode <?= esc($tgl($from)) ?> sampai <?= esc($tgl($to)) ?></span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Peminjam</th>
          <th>Buku</th>
          <th>Hari Terlambat</th>
          <th>Jumlah Denda</th>
          <th>Status</th>
          <th>Tanggal Dicatat</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($fines)): ?>
          <?php foreach ($fines as $i => $row): ?>
            <tr>
              <td class="num"><?= $i + 1 ?></td>
              <td>
                <strong><?= esc($row['nama_peminjam']) ?></strong>
                <div class="small muted num"><?= esc($row['nim']) ?></div>
              </td>
              <td>
                <?= esc($row['judul_buku']) ?>
                <div class="small muted num"><?= esc($row['kode_buku']) ?></div>
              </td>
              <td class="num"><?= (int) $row['hari_terlambat'] ?> hari</td>
              <td class="num"><strong><?= $rp($row['jumlah_denda']) ?></strong></td>
              <td><?= $row['payment_state'] === 'lunas' ? 'Lunas' : 'Belum lunas' ?></td>
              <td class="num"><?= esc($tgl(substr((string) ($row['dibuat_pada'] ?? ''), 0, 10))) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" class="empty-row">Tidak ada denda pada periode ini.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<style>
.report-filter{padding:20px 20px 24px}
.report-filter h2{margin:0 0 16px}
.report-filter__form{
  display:flex;
  flex-wrap:nowrap;
  gap:16px;
  align-items:end;
  overflow-x:auto;
  padding-bottom:2px;
}
.report-filter__dates{
  display:flex;
  flex:0 0 360px;
  gap:12px;
  align-items:end;
}
.report-filter__dates .f{flex:1 1 174px;min-width:0;margin-bottom:0}
.report-filter__actions{
  display:flex;
  flex:0 0 auto;
  gap:12px;
  align-items:center;
}
.report-filter__actions .btn{
  display:inline-flex;
  align-items:center;
  min-height:44px;
  height:auto;
  white-space:nowrap;
  justify-content:center;
  text-align:center;
}

@media (max-width:1180px){
  .report-filter__dates{flex-basis:360px}
}
@media (max-width:768px){
  .report-filter{padding:16px}
  .report-filter__dates{flex-basis:360px}
}

@media print {
  .sidebar, .topbar-int, .no-print { display: none !important; }
  .main-area, .content-int { margin: 0 !important; padding: 0 !important; }
  .app-shell { display: block !important; }
  .card, .grid4 { box-shadow: none !important; }
  .table-wrap { overflow: visible !important; }
  table { width: 100%; font-size: 11px; }
  .report-print { break-before: page; }
  .print-summary { break-after: avoid; }
}
</style>
<script>
(function () {
  var form = document.getElementById('reportFilterForm');
  if (!form) return;

  form.querySelectorAll('input[type="date"]').forEach(function (input) {
    input.addEventListener('change', function () {
      if (form.checkValidity()) {
        form.submit();
      }
    });
  });
})();
</script>
<?= $this->endSection() ?>
