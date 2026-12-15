<?php
/**
 * app/Views/layouts/public.php
 * Layout publik Perpustakaan Lentera Dunia (Frontend Dev 1).
 *
 * Hanya tampilan: route, key session, dan section tetap seperti versi sebelumnya.
 * Section yang dipakai view anak:
 *   - content  (wajib)  : <?= $this->extend('layouts/public') ?> ... <?= $this->section('content') ?>
 *   - head     (opsional): CSS tambahan per halaman
 *   - scripts  (opsional): JS tambahan per halaman
 */
$uri        = service('uri')->getSegment(1);
$isLoggedIn = (bool) session()->get('logged_in');

// Menu utama. Ubah URL di sini saja jika nama route berubah.
$navItems = [
    ['label' => 'Beranda',           'url' => site_url('beranda'),   'match' => ['', 'beranda']],
    ['label' => 'Layanan',           'url' => site_url('layanan'),   'match' => ['layanan']],
    ['label' => 'e-Resources: OPAC', 'url' => site_url('books'),     'match' => ['books']],
    ['label' => 'Area Anggota',      'url' => site_url('dashboard'), 'match' => ['dashboard']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1E5631">
  <title><?= esc($title ?? 'Beranda') ?> | Perpustakaan Lentera Dunia</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/perpustakaan.css') ?>">
  <?= $this->renderSection('head') ?>
</head>
<body>
  <a class="skip-link" href="#konten">Lewati ke konten</a>

  <header class="top" id="siteTop">
   <a class="brand" href="<?= site_url('beranda') ?>">
  <span class="logo" aria-hidden="true">
    <img class="brand-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="">
  </span>
  <span class="brand-text">Perpustakaan</span>
</a>

    <nav class="nav" id="mainNav" aria-label="Menu utama">
      <?php foreach ($navItems as $item): ?>
        <?php $active = in_array($uri, $item['match'], true); ?>
        <a href="<?= $item['url'] ?>"
           class="<?= $active ? 'on' : '' ?>"
           <?= $active ? 'aria-current="page"' : '' ?>><?= esc($item['label']) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="top-cta">
      <?php if ($isLoggedIn): ?>
        <a class="btn ghost sm" href="<?= site_url('logout') ?>">Log Out</a>
      <?php else: ?>
        <a class="btn sm" href="<?= site_url('login') ?>">Login</a>
      <?php endif; ?>
    </div>

    <button type="button" class="burger" id="navToggle"
            aria-label="Buka menu" aria-controls="mainNav" aria-expanded="false">&#9776;</button>
  </header>

  <main id="konten">
    <?= $this->renderSection('content') ?>
    <?php
  $alamatPerpus = 'Institut Widya Pratama Pekalongan';
  $jamBuka      = 'Senin – Jumat: 08.00 – 16.00 WIB · Sabtu: 08.00 – 12.00 WIB';
  $emailPerpus  = 'perpustakaan@widyapratama.ac.id';
  $telpPerpus   = '(0285) 423-1234';

  
  $lat          = -6.875530693123198;
  $lng          = 109.66215077475636;
  $bbox         = ($lng - 0.008) . ',' . ($lat - 0.005) . ',' . ($lng + 0.008) . ',' . ($lat + 0.005);
  $osmEmbedUrl  = "https://www.openstreetmap.org/export/embed.html?bbox=" . urlencode($bbox) . "&layer=mapnik&marker=" . $lat . "%2C" . $lng;
  $gmapsEmbedUrl = "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.125774220463!2d109.66215077475636!3d-6.875530693123198!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7025d80e03b5e9%3A0x3be4e1ed9ecee65c!2sInstitut%20Widya%20Pratama!5e0!3m2!1sid!2sid!4v1796561453846!5m2!1sid!2sid";
  $gmapsUrl     = "https://www.google.com/maps/search/?api=1&query=" . $lat . "," . $lng;
?>

<footer class="site-footer" id="footer-alamat">
  <div class="footer-inner">
    <div class="footer-col footer-brand">
      <a class="brand" href="<?= site_url('beranda') ?>" style="color: #ffffff;">
        <span class="logo" aria-hidden="true" style="background: #ffffff; color: #1E5631;">
          <img class="brand-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="">
        </span>
        <span class="brand-text" style="color: #ffffff;">Perpustakaan<small style="color: #cbd5e1;">Lentera Dunia</small></span>
      </a>
      <p class="footer-desc">
        Pusat layanan sirkulasi, katalog OPAC, dan referensi akademik untuk mendukung kegiatan belajar, praktikum, dan riset sivitas akademika.
      </p>
      <ul class="footer-meta">
        <li><strong style="color: #ffffff;">Alamat:</strong> <?= esc($alamatPerpus) ?></li>
        <li><strong style="color: #ffffff;">Jam Layanan:</strong> <span class="num"><?= esc($jamBuka) ?></span></li>
        <li><strong style="color: #ffffff;">Kontak:</strong> <span class="num"><?= esc($telpPerpus) ?></span> &middot; <?= esc($emailPerpus) ?></li>
      </ul>
    </div>

    <div class="footer-col">
      <h4>Navigasi</h4>
      <ul class="footer-links">
        <li><a href="<?= site_url('beranda') ?>">Beranda</a></li>
        <li><a href="<?= site_url('layanan') ?>">Layanan</a></li>
        <li><a href="<?= site_url('books') ?>">e-Resources: OPAC</a></li>
        <li><a href="<?= site_url('dashboard') ?>">Area Anggota</a></li>
      </ul>
    </div>

    <div class="footer-col footer-map-col">
      <div class="footer-map-head">
        <h4>Lokasi Kampus</h4>
        <a href="<?= esc($gmapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-map-link">
          Buka di Maps &rarr;
        </a>
      </div>

      <div class="footer-map-box">
        <iframe
          title="Peta lokasi Institut Widya Pratama Pekalongan"
          src="<?= esc($gmapsEmbedUrl) ?>"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
    </div>
  </div>

  <div class="footer-copy">
    <span>&copy; <?= date('Y') ?> Perpustakaan Lentera Dunia &mdash; Institut Widya Pratama Pekalongan. Semua hak dilindungi.</span>
    <span>Sistem Informasi Peminjaman Buku</span>
  </div>
</footer>

  <script>
  (function () {
    var btn = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');
    if (!btn || !nav) return;

    function setOpen(open) {
      nav.classList.toggle('open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
      btn.innerHTML = open ? '&#10005;' : '&#9776;';
    }

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      setOpen(!nav.classList.contains('open'));
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setOpen(false);
    });
    document.addEventListener('click', function (e) {
      if (!nav.contains(e.target) && e.target !== btn) setOpen(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setOpen(false);
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 760) setOpen(false);
    });
  })();
  </script>
    <script>
  (function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* 1. Judul masuk per kata (tanpa mengubah teks/SEO; aria-label menjaga aksesibilitas) */
    if (!reduce) {
      document.querySelectorAll('.hero h1, .topbar-int h1').forEach(function (h) {
        if (h.dataset.split) return;
        var text = h.textContent.trim();
        if (!text) return;
        h.dataset.split = '1';
        h.setAttribute('aria-label', text);
        h.textContent = '';
        var words = text.split(/\s+/);
        words.forEach(function (word, i) {
          var s = document.createElement('span');
          s.className = 'mo-word';
          s.setAttribute('aria-hidden', 'true');
          s.style.setProperty('--i', Math.min(i, 8));
          s.textContent = word;
          h.appendChild(s);
          if (i < words.length - 1) h.appendChild(document.createTextNode(' '));
        });
      });
    }

    /* 2. Spotlight kursor (--mx / --my), hanya perangkat dengan mouse */
    if (!reduce && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
      var ticking = false;
      document.addEventListener('pointermove', function (e) {
        var card = e.target.closest && e.target.closest('.card.svc, .card.stat, .card.book, .card.step');
        if (!card || ticking) return;
        ticking = true;
        requestAnimationFrame(function () {
          ticking = false;
          var r = card.getBoundingClientRect();
          card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
          card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
      }, { passive: true });
    }

    /* 3. Putar ulang cascade tabel (opsional, mis. setelah filter client-side) */
    window.LdMotion = {
      replay: function (tbody) {
        if (!tbody) return;
        tbody.classList.add('is-replaying');
        void tbody.offsetWidth;                 // paksa reflow
        tbody.classList.remove('is-replaying');
      }
    };

    /* 4. Dialog konfirmasi */
    var dlg = null, resolver = null;

    function build() {
      if (dlg) return dlg;
      dlg = document.createElement('dialog');
      dlg.className = 'ld-dialog';
      dlg.setAttribute('aria-labelledby', 'ldDlgTitle');
      dlg.setAttribute('aria-describedby', 'ldDlgMsg');
      dlg.innerHTML =
        '<div class="ld-dialog__panel">' +
          '<div class="ld-dialog__head">' +
            '<div class="ld-dialog__icon" aria-hidden="true">' +
              '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>' +
                '<line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>' +
              '</svg>' +
            '</div>' +
            '<div><h2 id="ldDlgTitle">Konfirmasi tindakan</h2><p id="ldDlgMsg"></p></div>' +
          '</div>' +
          '<div class="ld-dialog__actions">' +
            '<button type="button" class="btn ghost sm" data-act="cancel" autofocus>Batal</button>' +
            '<button type="button" class="btn danger sm" data-act="ok">Ya, lanjutkan</button>' +
          '</div>' +
        '</div>';
      document.body.appendChild(dlg);

      dlg.addEventListener('click', function (e) {
        if (e.target === dlg) return close(false);                       // klik scrim
        var act = e.target.closest('[data-act]');
        if (act) close(act.getAttribute('data-act') === 'ok');
      });
      dlg.addEventListener('cancel', function (e) {                      // tombol Esc
        e.preventDefault();
        close(false);
      });
      return dlg;
    }

    function close(ok) {
      if (!dlg.open || dlg.classList.contains('is-closing')) return;
      var done = function () {
        dlg.classList.remove('is-closing');
        dlg.close();
        if (resolver) { var r = resolver; resolver = null; r(ok); }
      };
      if (reduce) return done();
      dlg.classList.add('is-closing');
      setTimeout(done, 150);                                             // = token --motion-150
    }

    window.LdDialog = {
      confirm: function (message) {
        var d = build();
        if (typeof d.showModal !== 'function') {
          return Promise.resolve(window.confirm(message));               // fallback bawaan browser
        }
        d.querySelector('#ldDlgMsg').textContent = message;
        return new Promise(function (resolve) {
          resolver = resolve;
          d.showModal();
        });
      }
    };

    /* Upgrade otomatis form lama: onsubmit="return confirm('...')" -> dialog animasi.
      CSRF field tetap ikut terkirim karena form.submit() mengirim seluruh form. */
    document.querySelectorAll('form[onsubmit*="confirm("]').forEach(function (form) {
      var m = (form.getAttribute('onsubmit') || '').match(/confirm\((['"])(.*?)\1\)/);
      if (!m) return;
      form.removeAttribute('onsubmit');
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        LdDialog.confirm(m[2]).then(function (ok) { if (ok) form.submit(); });
      });
    });
  })();
  </script>
  <?= $this->renderSection('scripts') ?>
  
</body>
</html>