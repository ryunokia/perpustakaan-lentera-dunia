(function () {
  // Tampilkan / sembunyikan kata sandi
  document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.classList.toggle('on', show);
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
  });

  // Cegah autofill browser: field readonly sampai pengguna fokus
  document.querySelectorAll('input[data-unlock]').forEach(function (el) {
    el.addEventListener('focus', function () { el.removeAttribute('readonly'); }, { once: true });
  });

  // Validasi langsung pada halaman register
  var form = document.getElementById('registerForm');
  if (!form) return;

  var pw = document.getElementById('kata_sandi');
  var cf = document.getElementById('konfirmasi_kata_sandi');
  var items = {
    len: document.getElementById('r-len'),
    letter: document.getElementById('r-letter'),
    num: document.getElementById('r-num'),
    match: document.getElementById('r-match')
  };
  var note = document.getElementById('pwNote');

  function mark(el, ok) { if (el) el.classList.toggle('ok', ok); }

  function check() {
    var v = pw.value;
    var okLen = v.length >= 6;
    var okLetter = /[A-Za-z]/.test(v);
    var okNum = /\d/.test(v);
    var okMatch = v.length > 0 && v === cf.value;
    mark(items.len, okLen);
    mark(items.letter, okLetter);
    mark(items.num, okNum);
    mark(items.match, okMatch);
    return okLen && okLetter && okNum && okMatch;
  }

  pw.addEventListener('input', check);
  cf.addEventListener('input', check);

  form.addEventListener('submit', function (e) {
    if (!check()) {
      e.preventDefault();
      if (note) {
        note.style.display = 'block';
        note.textContent = 'Kata sandi minimal 6 karakter, kombinasi huruf dan angka, dan konfirmasi harus cocok.';
      }
      pw.focus();
    }
  });
})();