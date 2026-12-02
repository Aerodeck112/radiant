(function () {
  var row = document.getElementById('rewrite-row');
  if (row) {
    var st = document.getElementById('rewrite-state');
    var set = function (ok) {
      row.className = ok ? 'ok' : 'fail';
      st.textContent = ok ? 'în regulă' : 'nu funcționează';
      if (!ok) { row.cells[2].textContent = 'Verifică dacă fișierul .htaccess a fost extras în directorul site-ului (File Manager → Settings → Show Hidden Files).'; }
    };
    fetch(row.getAttribute('data-url'), { cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) { set(!!(j && j.rewrite)); })
      .catch(function () { set(false); });
  }
  var s = document.getElementById('summary');
  if (s) { s.focus(); }
})();
