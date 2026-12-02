/* E-mail marketing: numărarea live a destinatarilor eligibili pentru segmente și campanii. */
(function () {
  'use strict';
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function live(form, url, out, note) {
    var timer = null, seq = 0;
    function run() {
      var fd = new FormData(form), qs = [];
      fd.forEach(function (v, k) {
        if (k !== '_csrf' && k !== 'action' && k !== 'body_html' && typeof v === 'string') { qs.push(encodeURIComponent(k) + '=' + encodeURIComponent(v)); }
      });
      var my = ++seq;
      out.classList.add('is-loading');
      fetch(url + '&' + qs.join('&'), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (my !== seq || !d) { return; }
          out.classList.remove('is-loading');
          out.textContent = d.empty ? '—' : String(d.count);
          out.classList.remove('bump'); void out.offsetWidth; out.classList.add('bump');
          if (note) { note.textContent = d.empty ? 'Bifează cel puțin o regulă.' : 'Abonați confirmați, fără dezabonare, care corespund regulilor.'; }
        })
        .catch(function () { out.classList.remove('is-loading'); });
    }
    form.addEventListener('change', function () { clearTimeout(timer); timer = setTimeout(run, 150); });
    form.addEventListener('input', function (e) { if (e.target.name === 'industries') { clearTimeout(timer); timer = setTimeout(run, 400); } });
  }
  $$('form[data-segment-form]').forEach(function (f) { live(f, f.getAttribute('data-count-url'), f.querySelector('[data-seg-count]'), f.querySelector('[data-seg-note]')); });
  $$('form[data-campaign-form]').forEach(function (f) { var o = f.querySelector('[data-aud-count]'); if (o) { live(f, f.getAttribute('data-count-url'), o, null); } });
})();
