<?= $this->extend('layouts/anggota') ?>

<?= $this->section('content') ?>
<?php
  $rp         = static fn ($n): string => 'Rp ' . number_format((int) $n, 0, ',', '.');
  $state      = $fine['payment_state'] ?? \App\Models\FineModel::paymentState($fine);
  $orderId    = (string) ($fine['midtrans_order_id'] ?? '');
  $danaRaw    = $payment->danaRawNumber();
  $nominalRaw = (int) $fine['jumlah_denda'];
  $backUrl    = ($kembali ?? 'fines') === 'home' ? rtrim(base_url(), '/') . '/#anggota-denda' : site_url('fines');
  $backLabel  = ($kembali ?? 'fines') === 'home' ? 'Kembali ke Area Anggota' : 'Kembali ke Denda Saya';
  $isWaiting  = $state === 'verifikasi';
  $isRejected = $state === 'ditolak';
?>
<section class="view on">
  <div class="hero short">
    <h1>Bayar Denda via QR Code DANA</h1>
    <p>Scan QR Code DANA di bawah ini sesuai nominal denda, lalu unggah bukti transfer agar admin dapat memverifikasi pembayaran Anda.</p>
  </div>

  <div class="body">
    <?php if ($message = session()->getFlashdata('success')): ?>
      <div class="alert ok" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php if ($message = session()->getFlashdata('info')): ?>
      <div class="alert wait" role="status"><?= esc($message) ?></div>
    <?php endif; ?>
    <?php if ($message = session()->getFlashdata('error')): ?>
      <div class="alert bad" role="alert"><?= esc($message) ?></div>
    <?php endif; ?>

    <?php if ($isWaiting): ?>
      <div class="alert wait" role="status">
        <strong>Bukti pembayaran sedang diverifikasi admin.</strong>
        Dikirim pada <?= !empty($fine['dibayar_pada']) ? esc(date('d-m-Y H:i', strtotime($fine['dibayar_pada']))) : '-' ?>
        atas nama <strong><?= esc($fine['nama_pengirim'] ?? '-') ?></strong>.
        Status denda akan berubah menjadi <strong>Lunas</strong> setelah disetujui admin.
      </div>
    <?php elseif ($isRejected): ?>
      <div class="alert bad" role="alert">
        <strong>Bukti pembayaran sebelumnya ditolak.</strong>
        <?php if (!empty($fine['catatan_admin'])): ?>
          Alasan: <?= esc($fine['catatan_admin']) ?>
        <?php endif; ?>
        Silakan periksa kembali nominal dan unggah ulang bukti transfer yang jelas dan valid.
      </div>
    <?php endif; ?>

    <div class="dana-pay-grid">
      <!-- Kolom Kiri: QR Code DANA -->
      <div class="card dana-qr-card">
        <div class="dana-qr-head">
          <span class="dana-pill">DANA • Profile QR Resmi</span>
          <span class="tag <?= $isWaiting ? 'wait' : ($isRejected ? 'bad' : 'soft') ?>">
            <?= esc(\App\Models\FineModel::paymentStateLabel($state)) ?>
          </span>
        </div>

        <div class="dana-qr-frame">
          <img src="<?= esc($payment->qrImageUrl()) ?>"
               alt="QR Code DANA <?= esc($payment->danaNumber) ?> untuk pembayaran denda"
               class="dana-qr-img">
        </div>

        <div class="dana-account-box">
          <div class="small muted">Nomor DANA Tujuan</div>
          <div class="dana-copy-row">
            <strong class="num dana-number"><?= esc($payment->danaNumber) ?></strong>
            <button type="button" class="btn xs ghost" data-copy="<?= esc($danaRaw, 'attr') ?>" data-label="Salin Nomor">Salin Nomor</button>
          </div>
          <div class="small muted"><?= esc($payment->danaAccountType) ?> &middot; <?= esc($payment->danaAccountName) ?></div>
        </div>

        <div class="dana-steps">
          <h3>Cara Pembayaran</h3>
          <ol>
            <li>Buka aplikasi <strong>DANA</strong> di ponsel Anda.</li>
            <li>Ketuk menu <strong>Pay / Scan</strong>, lalu scan QR Code di atas (atau kirim ke nomor <strong><?= esc($payment->danaNumber) ?></strong>).</li>
            <li>Masukkan nominal tepat sebesar <strong><?= $rp($nominalRaw) ?></strong>.</li>
            <li>Pastikan nama penerima sesuai sebelum konfirmasi transfer.</li>
            <li>Screenshot / simpan bukti transfer berhasil, lalu unggah pada formulir di samping.</li>
          </ol>
        </div>

        <div class="dana-download-row">
          <a class="btn sm ghost" href="<?= esc($payment->qrImageUrl()) ?>" download="QR-DANA-Perpustakaan-Lentera-Dunia.png">
            Unduh Gambar QR
          </a>
          <a class="btn sm ghost" href="<?= esc($backUrl) ?>"><?= esc($backLabel) ?></a>
        </div>
      </div>

      <!-- Kolom Kanan: Ringkasan Denda & Form Konfirmasi -->
      <div class="dana-side-col">
        <div class="card">
          <h2 style="margin-bottom:14px;">Rincian Denda</h2>
          <dl class="dana-summary">
            <div>
              <dt>Kode Pembayaran</dt>
              <dd class="num">
                <strong><?= esc($orderId !== '' ? $orderId : '-') ?></strong>
                <?php if ($orderId !== ''): ?>
                  <button type="button" class="dana-mini-copy" data-copy="<?= esc($orderId, 'attr') ?>" data-label="Salin">Salin</button>
                <?php endif; ?>
              </dd>
            </div>
            <div>
              <dt>Buku</dt>
              <dd><?= esc($fine['judul_buku']) ?></dd>
            </div>
            <div>
              <dt>Jatuh Tempo</dt>
              <dd class="num"><?= esc($fine['tenggat'] ? date('d-m-Y', strtotime($fine['tenggat'])) : '-') ?></dd>
            </div>
            <div>
              <dt>Keterlambatan</dt>
              <dd class="num"><?= (int) $fine['hari_terlambat'] ?> hari</dd>
            </div>
            <div class="dana-summary-total">
              <dt>Total Transfer</dt>
              <dd class="num">
                <strong><?= $rp($nominalRaw) ?></strong>
                <button type="button" class="dana-mini-copy" data-copy="<?= esc((string) $nominalRaw, 'attr') ?>" data-label="Salin">Salin</button>
              </dd>
            </div>
          </dl>
        </div>

        <div class="card">
          <h2 style="margin-bottom:6px;"><?= $isWaiting ? 'Bukti Pembayaran Terkirim' : 'Konfirmasi & Unggah Bukti Transfer' ?></h2>

          <?php if ($isWaiting): ?>
            <p class="small muted" style="margin-bottom:14px;">
              Admin akan memeriksa bukti transfer Anda dan memperbarui status menjadi <strong>Lunas</strong>.
            </p>
            <?php if (!empty($fine['bukti_pembayaran'])): ?>
              <div class="dana-proof-preview">
                <a href="<?= site_url('fines/proof/' . (int) $fine['id']) ?>" target="_blank" rel="noopener">
                  <img src="<?= site_url('fines/proof/' . (int) $fine['id']) ?>" alt="Bukti transfer DANA">
                </a>
                <div class="small muted">Klik gambar untuk membuka ukuran penuh.</div>
              </div>
            <?php endif; ?>
            <dl class="dana-summary" style="margin-top:14px;">
              <div>
                <dt>Nama Pengirim</dt>
                <dd><?= esc($fine['nama_pengirim'] ?? '-') ?></dd>
              </div>
              <?php if (!empty($fine['catatan_pembayaran'])): ?>
                <div>
                  <dt>Catatan / Ref.</dt>
                  <dd><?= esc($fine['catatan_pembayaran']) ?></dd>
                </div>
              <?php endif; ?>
              <div>
                <dt>Waktu Kirim</dt>
                <dd class="num"><?= !empty($fine['dibayar_pada']) ? esc(date('d-m-Y H:i', strtotime($fine['dibayar_pada']))) : '-' ?></dd>
              </div>
            </dl>
            <div class="btn-row" style="margin-top:16px;">
              <form method="post" action="<?= site_url('fines/sync/' . (int) $fine['id']) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="kembali" value="<?= esc($kembali ?? 'fines', 'attr') ?>">
                <button type="submit" class="btn sm">Periksa Status Verifikasi</button>
              </form>
              <a class="btn sm ghost" href="<?= esc($backUrl) ?>"><?= esc($backLabel) ?></a>
            </div>
          <?php else: ?>
            <p class="small muted" style="margin-bottom:16px;">
              Setelah berhasil transfer via DANA, isi nama pengirim dan unggah screenshot bukti transfer Anda.
            </p>

            <form method="post" action="<?= site_url('fines/confirm/' . (int) $fine['id']) ?>" enctype="multipart/form-data" id="danaConfirmForm">
              <?= csrf_field() ?>
              <input type="hidden" name="kembali" value="<?= esc($kembali ?? 'fines', 'attr') ?>">

              <div class="f">
                <label for="nama_pengirim">Nama Pengirim / Pemilik Akun DANA <span style="color:var(--bad);">*</span></label>
                <input type="text"
                       id="nama_pengirim"
                       name="nama_pengirim"
                       required
                       minlength="2"
                       maxlength="100"
                       placeholder="Contoh: Budi Santoso"
                       value="<?= esc(old('nama_pengirim', (string) ($fine['nama_pengirim'] ?? ($user['nama'] ?? '')))) ?>">
              </div>

              <div class="f">
                <label for="catatan_pembayaran">Nomor Referensi / Catatan (Opsional)</label>
                <input type="text"
                       id="catatan_pembayaran"
                       name="catatan_pembayaran"
                       maxlength="255"
                       placeholder="Contoh: ID Transaksi DANA atau kode <?= esc($orderId) ?>"
                       value="<?= esc(old('catatan_pembayaran', (string) ($fine['catatan_pembayaran'] ?? ''))) ?>">
              </div>

              <div class="f">
                <label for="bukti_pembayaran">Upload Bukti Transfer (JPG, PNG, WEBP · maks. 4 MB) <span style="color:var(--bad);">*</span></label>
                <input type="file"
                       id="bukti_pembayaran"
                       name="bukti_pembayaran"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       required
                       class="dana-file-input">
                <div class="dana-preview-wrap" id="proofPreviewWrap" style="display:none;">
                  <img id="proofPreviewImg" alt="Pratinjau bukti transfer">
                  <span class="small muted" id="proofPreviewName"></span>
                </div>
              </div>

              <?php if ($isRejected && !empty($fine['bukti_pembayaran'])): ?>
                <div class="small muted" style="margin-bottom:14px;">
                  Bukti sebelumnya:
                  <a href="<?= site_url('fines/proof/' . (int) $fine['id']) ?>" target="_blank" rel="noopener" style="color:var(--primary);font-weight:700;text-decoration:underline;">
                    Lihat bukti yang ditolak
                  </a>
                </div>
              <?php endif; ?>

              <div class="btn-row">
                <button type="submit" class="btn" id="danaSubmitBtn">
                  <?= $isRejected ? 'Kirim Ulang Bukti Pembayaran' : 'Saya Sudah Transfer & Kirim Bukti' ?>
                </button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy') || '';
      var orig = btn.getAttribute('data-label') || btn.textContent;
      if (!text) return;

      var done = function () {
        btn.textContent = 'Tersalin!';
        setTimeout(function () { btn.textContent = orig; }, 1800);
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(function () {
          fallbackCopy(text, done);
        });
      } else {
        fallbackCopy(text, done);
      }
    });
  });

  function fallbackCopy(text, cb) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(ta);
    cb();
  }

  var fileInput = document.getElementById('bukti_pembayaran');
  var wrap      = document.getElementById('proofPreviewWrap');
  var img       = document.getElementById('proofPreviewImg');
  var nameEl    = document.getElementById('proofPreviewName');

  if (fileInput && wrap && img) {
    fileInput.addEventListener('change', function () {
      var file = fileInput.files && fileInput.files[0];
      if (!file) {
        wrap.style.display = 'none';
        img.removeAttribute('src');
        return;
      }
      if (file.size > 4 * 1024 * 1024) {
        alert('Ukuran file maksimal 4 MB.');
        fileInput.value = '';
        wrap.style.display = 'none';
        return;
      }
      var reader = new FileReader();
      reader.onload = function (e) {
        img.src = e.target.result;
        if (nameEl) nameEl.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
        wrap.style.display = 'flex';
      };
      reader.readAsDataURL(file);
    });
  }

  var form = document.getElementById('danaConfirmForm');
  var sub  = document.getElementById('danaSubmitBtn');
  if (form && sub) {
    form.addEventListener('submit', function () {
      sub.disabled = true;
      sub.textContent = 'Mengirim bukti...';
    });
  }
})();
</script>
<?= $this->endSection() ?>
