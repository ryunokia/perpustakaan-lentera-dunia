<?= $this->extend('layouts/anggota') ?>

<?= $this->section('content') ?>
<section class="view on">
  <div class="hero short">
    <h1>Peminjaman Saya</h1>
    <p>Pengajuan tampil di sini setelah tersimpan dan akan berubah status setelah diproses Admin.</p>
  </div>

  <div class="body">
    <?php if ($message = session()->getFlashdata('success')): ?>
      <div class="alert ok" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php if ($message = session()->getFlashdata('error')): ?>
      <div class="alert bad" role="alert"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php foreach (($loanNotifications ?? []) as $notification): ?>
      <div class="alert <?= $notification['status'] === 'ditolak' ? 'bad' : 'ok' ?>" role="status">
        Pengajuan buku <strong><?= esc($notification['judul_buku']) ?></strong>
        <?= $notification['status'] === 'ditolak' ? 'ditolak.' : 'telah disetujui dan siap dipinjam.' ?>
      </div>
    <?php endforeach; ?>

    <div class="tablebox">
      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Buku</th>
              <th>Tanggal Pinjam</th>
              <th>Jatuh Tempo</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($loans)): ?>
              <?php foreach ($loans as $loan): ?>
                <?php
                  $statusLabel = [
                    'menunggu' => 'Menunggu Persetujuan',
                    'dipinjam' => 'Dipinjam',
                    'dikembalikan' => 'Dikembalikan',
                    'ditolak' => 'Ditolak',
                  ][$loan['status']] ?? $loan['status'];
                ?>
                <tr>
                  <td><?= esc($loan['judul_buku']) ?></td>
                  <td class="num"><?= esc($loan['tanggal_pinjam']) ?></td>
                  <td class="num"><?= esc($loan['jatuh_tempo']) ?></td>
                  <td><span class="tag <?= $loan['status'] === 'menunggu' ? 'wait' : 'soft' ?>"><?= esc($statusLabel) ?></span></td>
                  <td>
                    <?php if ($loan['status'] === 'dipinjam' && (int) $loan['jumlah_perpanjangan'] === 0 && $loan['jatuh_tempo'] >= date('Y-m-d')): ?>
                      <form method="post" action="<?= site_url('loans/extend/' . $loan['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn xs ghost" type="submit">Perpanjang</button>
                      </form>
                    <?php elseif ($loan['status'] === 'menunggu'): ?>
                      <form method="post" action="<?= site_url('loans/cancel/' . $loan['id']) ?>"
                            onsubmit="return confirm('Batalkan pengajuan ini?')">
                        <?= csrf_field() ?>
                        <button class="btn xs ghost" type="submit">Batalkan</button>
                      </form>
                    <?php else: ?>
                      <span class="small muted">-</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="empty-row">Belum ada data peminjaman.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p style="margin-top: 16px;"><a class="btn sm" href="<?= rtrim(base_url(), '/') . '/#koleksi' ?>">Cari buku untuk dipinjam</a></p>
  </div>
</section>
<?= $this->endSection() ?>