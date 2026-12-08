<?= $this->extend('layouts/anggota') ?>

<?= $this->section('content') ?>
<section class="view on">
  <div class="hero short">
    <h1>Denda Saya</h1>
    <p>Denda dihitung berdasarkan jumlah hari keterlambatan dikali tarif per hari per eksemplar.</p>
  </div>

  <div class="body">
    <?php if ($message = session()->getFlashdata('success')): ?>
      <div class="alert ok" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php if ($message = session()->getFlashdata('error')): ?>
      <div class="alert bad" role="alert"><?= esc($message) ?></div>
    <?php endif; ?>

    <div class="tablebox">
      <div class="scroll">
        <table>
          <thead>
            <tr>
              <th>Buku</th>
              <th>Jatuh Tempo</th>
              <th>Hari Terlambat</th>
              <th>Jumlah Denda</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($fines)): ?>
              <?php foreach ($fines as $fine): ?>
                <tr>
                  <td><?= esc($fine['judul_buku']) ?></td>
                  <td class="num"><?= esc($fine['tenggat']) ?></td>
                  <td class="num"><?= (int) $fine['hari_terlambat'] ?> hari</td>
                  <td class="num">Rp <?= number_format((int) $fine['jumlah_denda'], 0, ',', '.') ?></td>
                  <td>
                    <span class="tag <?= $fine['status_bayar'] === 'lunas' ? 'ok' : 'bad' ?>">
                      <?= esc($fine['status_denda']) ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($fine['status_bayar'] !== 'lunas'): ?>
                      <form method="post" action="<?= site_url('fines/pay/' . $fine['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn xs" type="submit">Bayar via Midtrans</button>
                      </form>
                    <?php else: ?>
                      <span class="small muted">
                        <?= esc($fine['midtrans_payment_type'] ?: 'Pembayaran terverifikasi') ?>
                      </span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="empty-row">Belum ada data denda.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="small muted" style="margin-top: 12px;">Pembayaran akan tercatat lunas setelah notifikasi Midtrans terverifikasi.</p>
  </div>
</section>
<?= $this->endSection() ?>
