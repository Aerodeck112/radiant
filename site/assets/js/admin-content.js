/* Radiant — administrare conținut: comodități peste formularele care funcționează și fără JavaScript.
   Adresă generată din titlu, contoare de caractere, mutarea blocurilor și a elementelor de meniu,
   bară simplă de formatare pentru text, previzualizare la încărcarea imaginilor. */
(function () {
  'use strict';
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function dirty(el) { var f = el.closest('form'); if (f) { f.dispatchEvent(new Event('input', { bubbles: true })); } }

  /* Adresa paginii generată din titlu, până când utilizatorul o modifică manual */
  function slugify(s) {
    var map = { 'ă': 'a', 'â': 'a', 'î': 'i', 'ș': 's', 'ş': 's', 'ț': 't', 'ţ': 't', 'é': 'e', 'è': 'e', 'ö': 'o', 'ü': 'u' };
    return s.toLowerCase().replace(/[ăâîșşțţéèöü]/g, function (c) { return map[c]; }).replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120);
  }
  $$('form[data-slug-form]').forEach(function (f) {
    var t = $('#f-title', f), s = $('#f-slug', f);
    if (!t || !s) { return; }
    var manual = s.value !== '';
    s.addEventListener('input', function () { manual = s.value !== ''; });
    t.addEventListener('input', function () { if (!manual) { s.value = slugify(t.value); } });
  });

  /* Contor de caractere: data-counter="ideal" */
  $$('[data-counter]').forEach(function (el) {
    var ideal = +el.getAttribute('data-counter');
    var out = document.createElement('p');
    out.className = 'hint cnt-counter';
    out.setAttribute('aria-live', 'polite');
    el.insertAdjacentElement('afterend', out);
    function upd() {
      var n = el.value.length;
      out.textContent = n + ' / ' + ideal + ' caractere' + (n > ideal ? ' — peste lungimea recomandată' : '');
      out.classList.toggle('is-over', n > ideal);
    }
    el.addEventListener('input', upd); upd();
  });

  /* Mutarea blocurilor fără reîncărcare: renumerotează câmpurile și acțiunile de pe server */
  $$('[data-blocks]').forEach(function (list) {
    function renumber() {
      var items = $$(':scope > [data-block]', list);
      items.forEach(function (li, i) {
        li.id = 'bloc-' + i;
        $$('[name^="c[blocks]["]', li).forEach(function (el) { el.name = el.name.replace(/^c\[blocks\]\[\d+\]/, 'c[blocks][' + i + ']'); });
        $$('button[name="op"]', li).forEach(function (b) {
          b.value = b.value.replace(/^(up|down|del|additem|delitem):\d+/, function (m, a) { return a + ':' + i; });
        });
        var num = $('[data-num]', li); if (num) { num.textContent = i + 1; }
        var pos = $('[data-pos]', li); if (pos) { pos.value = i + 1; }
        var up = $('[data-move="up"]', li), down = $('[data-move="down"]', li);
        if (up) { up.disabled = i === 0; }
        if (down) { down.disabled = i === items.length - 1; }
      });
    }
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-move]');
      if (!b) { return; }
      e.preventDefault();
      var li = b.closest('[data-block]');
      var sib = b.getAttribute('data-move') === 'up' ? li.previousElementSibling : li.nextElementSibling;
      if (!sib) { return; }
      if (b.getAttribute('data-move') === 'up') { list.insertBefore(li, sib); } else { list.insertBefore(sib, li); }
      renumber();
      li.classList.add('is-moved');
      setTimeout(function () { li.classList.remove('is-moved'); }, 700);
      var again = $('[data-move="' + b.getAttribute('data-move') + '"]', li);
      (again && !again.disabled ? again : $('[data-move]:not([disabled])', li) || li).focus();
      li.scrollIntoView({ block: 'nearest', behavior: window.RadAdmin && window.RadAdmin.reduce ? 'auto' : 'smooth' });
      dirty(list);
    });
  });

  /* Bară de formatare pentru câmpurile de text HTML */
  var tools = [
    ['P', 'Paragraf', '<p>', '</p>'],
    ['H3', 'Subtitlu', '<h3>', '</h3>'],
    ['B', 'Îngroșat', '<strong>', '</strong>'],
    ['I', 'Cursiv', '<em>', '</em>'],
    ['•', 'Listă cu puncte', '<ul>\n<li>', '</li>\n</ul>'],
    ['1.', 'Listă numerotată', '<ol>\n<li>', '</li>\n</ol>'],
    ['„”', 'Citat', '<blockquote><p>', '</p></blockquote>'],
    ['Link', 'Legătură', null, null]
  ];
  $$('textarea[data-rte]').forEach(function (ta) {
    var bar = document.createElement('div');
    bar.className = 'cnt-rte';
    bar.setAttribute('role', 'toolbar');
    bar.setAttribute('aria-label', 'Formatare text');
    tools.forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'cnt-rte-btn'; b.textContent = t[0]; b.title = t[1]; b.setAttribute('aria-label', t[1]);
      b.addEventListener('click', function () {
        var s = ta.selectionStart, en = ta.selectionEnd, sel = ta.value.slice(s, en), open = t[2], close = t[3];
        if (t[0] === 'Link') {
          var href = window.prompt('Adresa legăturii (ex.: /contact sau https://...)', '/');
          if (!href) { return; }
          href = href.replace(/"/g, '');
          open = '<a href="' + href + '">'; close = '</a>';
          if (!sel) { sel = 'text legătură'; }
        } else if (t[2] && t[2].indexOf('<li>') > -1 && sel.indexOf('\n') > -1) {
          sel = sel.split(/\n+/).filter(Boolean).join('</li>\n<li>');
        }
        ta.setRangeText(open + sel + close, s, en, 'select');
        ta.focus();
        dirty(ta);
      });
      bar.appendChild(b);
    });
    ta.parentNode.insertBefore(bar, ta);
  });

  /* Meniuri: butoane sus/jos care recalculează câmpul „Ordine” */
  $$('[data-menu]').forEach(function (table) {
    var body = $('tbody', table);
    function rows() { return $$(':scope > tr', body).filter(function (r) { return $('[data-order]', r); }); }
    function reorder() { rows().forEach(function (r, i) { $('[data-order]', r).value = (i + 1) * 10; }); }
    rows().forEach(function (r) {
      var slot = $('[data-movebtns]', r);
      if (!slot || r.classList.contains('cnt-blank')) { return; }
      [['↑', 'Mută mai sus', -1], ['↓', 'Mută mai jos', 1]].forEach(function (d) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'adm-btn adm-btn--ghost adm-btn--small'; b.textContent = d[0]; b.setAttribute('aria-label', d[1]);
        b.addEventListener('click', function () {
          var all = rows().filter(function (x) { return !x.classList.contains('cnt-blank'); });
          var i = all.indexOf(r), j = i + d[2];
          if (j < 0 || j >= all.length) { return; }
          if (d[2] < 0) { body.insertBefore(r, all[j]); } else { body.insertBefore(all[j], r); }
          reorder(); b.focus(); dirty(table);
        });
        slot.appendChild(b);
      });
    });
  });

  /* Previzualizare la alegerea unei imagini, cu verificarea mărimii */
  $$('input[type=file][data-preview]').forEach(function (inp) {
    var box = $(inp.getAttribute('data-preview'));
    inp.addEventListener('change', function () {
      if (!box) { return; }
      box.textContent = '';
      var f = inp.files && inp.files[0];
      if (!f) { box.hidden = true; return; }
      var p = document.createElement('p'); p.className = 'small';
      p.textContent = f.name + ' · ' + (f.size / 1048576).toFixed(1) + ' MB';
      if (f.size > 8 * 1048576) { p.className = 'err'; p.textContent += ' — depășește limita de 8 MB'; }
      if (/^image\//.test(f.type)) {
        // data: (nu blob:) — politica CSP a site-ului permite doar img-src 'self' data:
        var img = document.createElement('img'); img.alt = '';
        var rd = new FileReader();
        rd.onload = function () { img.src = rd.result; };
        if (f.size <= 8 * 1048576) { rd.readAsDataURL(f); box.appendChild(img); }
      }
      box.appendChild(p); box.hidden = false;
      var alt = $('#f-alt'); if (alt && !alt.value) { alt.focus(); }
    });
  });

  /* Meniul „Adaugă conținut”: se închide la clic în afară sau la Escape */
  $$('details.cnt-add').forEach(function (d) {
    document.addEventListener('click', function (e) { if (d.open && !d.contains(e.target)) { d.open = false; } });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { d.open = false; $('summary', d).focus(); } });
  });
})();
