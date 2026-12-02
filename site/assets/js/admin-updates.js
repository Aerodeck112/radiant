/* Radiant — ecranul de actualizări: verificarea mărimii fișierului și progresul aplicării. */
(function () {
  'use strict';
  var input = document.querySelector('#f-package');
  if (input) {
    var label = document.querySelector('[data-file-label]');
    var drop = input.closest('.upd-drop');
    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      if (!f || !label) { return; }
      var max = +input.getAttribute('data-max') || 0;
      var mb = (f.size / 1048576).toLocaleString('ro-RO', { maximumFractionDigits: 1 });
      if (max && f.size > max) {
        label.textContent = f.name + ' (' + mb + ' MB) depășește limita serverului.';
        input.setCustomValidity('Arhiva depășește limita serverului.');
      } else {
        label.textContent = f.name + ' · ' + mb + ' MB';
        input.setCustomValidity('');
      }
    });
    ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.remove('is-over'); }); });
  }

  // La aplicare: pașii se aprind pe rând (orientativ; rezultatul real vine de la server).
  var form = document.querySelector('form[data-apply]');
  var box = document.querySelector('[data-progress]');
  if (form && box) {
    var shown = false;
    function show() {
      if (shown) { return; }
      shown = true; box.hidden = false;
      var items = box.querySelectorAll('li'), i = 0;
      (function next() { if (i < items.length) { items[i].classList.add('is-on'); i++; setTimeout(next, 900); } })();
    }
    // Confirmarea din admin.js trimite formularul cu form.submit(), fără un nou eveniment „submit”:
    // așteptăm marcajul __confirmed pus după „Confirm”.
    form.addEventListener('submit', function () {
      var t0 = Date.now();
      (function wait() {
        if (form.__confirmed) { show(); return; }
        if (Date.now() - t0 < 120000) { setTimeout(wait, 120); }
      })();
    });
  }
})();
