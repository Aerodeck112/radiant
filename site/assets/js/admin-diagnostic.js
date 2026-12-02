/* Radiant — editorul Radarului: indicator de nivel actualizat la schimbare, deschide/închide toate întrebările,
   deschide automat întrebarea indicată în adresă (după o operație pe server). */
(function () {
  'use strict';
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

  $$('select[data-level]').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var li = sel.closest('.dx-opt');
      var l = sel.value;
      if (!li) { return; }
      li.className = li.className.replace(/dx-opt--\d/, 'dx-opt--' + l);
      var badge = $('.dx-level', li);
      if (badge) { badge.className = 'dx-level dx-level--' + l; badge.textContent = l; }
      var texts = $('[data-needs-texts]', li);
      if (texts) { texts.toggleAttribute('data-optional', l === '3'); }
    });
  });

  var form = $('#dx-form');
  if (form) {
    var qs = $$('details.dx-q', form);
    if (qs.length > 1) {
      var bar = document.createElement('div');
      bar.className = 'btn-row dx-toggle-all';
      [['Deschide toate întrebările', true], ['Închide toate', false]].forEach(function (d) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'adm-btn adm-btn--ghost adm-btn--small'; b.textContent = d[0];
        b.addEventListener('click', function () { qs.forEach(function (q) { q.open = d[1]; }); });
        bar.appendChild(b);
      });
      var head = $('#intrebari .cnt-blocks-head');
      if (head) { head.insertAdjacentElement('afterend', bar); }
    }
  }

  function openHash() {
    var id = location.hash.slice(1);
    if (!id) { return; }
    var el = document.getElementById(id);
    if (el && el.tagName === 'DETAILS') { el.open = true; el.scrollIntoView({ block: 'start' }); }
  }
  openHash();
  window.addEventListener('hashchange', openHash);
})();
