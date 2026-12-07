// Traseul 9: verificare vizuală la 360, 390, 768 și 1440 px — pagini publice, formular, diagnostic, tabele CRM.
// Pentru fiecare lățime: status 200, fără derulare orizontală, niciun text tăiat în afara ecranului, fără erori JS,
// capturi în docs/screenshots/e2e/vizual/ (toate lățimile pentru paginile-cheie, 390 și 1440 pentru restul).
const L = require('./lib');
const fs = require('fs');
const WIDTHS = [360, 390, 768, 1440];
const KEY = new Set(['/', '/radar', '/solicita-oferta', '/admin/contacte', 'contact', 'rezultat', '/admin/solicitari']);
const PUBLIC = ['/', '/filosofie', '/consultanta', '/consultanta/management-strategic', '/consultanta/resurse-umane', '/metodologie', '/business-lab',
  '/perspective', '/perspective/trei-indicatori-saptamanali', '/programe', '/despre', '/contact', '/solicita-oferta', '/radar',
  '/instrumente/fisa-urmarire-oferte', '/abonare', '/confidentialitate', '/pagina-care-nu-exista'];
(async () => {
  console.log('# 9. Verificare vizuală la 360 / 390 / 768 / 1440');
  const dir = L.SHOTS + '/vizual'; fs.mkdirSync(dir, { recursive: true });
  const cid = L.sql(`SELECT c.id FROM {p}contacts c JOIN {p}requests r ON r.contact_id = c.id ORDER BY c.id DESC LIMIT 1`);
  const did = L.sql(`SELECT id FROM {p}diagnostic_results ORDER BY id DESC LIMIT 1`);
  const ADMIN = ['/admin', '/admin/solicitari', '/admin/contacte', `/admin/contacte/${cid}`, ...(did ? [`/admin/diagnostice/${did}`] : []), '/admin/export',
    '/admin/marketing', '/admin/marketing/campanii/nou', `/admin/marketing/campanii/${L.sql('SELECT id FROM {p}campaigns ORDER BY id DESC LIMIT 1')}`, '/admin/marketing/segmente', '/admin/email-uri', '/admin/continut', '/admin/acasa', '/admin/diagnostic', '/admin/setari', '/admin/stare-sistem', '/admin/utilizatori', '/admin/actualizari', '/admin/audit'];
  const b = await L.browser();
  const ap = await (await b.newContext()).newPage(); await L.login(ap, L.ensureUser('e2e-admin@example.test', 'admin'));
  const state = await ap.context().storageState();
  const settle = async (p) => {
    await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } window.scrollTo(0, 0); });
    await p.waitForTimeout(700);
    // Capturile arată pagina după animațiile de intrare (ex. marca de pe prima pagină), nu la jumătatea lor
    await p.evaluate(() => Promise.race([
      Promise.all(document.getAnimations().filter(a => a.effect && a.effect.getComputedTiming().iterations !== Infinity).map(a => a.finished.catch(() => null))),
      new Promise(r => setTimeout(r, 2500)),
    ]));
  };
  // Elemente cu text care ies din ecran (ar fi tăiate sau ar necesita derulare laterală)
  const outside = (p) => p.evaluate(() => {
    const W = document.documentElement.clientWidth, bad = [];
    for (const el of document.querySelectorAll('h1,h2,h3,p,li,td,th,label,button,a,input,select,textarea,dd,dt,.chip')) {
      const r = el.getBoundingClientRect(), cs = getComputedStyle(el);
      if (!r.width || cs.visibility === 'hidden' || el.closest('[aria-hidden="true"],.sr-only,.skip,dialog:not([open])')) continue;
      if (el.closest('details:not([open])') && !el.closest('summary')) continue;   // conținutul unui <details> închis nu se vede
      // Elementele dintr-o bandă cu derulare orizontală (meniu, tabel lat) sunt în regulă dacă banda însăși încape în ecran
      let sc = el.parentElement;
      while (sc && sc !== document.body && !/(auto|scroll)/.test(getComputedStyle(sc).overflowX)) sc = sc.parentElement;
      if (sc && sc !== document.body) { const q = sc.getBoundingClientRect(); if (q.right <= W + 1 && q.left >= -1) continue; }
      if (r.right > W + 1 || r.left < -1) bad.push(el.tagName.toLowerCase() + (el.className ? '.' + String(el.className).split(' ')[0] : '') + ' ' + Math.round(r.left) + '→' + Math.round(r.right));
    }
    return bad.slice(0, 4);
  });
  // Captura pe toată pagina redimensionează fereastra în Chromium și repornește animațiile de intrare;
  // cu „reducerea mișcării” activă doar pe durata capturii, elementele apar în starea lor finală.
  const shot = async (p, key, name, w, ok) => {
    if (!(KEY.has(key) || w === 390 || w === 1440 || !ok)) return;
    await p.emulateMedia({ reducedMotion: 'reduce' });
    await p.screenshot({ path: `${dir}/${name}-${w}.png`, fullPage: true });
    await p.emulateMedia({ reducedMotion: 'no-preference' });
  };
  for (const w of WIDTHS) {
    const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 820 : 900 }, storageState: state, reducedMotion: 'no-preference' });
    const p = await ctx.newPage(); const errs = L.errorsOf(p);
    const visit = async (path, key = path) => {
      const r = await p.goto(L.BASE + path, { waitUntil: 'networkidle' });
      await settle(p);
      const sw = await p.evaluate(() => document.documentElement.scrollWidth);
      const out = await outside(p);
      const want = path === '/pagina-care-nu-exista' ? 404 : 200;
      const ok = r.status() === want && sw <= w && out.length === 0;
      L.check(ok, `${w}px ${path}: status ${r.status()}, lățime ${sw}` + (out.length ? ', ieșite din ecran: ' + out.join('; ') : ''));
      await shot(p, key, path === '/' ? 'acasa' : path.replace(/^\//, '').replace(/\//g, '-').replace(/\d+$/, 'id'), w, ok);
    };
    for (const path of PUBLIC) await visit(path);
    // Diagnosticul complet, cu cifre, până la rezultat
    await p.goto(L.BASE + '/radar');
    await L.runRadar(p, { answers: 'worst', finance: { rev: '2.400.000', prof: '-120.000', emp: '14' } });
    await settle(p);
    const sw = await p.evaluate(() => document.documentElement.scrollWidth), out = await outside(p);
    L.check(sw <= w && out.length === 0 && /Ce merită verificat/.test(await p.textContent('main')), `${w}px rezultatul Radarului: lățime ${sw}` + (out.length ? ', ieșite: ' + out.join('; ') : ''));
    await shot(p, 'rezultat', 'radar-rezultat', w, true);
    for (const path of ADMIN) await visit(path, path.startsWith('/admin/contacte/') ? 'contact' : path);
    L.check(errs.length === 0, `${w}px: fără erori JavaScript` + (errs.length ? ': ' + errs.slice(0, 3).join(' | ') : ''));
    await ctx.close();
  }
  await b.close(); L.summary('traseul 9');
})();
