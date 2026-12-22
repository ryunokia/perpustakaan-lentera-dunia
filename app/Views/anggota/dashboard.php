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
          <a class="btn sm" href="<?= rtrim(base_url(), '/') . '/#koleksi' ?>">Cari Buku di OPAC</a>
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