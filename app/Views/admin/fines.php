<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
  $rp      = static fn ($n): string => 'Rp ' . number_format((int) $n, 0, ',', '.');
  $tgl     = static fn (?string $d): string => $d ? date('d-m-Y', strtotime($d)) : '-';
  $payment = $payment ?? config('Payment');

  $badgeClass = static function (string $state): string {
      return [
          'lunas'      => 'ok',
          'verifikasi' => 'wait',
          'pending'    => 'wait',
          'ditolak'    => 'bad',
          'gagal'      => 'bad',
          'belum'      => 'bad',
      ][$state] ?? 'bad';
  };
?>

<?php if ($message = session()->getFlashdata('success')): ?>
  <div class="alert ok" role="status"><?= esc($message) ?></div>
<?php endif; ?>
<?php if ($message = session()->getFlashdata('error')): ?>
  <div class="alert bad" role="alert"><?= esc($message) ?></div>
<?php endif; ?>

<?php if (($ringkasan['verifikasi'] ?? 0) > 0): ?>
  <div class="alert wait" role="status">
    Ada <strong><?= (int) $ringkasan['verifikasi'] ?></strong> bukti pembayaran QRIS yang menunggu verifikasi Anda di tabel <strong>Denda tercatat dan status pembayaran</strong>.
  </div>
<?php endif; ?>

<!-- Ringkasan -->
<div class="grid4">
  <div class="card stat <?= $ringkasan['anggota'] > 0 ? 'bad' : '' ?>">
    <span>Anggota kena denda</span>
    <b class="num"><?= (int) $ringkasan['anggota'] ?></b>
  </div>
  <div class="card stat <?= $ringkasan['terlambat'] > 0 ? 'bad' : '' ?>">
    <span>Pinjaman terlambat</span>
    <b class="num"><?= (int) $ringkasan['terlambat'] ?></b>
  </div>
  <div class="card stat wait">
    <span>Menunggu verifikasi bukti</span>
    <b class="num"><?= (int) ($ringkasan['verifikasi'] ?? 0) ?></b>
  </div>
  <div class="card stat">
    <span>Denda belum dibayar</span>
    <b class="num"><?= $rp($ringkasan['belum_bayar']) ?></b>
  </div>
</div>

<!-- 1. Daftar anggota yang kena denda -->
<div>
  <div class="row-head">
    <h2>Anggota yang terkena denda</h2>
    <span class="small muted">Tarif: <?= $rp($tarif) ?> / hari / eksemplar. Urut dari total terbesar.</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Anggota</th>
          <th>Pinjaman terlambat</th>
          <th>Estimasi berjalan</th>
          <th>Denda belum dibayar</th>
          <th>Total tertanggung</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($members)): ?>
          <?php foreach ($members as $i => $m): ?>
            <tr>
              <td class="num"><?= $i + 1 ?></td>
              <td>
                <div style="font-weight:700;"><?= esc($m['nama']) ?></div>
                <div class="small muted num"><?= esc($m['nim']) ?></div>
              </td>
              <td class="num">
                <?php if ($m['pinjaman_terlambat'] > 0): ?>
                  <?= (int) $m['pinjaman_terlambat'] ?> buku
                  <div class="small muted">terlama <?= (int) $m['hari_terlama'] ?> hari</div>
                <?php else: ?>
                  <span class="muted">-</span>
                <?php endif; ?>
              </td>
              <td class="num"><?= $m['estimasi_denda'] > 0 ? $rp($m['estimasi_denda']) : '-' ?></td>
              <td class="num">
                <?php if ($m['denda_belum_bayar'] > 0): ?>
                  <?= $rp($m['denda_belum_bayar']) ?>
                  <div class="small muted"><?= (int) $m['denda_tercatat'] ?> denda tercatat</div>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td class="num"><strong><?= $rp($m['total']) ?></strong></td>
              <td>
                <?php if ($m['pinjaman_terlambat'] > 0): ?>
                  <span class="badge bad">Masih terlambat</span>
                <?php else: ?>
                  <span class="badge wait">Menunggu pembayaran</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" class="empty-row">Tidak ada anggota yang sedang terkena denda.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 2. Pinjaman terlambat yang belum dikembalikan -->
<div>
  <div class="row-head">
    <h2>Pinjaman terlambat (belum dikembalikan)</h2>
    <span class="small muted">Denda dibuat otomatis saat pengembalian dicatat.</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Anggota</th>
          <th>Judul buku</th>
          <th>Jatuh tempo</th>
          <th>Terlambat</th>
          <th>Estimasi denda</th>
          <th style="text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($overdue)): ?>
          <?php foreach ($overdue as $loan): ?>
            <tr>
              <td>
                <div style="font-weight:700;"><?= esc($loan['nama_peminjam']) ?></div>
                <div class="small muted num"><?= esc($loan['nim']) ?></div>
              </td>
              <td>
                <?= esc($loan['judul_buku']) ?>
                <div class="small muted num"><?= esc($loan['kode_buku']) ?></div>
              </td>
              <td class="num"><?= esc($tgl($loan['jatuh_tempo'])) ?></td>
              <td><span class="badge bad num"><?= (int) $loan['hari_terlambat'] ?> hari</span></td>
              <td class="num"><strong><?= $rp($loan['estimasi_denda']) ?></strong></td>
              <td style="text-align:right;">
                <form method="post" action="<?= site_url('admin/transactions/return/' . (int) $loan['id']) ?>" style="display:inline;"
                      onsubmit="return confirm('Catat pengembalian buku ini? Denda akan dibuat otomatis.')">
                  <?= csrf_field() ?>
                  <button class="btn xs ghost" type="submit">Catat pengembalian</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="empty-row">Tidak ada pinjaman yang melewati jatuh tempo.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 3. Denda tercatat & verifikasi pembayaran QRIS -->
<div>
  <div class="row-head">
    <h2>Denda tercatat dan status pembayaran</h2>
    <span class="small muted">Metode aktif: QRIS (NMID <?= esc($payment->qrisNumber) ?>). Verifikasi bukti pembayaran untuk menandai lunas.</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Anggota</th>
          <th>Judul buku</th>
          <th>Jumlah denda</th>
          <th>Status</th>
          <th>Pembayaran &amp; Bukti</th>
          <th style="text-align:right;">Verifikasi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($fines)): ?>
          <?php $no = 1; foreach ($fines as $row): ?>
            <?php
              $state = $row['payment_state'] ?? \App\Models\FineModel::paymentState($row);
              $label = $row['status_denda'] ?? \App\Models\FineModel::paymentStateLabel($state);
              $lunas = $state === 'lunas';
            ?>
            <tr>
              <td class="num"><?= $no++ ?></td>
              <td>
                <div style="font-weight:700;"><?= esc($row['nama_peminjam']) ?></div>
                <div class="small muted num"><?= esc($row['nim']) ?></div>
              </td>
              <td>
                <?= esc($row['judul_buku']) ?>
                <div class="small muted num">Jatuh tempo <?= esc($tgl($row['tenggat'])) ?> &middot; <?= (int) $row['hari_terlambat'] ?> hari</div>
              </td>
              <td class="num"><strong><?= $rp($row['jumlah_denda']) ?></strong></td>
              <td>
                <span class="badge <?= $badgeClass($state) ?>"><?= esc($label) ?></span>
                <?php if (!empty($row['catatan_admin'])): ?>
                  <div class="small muted" style="margin-top:4px;max-width:200px;"><?= esc($row['catatan_admin']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($row['midtrans_order_id'])): ?>
                  <div class="small num"><strong><?= esc($row['midtrans_order_id']) ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($row['metode_label'])): ?>
                  <div class="small muted">Metode: <?= esc($row['metode_label']) ?></div>
                <?php endif; ?>
                <?php if (!empty($row['nama_pengirim'])): ?>
                  <div class="small muted">Pengirim: <?= esc($row['nama_pengirim']) ?></div>
                <?php endif; ?>
                <?php if (!empty($row['catatan_pembayaran'])): ?>
                  <div class="small muted">Catatan: <?= esc($row['catatan_pembayaran']) ?></div>
                <?php endif; ?>
                <?php if (!empty($row['bukti_pembayaran'])): ?>
                  <div style="margin-top:6px;">
                    <a class="btn xs ghost" href="<?= site_url('admin/fines/proof/' . (int) $row['id']) ?>" target="_blank" rel="noopener">
                      Lihat Bukti Pembayaran QRIS
                    </a>
                  </div>
                <?php elseif (!$lunas): ?>
                  <span class="small muted">Belum ada bukti</span>
                <?php endif; ?>
                <?php if (!empty($row['midtrans_paid_at'])): ?>
                  <div class="small muted num" style="margin-top:4px;">Lunas: <?= esc(date('d-m-Y H:i', strtotime($row['midtrans_paid_at']))) ?></div>
                <?php endif; ?>
              </td>
              <td style="text-align:right;min-width:190px;">
                <?php if ($lunas): ?>
                  <span class="small muted">Terverifikasi</span>
                <?php else: ?>
                  <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;">
                    <form method="post" action="<?= site_url('admin/fines/approve/' . (int) $row['id']) ?>" style="display:inline;"
                          onsubmit="return confirm('Verifikasi pembayaran denda <?= esc($row['nama_peminjam'], 'js') ?> sebesar <?= esc($rp($row['jumlah_denda']), 'js') ?> sebagai Lunas?')">
                      <?= csrf_field() ?>
                      <button class="btn xs" type="submit">
                        <?= $state === 'verifikasi' ? 'Verifikasi Lunas' : 'Tandai Lunas' ?>
                      </button>
                    </form>

                    <?php if ($state === 'verifikasi'): ?>
                      <details class="dana-reject-box">
                        <summary class="btn xs danger">Tolak Bukti</summary>
                        <form method="post" action="<?= site_url('admin/fines/reject/' . (int) $row['id']) ?>" class="dana-reject-form">
                          <?= csrf_field() ?>
                          <input type="text" name="catatan_admin" maxlength="255" placeholder="Alasan penolakan (opsional)">
                          <button class="btn xs danger" type="submit">Konfirmasi Tolak</button>
                        </form>
                      </details>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7" class="empty-row">Belum ada denda tercatat.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?= $this->endSection() ?>
