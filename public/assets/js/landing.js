(function () {
  'use strict';

  var header = document.getElementById('lpTop');
  var burger = document.getElementById('lpBurger');
  var menu   = document.getElementById('lpMenu');
  var dock   = document.getElementById('lpDock');
  var toTop  = document.getElementById('lpToTop');
  var links  = [].slice.call(document.querySelectorAll('.lp-nav a[href^="#"]'));
  if (!header || !menu || !links.length) return;

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Anchor link + smooth scroll (menghormati scroll-margin-top) ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href^="#"]');
    if (!a) return;

    var hash = a.getAttribute('href');
    if (hash.length < 2) return;

    var target = document.getElementById(hash.slice(1));
    if (!target) return;

    e.preventDefault();
    target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });

    if (window.history && history.pushState && location.hash !== hash) {
      history.pushState(null, '', hash);
    }

    if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
  });

  /* ---------- Menu hamburger (mobile) ---------- */
  function setOpen(open) {
    menu.classList.toggle('is-open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    burger.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
  }

  burger.addEventListener('click', function (e) {
    e.stopPropagation();
    setOpen(!menu.classList.contains('is-open'));
  });

  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) setOpen(false);
  });

  document.addEventListener('click', function (e) {
    if (!menu.contains(e.target) && !burger.contains(e.target)) setOpen(false);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && menu.classList.contains('is-open')) {
      setOpen(false);
      burger.focus();
    }
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 1100) setOpen(false);
  });

  /* ---------- Toast: hilang otomatis, berhenti saat kursor/fokus di atasnya ---------- */
  function dismissToast(t) {
    if (!t || t.classList.contains('is-leaving')) return;
    if (reduce) { if (t.parentNode) t.parentNode.removeChild(t); return; }
    t.classList.add('is-leaving');
    setTimeout(function () { if (t.parentNode) t.parentNode.removeChild(t); }, 150);
  }

  [].slice.call(document.querySelectorAll('.lp-toast')).forEach(function (t) {
    var delay = t.classList.contains('lp-toast--bad') ? 9000 : 6000;
    var timer = null;

    function start() { clearTimeout(timer); timer = setTimeout(function () { dismissToast(t); }, delay); }
    function stop()  { clearTimeout(timer); }

    t.addEventListener('mouseenter', stop);
    t.addEventListener('mouseleave', start);
    t.addEventListener('focusin', stop);
    t.addEventListener('focusout', start);

    var x = t.querySelector('[data-toast-close]');
    if (x) x.addEventListener('click', function () { stop(); dismissToast(t); });

    start();
  });

  /* ---------- Cegah kirim ganda (Pinjam, Perpanjang, Bayar, Periksa status) ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('form[data-once]')) return;
    var b = f.querySelector('button[type="submit"]');
    if (b) {
      b.classList.add('is-busy');
      b.setAttribute('aria-busy', 'true');
    }
  });

  /* ---------- Kembali ke section yang sama setelah aksi ---------- */
  var JUMP_KEY = 'lpJump';

  document.addEventListener('submit', function (e) {
    var form = e.target.closest ? e.target.closest('form[data-jump]') : null;
    if (!form) return;
    try {
      sessionStorage.setItem(JUMP_KEY, JSON.stringify({ id: form.getAttribute('data-jump'), t: Date.now() }));
    } catch (err) { /* penyimpanan dinonaktifkan: abaikan */ }
  });

  try {
    var raw = sessionStorage.getItem(JUMP_KEY);
    if (raw) {
      sessionStorage.removeItem(JUMP_KEY);
      var saved = JSON.parse(raw);
      var dest  = saved && Date.now() - saved.t < 15000 ? document.getElementById(saved.id) : null;
      if (dest && !location.hash) {
        window.requestAnimationFrame(function () {
          dest.scrollIntoView({ behavior: 'auto', block: 'start' });
        });
      }
    }
  } catch (err) { /* abaikan */ }

  /* ---------- Active state menu + tombol kembali ke atas ---------- */
  var sections = links.map(function (a) {
    return document.getElementById(a.getAttribute('href').slice(1));
  });
  var current = -1;
  var ticking = false;

  function update() {
    ticking = false;

    var line = header.offsetHeight + window.innerHeight * 0.25;
    var idx = 0;
    for (var i = 0; i < sections.length; i++) {
      if (sections[i] && sections[i].getBoundingClientRect().top <= line) idx = i;
    }

    if (window.innerHeight + window.pageYOffset >= document.documentElement.scrollHeight - 4) {
      idx = sections.length - 1;
    }

    if (idx !== current) {
      current = idx;
      links.forEach(function (a, i) {
        var on = i === idx;
        a.classList.toggle('is-active', on);
        if (on) a.setAttribute('aria-current', 'true');
        else a.removeAttribute('aria-current');
      });
    }

    if (dock && toTop) {
      var show = window.pageYOffset > 600;
      dock.classList.toggle('is-visible', show);
      dock.setAttribute('aria-hidden', show ? 'false' : 'true');
      toTop.setAttribute('tabindex', show ? '0' : '-1');
    }
  }

  function onScroll() {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(update);
    }
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  window.addEventListener('load', update);
  update();
})();