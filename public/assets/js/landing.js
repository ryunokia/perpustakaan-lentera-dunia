(function () {
  'use strict';

  var header = document.getElementById('lpTop');
  var burger = document.getElementById('lpBurger');
  var menu   = document.getElementById('lpMenu');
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

  /* ---------- Active state menu ---------- */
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

  /* ---------- Animasi statistik Tentang perpustakaan ---------- */
  var statNumbers = [].slice.call(document.querySelectorAll('.lp-stat dd[data-count]'));
  if (statNumbers.length) {
    function animateNumber(element) {
      if (element.dataset.animated === 'true') return;
      element.dataset.animated = 'true';

      var target = parseInt(element.getAttribute('data-count') || '0', 10);
      if (reduce || target === 0) {
        element.textContent = target.toLocaleString('id-ID');
        return;
      }

      var started = performance.now();
      var duration = 900;
      function frame(now) {
        var progress = Math.min((now - started) / duration, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        element.textContent = Math.round(target * eased).toLocaleString('id-ID');
        if (progress < 1) window.requestAnimationFrame(frame);
      }
      window.requestAnimationFrame(frame);
    }

    if ('IntersectionObserver' in window) {
      var statsObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          statNumbers.forEach(animateNumber);
          observer.disconnect();
        });
      }, { threshold: 0.35 });
      var statsGrid = document.querySelector('.lp-stats');
      if (statsGrid) statsObserver.observe(statsGrid);
    } else {
      statNumbers.forEach(animateNumber);
    }
  }

  /* ---------- Menu aksesibilitas ---------- */
  var a11yTrigger = document.getElementById('lpA11yTrigger');
  var a11yPanel = document.getElementById('lpA11yPanel');
  var a11yClose = document.getElementById('lpA11yClose');
  var a11yReset = document.getElementById('lpA11yReset');
  var a11yRoot = document.documentElement;
  var a11yOptions = [].slice.call(document.querySelectorAll('[data-a11y]'));
  var a11yKey = 'lpA11ySettings';

  function readA11y() {
    try {
      return JSON.parse(localStorage.getItem(a11yKey) || '{}');
    } catch (err) {
      return {};
    }
  }

  function saveA11y(settings) {
    try { localStorage.setItem(a11yKey, JSON.stringify(settings)); } catch (err) {}
  }

  function applyA11y(settings) {
    ['contrast', 'large', 'links', 'motion', 'spacing', 'oversized', 'images', 'dyslexia', 'cursor', 'tooltips', 'lineHeight', 'align', 'saturation'].forEach(function (name) {
      var enabled = settings[name] === true;
      a11yRoot.classList.toggle('lp-a11y-' + name, enabled);
      var button = document.querySelector('[data-a11y="' + name + '"]');
      if (button) button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    });

    ['left', 'right'].forEach(function (position) {
      a11yRoot.classList.toggle('lp-a11y-' + position, settings.position === position);
    });

    var positionInput = document.querySelector('input[name="a11y-position"][value="' + (settings.position || 'right') + '"]');
    if (positionInput) positionInput.checked = true;

    var hidden = false;
    try {
      if (sessionStorage.getItem('lpA11yHiddenSession') === '1') hidden = true;
      var until = parseInt(localStorage.getItem('lpA11yHiddenUntil') || '0', 10);
      if (until === -1 || (until > 0 && Date.now() < until)) hidden = true;
    } catch (err) {}
    a11yRoot.classList.toggle('lp-a11y-hidden', hidden);
  }

  var a11ySettings = readA11y();
  applyA11y(a11ySettings);

  if (a11yTrigger && a11yPanel) {
    function setA11yOpen(open) {
      a11yPanel.hidden = !open;
      a11yTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        a11yPanel.scrollTop = 0;
        var a11yBody = a11yPanel.querySelector('.lp-a11y__body');
        if (a11yBody) a11yBody.scrollTop = 0;
        if (a11yClose) a11yClose.focus();
      }
    }

    a11yTrigger.addEventListener('click', function () {
      setA11yOpen(a11yPanel.hidden);
    });
    if (a11yClose) a11yClose.addEventListener('click', function () {
      setA11yOpen(false);
      a11yTrigger.focus();
    });

    a11yOptions.forEach(function (button) {
      button.addEventListener('click', function () {
        var name = button.getAttribute('data-a11y');
        a11ySettings[name] = button.getAttribute('aria-pressed') !== 'true';
        applyA11y(a11ySettings);
        saveA11y(a11ySettings);
      });
    });

    if (a11yReset) a11yReset.addEventListener('click', function () {
      a11ySettings = {};
      a11ySettings.position = 'right';
      a11yRoot.classList.remove('lp-a11y-hidden');
      try { localStorage.removeItem('lpA11yHiddenUntil'); sessionStorage.removeItem('lpA11yHiddenSession'); } catch (err) {}
      applyA11y(a11ySettings);
      saveA11y(a11ySettings);
    });

    var a11yGuide = document.getElementById('lpA11yGuide');
    var a11yGuidePop = document.getElementById('lpA11yGuidePop');
    if (a11yGuide && a11yGuidePop) {
      a11yGuide.addEventListener('click', function () {
        a11yGuidePop.hidden = !a11yGuidePop.hidden;
      });
    }

    var positionToggle = document.getElementById('lpA11yPositionToggle');
    var positionPanel = document.getElementById('lpA11yPosition');
    if (positionToggle && positionPanel) {
      positionToggle.addEventListener('click', function () {
        var open = positionPanel.hidden;
        positionPanel.hidden = !open;
        positionToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    [].slice.call(document.querySelectorAll('input[name="a11y-position"]')).forEach(function (input) {
      input.addEventListener('change', function () {
        a11ySettings.position = input.value;
        applyA11y(a11ySettings);
        saveA11y(a11ySettings);

        if (input.value === 'hide') {
          var hideDialog = document.getElementById('lpA11yHideDialog');
          if (hideDialog) {
            hideDialog.hidden = false;
            var first = hideDialog.querySelector('input[name="a11y-hide-duration"]');
            if (first) first.focus();
          }
        }
      });
    });

    var hideDialog = document.getElementById('lpA11yHideDialog');
    var hideCancel = document.getElementById('lpA11yHideCancel');
    var hideX = document.getElementById('lpA11yHideX');
    var hideConfirm = document.getElementById('lpA11yHideConfirm');

    function closeHideDialog() {
      if (hideDialog) hideDialog.hidden = true;
      var rightInput = document.querySelector('input[name="a11y-position"][value="right"]');
      if (rightInput) {
        rightInput.checked = true;
        a11ySettings.position = 'right';
        saveA11y(a11ySettings);
        applyA11y(a11ySettings);
      }
    }

    if (hideCancel) hideCancel.addEventListener('click', closeHideDialog);
    if (hideX) hideX.addEventListener('click', closeHideDialog);

    if (hideConfirm) hideConfirm.addEventListener('click', function () {
      var selected = document.querySelector('input[name="a11y-hide-duration"]:checked');
      var duration = selected ? selected.value : 'session';
      var oneDay = 24 * 60 * 60 * 1000;
      try {
        localStorage.removeItem('lpA11yHiddenUntil');
        sessionStorage.removeItem('lpA11yHiddenSession');
        if (duration === 'session') {
          sessionStorage.setItem('lpA11yHiddenSession', '1');
        } else if (duration === 'day') {
          localStorage.setItem('lpA11yHiddenUntil', String(Date.now() + oneDay));
        } else if (duration === 'week') {
          localStorage.setItem('lpA11yHiddenUntil', String(Date.now() + 7 * oneDay));
        } else if (duration === 'month') {
          localStorage.setItem('lpA11yHiddenUntil', String(Date.now() + 30 * oneDay));
        } else if (duration === 'forever') {
          localStorage.setItem('lpA11yHiddenUntil', '-1');
        }
      } catch (err) {}
      a11yRoot.classList.add('lp-a11y-hidden');
      setA11yOpen(false);
      a11ySettings.position = 'right';
      saveA11y(a11ySettings);
      if (hideDialog) hideDialog.hidden = true;
    });

    document.addEventListener('keydown', function (event) {
      if (event.ctrlKey && event.key.toLowerCase() === 'u') {
        event.preventDefault();
        setA11yOpen(a11yPanel.hidden);
        return;
      }
      if (event.key === 'Escape' && !a11yPanel.hidden) {
        setA11yOpen(false);
        a11yTrigger.focus();
      }
    });
  }

  /* ---------- Tombol kembali ke atas ---------- */
  var scrollTop = document.getElementById('lpScrollTop');
  if (scrollTop) {
    var scrollTicking = false;

    function updateScrollTop() {
      scrollTicking = false;
      scrollTop.hidden = window.scrollY < 300;
    }

    function onScrollTopVisibility() {
      if (!scrollTicking) {
        scrollTicking = true;
        window.requestAnimationFrame(updateScrollTop);
      }
    }

    scrollTop.addEventListener('click', function () {
      window.scrollTo({
        top: 0,
        behavior: reduce ? 'auto' : 'smooth'
      });
    });

    window.addEventListener('scroll', onScrollTopVisibility, { passive: true });
    window.addEventListener('resize', onScrollTopVisibility);
    updateScrollTop();
  }
})();