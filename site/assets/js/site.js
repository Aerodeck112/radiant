/* Radiant Advanced Consulting — interacțiuni publice.
   Fără dependențe. Totul funcționează și fără JavaScript; scriptul doar îmbunătățește experiența. */
(function () {
  'use strict';
  var doc = document.documentElement;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var store = (function () { try { var s = window.sessionStorage; s.setItem('_t', '1'); s.removeItem('_t'); return s; } catch (e) { return null; } })();
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  /* Texte în limba paginii (atributul lang al documentului). */
  var EN = (doc.getAttribute('lang') || '').indexOf('en') === 0;
  function L(ro, en) { return EN ? en : ro; }

  /* ---------- Apariții la derulare: elementele deja vizibile nu sunt ascunse niciodată ---------- */
  var reveals = $$('[data-reveal]');
  if ('IntersectionObserver' in window && !reduce) {
    var vh = window.innerHeight || 800;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (el) {
      if (el.getBoundingClientRect().top < vh) { el.classList.add('is-in'); } else { io.observe(el); }
    });
  } else {
    reveals.forEach(function (el) { el.classList.add('is-in'); });
  }
  doc.classList.add('js');

  /* ---------- Mișcare de business: decalaje calculate o singură dată (CSS face restul) ---------- */
  $$('.svc-list, .situations, .articles, .choices, .questions, .lab-tools, .diff-list, .pillars').forEach(function (list) {
    Array.prototype.forEach.call(list.children, function (li, i) { li.style.setProperty('--d', String(i % 6)); });
  });
  $$('[data-reveal] h2').forEach(function (h) { $$('.line', h).forEach(function (l, i) { l.style.setProperty('--li', String(i)); }); });

  /* Diagrama: animațiile SVG rulează doar când e pe ecran; butonul „După” face semn o dată */
  $$('[data-diagram]').forEach(function (d) {
    var svg = $('svg', d);
    if (!svg || typeof svg.pauseAnimations !== 'function') { return; }
    if (reduce || !('IntersectionObserver' in window)) { if (reduce) { svg.pauseAnimations(); } return; }
    svg.pauseAnimations();
    var hinted = false, touched = false;
    d.addEventListener('click', function () { touched = true; });
    new IntersectionObserver(function (en) {
      en.forEach(function (x) {
        if (x.isIntersecting) {
          svg.unpauseAnimations();
          if (!hinted) {
            hinted = true;
            setTimeout(function () { var b = $('[data-set="flow"]', d); if (b && !touched && d.getAttribute('data-state') === 'hub') { b.classList.add('is-hint'); } }, 2400);
          }
        } else { svg.pauseAnimations(); }
      });
    }, { threshold: 0.25 }).observe(d);
  });

  /* ---------- Simbol: raze care se desenează decalat ---------- */

  /* ---------- Meniu mobil ---------- */
  var navM = $('.nav-mobile');
  if (navM) {
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && navM.open) { navM.open = false; $('summary', navM).focus(); } });
    $$('a', navM).forEach(function (a) { a.addEventListener('click', function () { navM.open = false; }); });
  }

  /* ---------- Antet: compact după derulare; acul riglei (rezervă pentru browserele fără scroll-timeline) ---------- */
  var header = $('[data-header]');
  if (header) {
    var native = window.CSS && CSS.supports && CSS.supports('animation-timeline: scroll()');
    var ticking = false;
    var update = function () {
      ticking = false;
      var y = window.pageYOffset || doc.scrollTop;
      header.classList.toggle('is-compact', y > 24);
      if (!native) {
        var max = Math.max(1, doc.scrollHeight - window.innerHeight);
        header.style.setProperty('--sp', Math.min(1, Math.max(0, y / max)).toFixed(4));
      }
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; window.requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('resize', update);
    update();
  }

  /* ---------- Primul ecran: alegere → rază luminată + observație lângă alegere ---------- */
  var hero = $('[data-hero]');
  if (hero) {
    var symbols = $$('.symbol--choice');
    var buttons = $$('[data-choice]', hero);
    var select = function (key, focusPanel) {
      buttons.forEach(function (b) {
        var on = b.getAttribute('data-choice') === key;
        b.setAttribute('aria-expanded', on ? 'true' : 'false');
        b.classList.toggle('is-active', on);
        var panel = document.getElementById(b.getAttribute('aria-controls'));
        if (panel) {
          panel.hidden = !on;
          panel.classList.toggle('is-in', on);
          if (on && focusPanel && window.innerWidth < 960) { panel.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' }); }
        }
      });
      symbols.forEach(function (s) { if (key) { s.setAttribute('data-active', key); } else { s.removeAttribute('data-active'); } });
      if (store) { if (key) { store.setItem('rac_first', key); } else { store.removeItem('rac_first'); } }
    };
    buttons.forEach(function (b) {
      b.addEventListener('click', function (e) {
        e.preventDefault();
        var key = b.getAttribute('data-choice');
        select(b.getAttribute('aria-expanded') === 'true' ? '' : key, true);
      });
    });
    buttons.forEach(function (b) {
      var key = b.getAttribute('data-choice');
      var on = function () { symbols.forEach(function (s) { s.setAttribute('data-preview', key); }); };
      var off = function () { symbols.forEach(function (s) { s.removeAttribute('data-preview'); }); };
      b.addEventListener('mouseenter', on); b.addEventListener('focus', on);
      b.addEventListener('mouseleave', off); b.addEventListener('blur', off);
    });
    var pre = buttons.filter(function (b) { return b.getAttribute('aria-expanded') === 'true'; })[0];
    var saved = store && store.getItem('rac_first');
    if (pre) { select(pre.getAttribute('data-choice'), false); }
    else if (saved && buttons.some(function (b) { return b.getAttribute('data-choice') === saved; })) { select(saved, false); }
  }

  /* ---------- Diagramă: „Acum” / „După” ---------- */
  $$('[data-diagram]').forEach(function (d) {
    var cap = $('.diagram-caption', d);
    $$('[data-set]', d).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var st = btn.getAttribute('data-set');
        d.setAttribute('data-state', st);
        $$('[data-set]', d).forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
        if (cap) { cap.textContent = cap.getAttribute('data-caption-' + st) || ''; }
      });
    });
  });

  /* ---------- Pași: linia de progres urmează derularea ---------- */
  $$('[data-steps]').forEach(function (list) {
    if (reduce) { $$('.step', list).forEach(function (s) { s.classList.add('is-lit'); }); return; }
    var line = document.createElement('span');
    line.className = 'progress-line';
    line.setAttribute('aria-hidden', 'true');
    list.insertBefore(line, list.firstChild);
    var steps = $$('.step', list);
    var ticking = false;
    var update = function () {
      ticking = false;
      var r = list.getBoundingClientRect();
      var mid = window.innerHeight * 0.62;
      var p = Math.max(0, Math.min(1, (mid - r.top) / Math.max(1, r.height)));
      line.style.setProperty('--p', p.toFixed(3));
      steps.forEach(function (s) { s.classList.toggle('is-lit', s.getBoundingClientRect().top < mid); });
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();
  });

  /* ---------- Fișa de oferte: rândurile exemplului intră pe rând ---------- */
  $$('[data-sheet-demo]').forEach(function (det) {
    det.addEventListener('toggle', function () {
      if (!det.open || reduce) { return; }
      $$('tbody tr', det).forEach(function (tr, i) { tr.classList.remove('row-in'); void tr.offsetWidth; tr.style.animationDelay = (i * 110) + 'ms'; tr.classList.add('row-in'); });
    });
  });

  /* ---------- Focus pe mesajele de confirmare / eroare ---------- */
  var focusEl = $('[data-focus]');
  if (focusEl) { focusEl.focus({ preventScroll: false }); }

  /* ---------- Metoda de contact: telefonul devine obligatoriu doar dacă e ales ---------- */
  function bindMethod(root) {
    $$('[data-method]', root).forEach(function (grp) {
      var form = grp.closest('form');
      var sync = function () {
        var v = (($('input:checked', grp) || {}).value) || 'email';
        $$('[data-for-method]', form).forEach(function (f) {
          var inp = $('input', f);
          if (inp) { inp.required = f.getAttribute('data-for-method') === v; }
        });
      };
      $$('input', grp).forEach(function (i) { i.addEventListener('change', sync); });
      sync();
    });
  }
  bindMethod(document);

  /* ================= Radarul Radiant ================= */
  var form = $('[data-dx]');
  if (!form) { return; }
  var root = $('#dx-root');
  var steps = $$('.dx-step', form);
  var btnBack = $('[data-back]', form), btnNext = $('[data-next]', form), btnSubmit = $('[data-submit]', form);
  var prog = $('[data-progress]', root), bar = $('.dx-bar span', root), count = $('[data-count]', root);
  var resultBox = $('#dx-result');
  var KEY = 'rac_dx';
  var cur = 0, started = false;

  // Alegerea din primul ecran se păstrează
  var firstInput = $('[data-first]', form);
  if (firstInput && !firstInput.value && store && store.getItem('rac_first')) { firstInput.value = store.getItem('rac_first'); }

  function save() {
    if (!store) { return; }
    var data = {};
    $$('input, select', form).forEach(function (el) {
      if (!el.name || el.name.charAt(0) === '_' || el.name === 'website') { return; }
      if ((el.type === 'radio' || el.type === 'checkbox')) { if (el.checked) { data[el.name] = el.value; } }
      else { data[el.name] = el.value; }
    });
    data.__step = cur;
    store.setItem(KEY, JSON.stringify(data));
  }
  function restore() {
    if (!store) { return 0; }
    var data; try { data = JSON.parse(store.getItem(KEY) || 'null'); } catch (e) { data = null; }
    if (!data) { return 0; }
    Object.keys(data).forEach(function (n) {
      if (n === '__step') { return; }
      $$('[name="' + n.replace(/"/g, '') + '"]', form).forEach(function (el) {
        if (el.type === 'radio' || el.type === 'checkbox') { el.checked = el.value === data[n]; }
        else { el.value = data[n]; }
      });
    });
    return Math.min(steps.length - 1, Math.max(0, parseInt(data.__step, 10) || 0));
  }

  function audience() {
    var scope = ($('input[name="scope"]:checked', form) || {}).value;
    if (scope === 'department') { return 'department'; }
    var mode = ($('input[name="emp_mode"]:checked', form) || {}).value;
    if (mode === 'range' && $('[name="emp_range"]', form).value === 'e0') { return 'solo'; }
    if (mode === 'exact') { var n = parseFloat(($('[name="emp_exact"]', form).value || '').replace(/[^\d.,-]/g, '').replace(',', '.')); if (n === 0) { return 'solo'; } }
    return 'default';
  }
  function applyVariants() {
    var a = audience();
    $$('[data-variants]', form).forEach(function (el) {
      var v; try { v = JSON.parse(el.getAttribute('data-variants')); } catch (e) { return; }
      el.textContent = v[a] || v['default'] || el.textContent;
    });
  }

  function panes() {
    $$('[data-fin]', form).forEach(function (fs) {
      var key = fs.getAttribute('data-fin');
      var mode = ($('input[name="' + key + '_mode"]:checked', fs) || {}).value || 'range';
      $$('[data-pane]', fs).forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== mode; });
    });
  }
  var bands = {}; try { bands = JSON.parse(($('#dx-bands') || {}).textContent || '{}'); } catch (e) { bands = {}; }
  function currency() {
    var c = ($('input[name="fin_currency"]:checked', form) || {}).value || 'RON';
    ['rev', 'prof'].forEach(function (k) {
      var sel = $('[data-bands="' + k + '"]', form);
      if (!sel || !bands[c]) { return; }
      var val = sel.value;
      $$('option', sel).forEach(function (o, i) { if (i > 0) { o.remove(); } });
      Object.keys(bands[c][k]).forEach(function (b) {
        var o = document.createElement('option'); o.value = b; o.textContent = bands[c][k][b].label; if (b === val) { o.selected = true; } sel.appendChild(o);
      });
    });
  }

  function stepValid(i) {
    var st = steps[i];
    var ok = true;
    $$('.err[data-js]', st).forEach(function (e) { e.remove(); });
    $$('.q-block', st).forEach(function (q) {
      if (!$('input:checked', q)) {
        ok = false;
        var p = document.createElement('p'); p.className = 'err'; p.setAttribute('data-js', '1'); p.textContent = L('Alege un răspuns sau „Nu știu”.', 'Choose an answer or “I don’t know”.');
        q.appendChild(p);
      }
    });
    $$('[data-fin]', st).forEach(function (fs) {
      var key = fs.getAttribute('data-fin');
      var mode = ($('input[name="' + key + '_mode"]:checked', fs) || {}).value;
      var msg = '';
      if (mode === 'range' && !$('[name="' + key + '_range"]', fs).value) { msg = L('Alege un interval sau „Prefer să omit”.', 'Choose a range or “Prefer not to say”.'); }
      if (mode === 'exact') {
        var v = $('[name="' + key + '_exact"]', fs).value.trim();
        if (!/^-?[\d\s.,]+$/.test(v)) { msg = L('Scrie doar cifre (poți folosi punct pentru mii).', 'Use digits only (you can use a comma or a dot for thousands).'); }
        else if (key !== 'prof' && v.charAt(0) === '-') { msg = L('Valoarea nu poate fi negativă.', 'The value cannot be negative.'); }
      }
      if (msg) {
        ok = false;
        var p = document.createElement('p'); p.className = 'err'; p.setAttribute('data-js', '1'); p.textContent = msg; fs.appendChild(p);
      }
    });
    if (!ok) { var first = $('.err[data-js]', st); if (first) { first.parentNode.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }); } }
    return ok;
  }

  function show(i, focus) {
    cur = i;
    steps.forEach(function (s, k) { s.hidden = k !== i; });
    btnBack.hidden = i === 0;
    btnNext.hidden = i === steps.length - 1;
    btnSubmit.hidden = i !== steps.length - 1;
    btnNext.firstChild.nodeValue = i === 0 ? L('Începe ', 'Start ') : L('Continuă ', 'Continue ');
    prog.hidden = i === 0;
    var total = steps.length - 1;
    bar.style.setProperty('--p', (i / total).toFixed(3));
    count.textContent = i === 0 ? '' : L('Pasul ' + i + ' din ' + total, 'Step ' + i + ' of ' + total);
    $$('[data-step-nav]').forEach(function (li, k) {
      if (k === i) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
      li.classList.toggle('is-done', k < i);
    });
    applyVariants();
    if (focus) {
      var lg = $('legend', steps[i]); if (lg) { lg.setAttribute('tabindex', '-1'); lg.focus({ preventScroll: true }); }
      root.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
    }
    save();
  }

  function event(name) {
    var fd = new FormData();
    fd.append('event', name);
    fd.append('_ft', ($('input[name="_ft"]', form) || {}).value || '');
    fd.append('first_choice', firstInput ? firstInput.value : '');
    var v = $('input[name="versiune"]', form); if (v) { fd.append('versiune', v.value); }
    try { fetch(form.getAttribute('data-event-url'), { method: 'POST', body: fd, credentials: 'same-origin' }); } catch (e) { /* contor opțional */ }
  }

  var hasServerErrors = !!$('.err', form);
  form.classList.add('is-wizard');
  panes(); currency();
  if (!hasServerErrors) { show(restore(), false); panes(); } else { var firstErr = steps.findIndex(function (s) { return !!$('.err', s); }); show(firstErr < 0 ? 0 : firstErr, true); }

  form.addEventListener('change', function (e) {
    if (/_mode$/.test(e.target.name)) { panes(); }
    if (e.target.name === 'fin_currency') { currency(); }
    var q = e.target.closest('.q-block'); if (q) { $$('.err[data-js]', q).forEach(function (x) { x.remove(); }); }
    if (e.target.hasAttribute('data-role') && e.target.value === 'division_dir') { var d = $('input[name="scope"][value="department"]', form); if (d) { d.checked = true; } }
    save();
  });
  form.addEventListener('input', save);
  btnNext.addEventListener('click', function () {
    if (!stepValid(cur)) { return; }
    if (cur === 0 && !started) { started = true; event('started'); }
    show(Math.min(steps.length - 1, cur + 1), true);
  });
  btnBack.addEventListener('click', function () { show(Math.max(0, cur - 1), true); });

  function animateResult(box) {
    // Rezultatul se încarcă după pornirea paginii: elementele lui cu data-reveal se afișează direct (altfel rămân ascunse).
    var rv = $$('[data-reveal]', box);
    window.requestAnimationFrame(function () { rv.forEach(function (el) { el.classList.add('is-in'); }); });
    bindMethod(box);
    $$('[data-dx-action]', box).forEach(bindAction);
  }
  function renderResult(html) {
    resultBox.innerHTML = html;
    animateResult(resultBox);
    var f = $('[data-focus]', resultBox) || $('[data-result-title]', resultBox);
    if (f) { f.focus({ preventScroll: true }); }
    resultBox.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
  }
  function post(url, fd) {
    return fetch(url, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: L('Răspuns neașteptat de la server.', 'Unexpected response from the server.') }; }); });
  }
  function bindAction(f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = $('button[type="submit"]', f); btn.disabled = true; btn.setAttribute('aria-busy', 'true');
      post(f.action, new FormData(f)).then(function (d) {
        btn.disabled = false; btn.removeAttribute('aria-busy');
        if (d.html) { renderResult(d.html); }
        else { alertMsg(f, d.message || L('Nu am putut trimite cererea. Încearcă din nou.', 'We could not send the request. Please try again.')); }
      }).catch(function () { btn.disabled = false; alertMsg(f, L('Conexiunea a eșuat. Verifică internetul și încearcă din nou.', 'The connection failed. Check your internet connection and try again.')); });
    });
  }
  function alertMsg(where, msg) {
    var a = $('.alert[data-js]', where.parentNode) || document.createElement('div');
    a.className = 'alert alert--err'; a.setAttribute('role', 'alert'); a.setAttribute('data-js', '1'); a.textContent = msg;
    where.parentNode.insertBefore(a, where);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!stepValid(cur)) { return; }
    btnSubmit.disabled = true;
    post(form.action, new FormData(form)).then(function (d) {
      btnSubmit.disabled = false;
      if (d.ok && d.html) {
        form.hidden = true; prog.hidden = true;
        root.classList.add('is-done');
        $$('[data-step-nav]').forEach(function (li) { li.removeAttribute('aria-current'); li.classList.add('is-done'); });
        renderResult(d.html);
      } else if (d.errors) {
        var keys = Object.keys(d.errors);
        var idx = steps.findIndex(function (s) { return keys.some(function (k) { return k.indexOf('q_') === 0 ? !!$('#f-' + k, s) : !!$('[data-fin="' + k + '"]', s); }); });
        show(idx < 0 ? cur : idx, true); stepValid(idx < 0 ? cur : idx);
      } else { alertMsg(form, d.message || L('Nu am putut calcula rezultatul. Încearcă din nou.', 'We could not calculate the result. Please try again.')); }
    }).catch(function () { btnSubmit.disabled = false; alertMsg(form, L('Conexiunea a eșuat. Răspunsurile tale sunt păstrate; încearcă din nou.', 'The connection failed. Your answers are kept; please try again.')); });
  });

  // Rezultat randat de server (fără JS inițial sau după erori)
  var serverResult = $('[data-result]');
  if (serverResult) { animateResult(serverResult.parentNode); }
})();
