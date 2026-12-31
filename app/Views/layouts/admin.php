<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($title ?? 'Dashboard Admin') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('assets/css/perpustakaan.css') ?>">
</head>
<body>
  <?php $seg = service('uri')->getSegment(2); ?>
  <div class="app-shell">
    <aside class="sidebar" aria-label="Navigasi Admin">
      <a class="brand" href="<?= site_url('admin/dashboard') ?>">
        <span class="logo" aria-hidden="true">
          <img class="brand-logo" src="<?= base_url('assets/images/logo-lentera-dunia.jpeg') ?>" alt="">
        </span>
        <span class="brand-text">Perpustakaan<small>Panel Admin</small></span>
      </a>
      <nav class="side-menu" aria-label="Menu utama admin">
        <a href="<?= site_url('admin/dashboard') ?>" class="<?= empty($seg) || $seg === 'dashboard' ? 'on' : '' ?>" <?= empty($seg) || $seg === 'dashboard' ? 'aria-current="page"' : '' ?>>Dashboard</a>
        <a href="<?= site_url('admin/books') ?>" class="<?= $seg === 'books' ? 'on' : '' ?>" <?= $seg === 'books' ? 'aria-current="page"' : '' ?>>Data Buku</a>
        <a href="<?= site_url('admin/categories') ?>" class="<?= $seg === 'categories' ? 'on' : '' ?>" <?= $seg === 'categories' ? 'aria-current="page"' : '' ?>>Kategori</a>
        <a href="<?= site_url('admin/transactions') ?>" class="<?= $seg === 'transactions' ? 'on' : '' ?>" <?= $seg === 'transactions' ? 'aria-current="page"' : '' ?>>Peminjaman</a>
        <a href="<?= site_url('admin/fines') ?>" class="<?= $seg === 'fines' ? 'on' : '' ?>" <?= $seg === 'fines' ? 'aria-current="page"' : '' ?>>Denda</a>
        <a href="<?= site_url('admin/reports') ?>" class="<?= $seg === 'reports' ? 'on' : '' ?>">Laporan</a>
        <a href="<?= site_url('admin/users') ?>" class="<?= $seg === 'users' ? 'on' : '' ?>" <?= $seg === 'users' ? 'aria-current="page"' : '' ?>>Pengguna</a>
      </nav>
    </aside>

    <div class="main-area">
      <header class="topbar-int">
        <h1><?= esc($title ?? 'Dashboard Admin') ?></h1>
        <div class="user-pill">
          <span class="role-badge">Admin</span>
          <span>Administrator Perpustakaan</span>
          <a class="btn xs ghost" href="<?= site_url('logout') ?>">Log Out</a>
        </div>
      </header>

      <main class="content-int">
        <?= $this->renderSection('content') ?>
      </main>
    </div>
  </div>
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
</body>
</html>