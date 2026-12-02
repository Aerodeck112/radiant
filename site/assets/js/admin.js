/* Radiant — administrare: comportamente comune. Totul funcționează și fără JavaScript;
   scriptul adaugă confirmări, copiere, QR, filtre automate și numărătoare animate.
   Modulele mari au fișiere separate (admin-content.js, admin-marketing.js etc.). */
(function () {
  'use strict';
  var doc = document.documentElement;
  doc.classList.add('js');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  window.RadAdmin = { $: $, $$: $$, reduce: reduce };

  /* Confirmare pentru acțiuni ireversibile: <button data-confirm="Text"> */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var btn = e.submitter || $('[data-confirm]', f);
    var msg = (btn && btn.getAttribute && btn.getAttribute('data-confirm')) || f.getAttribute('data-confirm');
    if (msg && !f.__confirmed) {
      e.preventDefault();
      var d = document.createElement('dialog');
      d.className = 'confirm';
      d.innerHTML = '<h2 style-x></h2><p></p><div class="btn-row"><button type="button" class="adm-btn adm-btn--danger" data-yes>Confirm</button><button type="button" class="adm-btn adm-btn--ghost" data-no>Renunț</button></div>';
      d.querySelector('h2').textContent = 'Ești sigur?';
      d.querySelector('h2').removeAttribute('style-x');
      d.querySelector('p').textContent = msg;
      document.body.appendChild(d);
      if (typeof d.showModal !== 'function') { d.remove(); if (window.confirm(msg)) { f.__confirmed = true; submitWith(f, btn); } return; }
      d.showModal();
      $('[data-no]', d).focus();
      $('[data-yes]', d).addEventListener('click', function () { d.close(); d.remove(); f.__confirmed = true; submitWith(f, btn); });
      $('[data-no]', d).addEventListener('click', function () { d.close(); d.remove(); });
      d.addEventListener('cancel', function () { d.remove(); });
      return;
    }
    // Previne trimiterea dublă
    if (btn && btn.tagName === 'BUTTON' && !f.hasAttribute('data-multi')) {
      setTimeout(function () { btn.setAttribute('aria-busy', 'true'); btn.disabled = true; }, 0);
    }
  });
  function submitWith(f, btn) {
    if (btn && btn.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = btn.name; h.value = btn.value; f.appendChild(h); }
    f.submit();
  }

  /* Filtre care se aplică la schimbare: <form data-autosubmit> */
  $$('form[data-autosubmit]').forEach(function (f) {
    $$('select, input[type=checkbox], input[type=date]', f).forEach(function (el) { el.addEventListener('change', function () { f.submit(); }); });
  });

  /* Copiere în clipboard: <button data-copy="#id"> sau data-copy-text */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var src = b.getAttribute('data-copy');
      var el = src && src.charAt(0) === '#' ? $(src) : null;
      var text = el ? (el.value || el.textContent) : (b.getAttribute('data-copy-text') || '');
      if (!navigator.clipboard) { return; }
      navigator.clipboard.writeText(text.trim()).then(function () {
        var old = b.textContent; b.textContent = 'Copiat'; setTimeout(function () { b.textContent = old; }, 1600);
      });
    });
  });

  /* Cod QR pentru verificarea în doi pași: <div data-qr="otpauth://..."> (necesită vendor-qrcode.js) */
  $$('[data-qr]').forEach(function (box) {
    if (typeof window.qrcode !== 'function') { return; }
    var q = window.qrcode(0, 'M'); q.addData(box.getAttribute('data-qr')); q.make();
    box.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    var svg = $('svg', box); if (svg) { svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', 'Cod QR pentru aplicația de autentificare'); }
  });

  /* Numere care cresc la încărcarea panoului: <span data-count="123"> */
  $$('[data-count]').forEach(function (el) {
    var to = parseFloat(el.getAttribute('data-count')); if (!isFinite(to) || reduce || to === 0) { return; }
    var dec = (el.getAttribute('data-count').split('.')[1] || '').length;
    var t0 = null, dur = 800;
    function fmt(v) { return v.toLocaleString('ro-RO', { minimumFractionDigits: dec, maximumFractionDigits: dec }); }
    function step(ts) { if (!t0) { t0 = ts; } var p = Math.min(1, (ts - t0) / dur); var e = 1 - Math.pow(1 - p, 3); el.textContent = fmt(to * e) + (el.getAttribute('data-suffix') || ''); if (p < 1) { requestAnimationFrame(step); } }
    requestAnimationFrame(step);
  });

  /* Dimensiuni din date (CSP interzice atributele style în HTML) */
  $$('[data-h]').forEach(function (el) { el.style.height = Math.max(2, +el.getAttribute('data-h')) + '%'; });
  $$('[data-w]').forEach(function (el) { el.style.width = Math.max(0, +el.getAttribute('data-w')) + '%'; });

  /* Focalizare pe rezumatul erorilor */
  var fe = $('[data-focus]'); if (fe) { fe.focus(); }

  /* Bare de grafic decalate */
  $$('.bars').forEach(function (b) { $$('span', b).forEach(function (s, i) { s.style.animationDelay = (i * 18) + 'ms'; }); });

  /* Simbol: raze desenate decalat */
  $$('.symbol--anim .ray').forEach(function (r, i) { r.style.animationDelay = (i % 12) * 35 + 'ms'; });

  /* Avertizare la părăsirea unui formular modificat: <form data-dirty> */
  $$('form[data-dirty]').forEach(function (f) {
    var dirty = false;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* Afișare/ascundere secțiuni după un câmp: <div data-show-if="name=value"> */
  function toggles() {
    $$('[data-show-if]').forEach(function (el) {
      var parts = el.getAttribute('data-show-if').split('='); var name = parts[0], val = parts[1];
      var inputs = $$('[name="' + name + '"]');
      var cur = inputs.filter(function (i) { return (i.type === 'radio' || i.type === 'checkbox') ? i.checked : true; }).map(function (i) { return i.type === 'checkbox' ? (i.checked ? i.value : '') : i.value; });
      el.hidden = cur.indexOf(val) === -1;
    });
  }
  document.addEventListener('change', toggles); toggles();
})();

// Meniul lateral devine bandă orizontală pe ecrane înguste: secțiunea curentă rămâne vizibilă, iar marginile se estompează când mai e conținut.
(function () {
  var side = document.querySelector('.adm-side');
  if (!side) return;
  var cur = side.querySelector('[aria-current="page"]');
  if (cur && side.scrollWidth > side.clientWidth) {
    side.scrollLeft = Math.max(0, cur.offsetLeft - (side.clientWidth - cur.offsetWidth) / 2);
  }
  function edges() {
    var more = side.scrollWidth - side.clientWidth;
    side.classList.toggle('fade-r', more > 2 && side.scrollLeft < more - 2);
    side.classList.toggle('fade-l', more > 2 && side.scrollLeft > 2);
  }
  side.addEventListener('scroll', edges, { passive: true });
  window.addEventListener('resize', edges);
  edges();
})();
