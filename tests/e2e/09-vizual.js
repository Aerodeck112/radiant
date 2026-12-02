// Traseul 9: verificare vizuală la 360, 390, 768 și 1440 px — pagini publice, formular, diagnostic, tabele CRM.
// Pentru fiecare lățime: status 200, fără derulare orizontală, fără erori JS, captură în docs/screenshots/e2e/vizual/.
const L = require('./lib');
const fs = require('fs');
const WIDTHS = [360, 390, 768, 1440];
const PUBLIC = ['/', '/servicii', '/programe', '/cum-lucram', '/despre', '/resurse', '/contact', '/solicita-oferta', '/radar', '/instrumente/fisa-urmarire-oferte', '/abonare', '/confidentialitate'];
const ADMIN = ['/admin', '/admin/solicitari', '/admin/contacte', '/admin/marketing', '/admin/continut', '/admin/acasa', '/admin/diagnostic', '/admin/setari', '/admin/stare-sistem', '/admin/utilizatori', '/admin/actualizari'];
(async () => {
  console.log('# 9. Verificare vizuală la 360 / 390 / 768 / 1440');
  const dir = L.SHOTS + '/vizual'; fs.mkdirSync(dir, { recursive: true });
  const b = await L.browser();
  const u = L.ensureUser('e2e-admin@example.test', 'admin');
  // Câteva date ca tabelele să nu fie goale
  const adminCtx = await b.newContext({ viewport: { width: 1440, height: 900 } });
  const ap = await adminCtx.newPage(); await L.login(ap, u);
  const state = await adminCtx.storageState();
  for (const w of WIDTHS) {
    const ctx = await b.newContext({ viewport: { width: w, height: w < 800 ? 820 : 900 }, storageState: state });
    const p = await ctx.newPage(); const errs = L.errorsOf(p);
    for (const path of [...PUBLIC, ...ADMIN]) {
      const r = await p.goto(L.BASE + path, { waitUntil: 'networkidle' });
      // Derulare treptată ca animațiile de apariție să se declanșeze
      await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } window.scrollTo(0, 0); });
      await p.waitForTimeout(700);
      const sw = await p.evaluate(() => document.documentElement.scrollWidth);
      const ok = r.status() === 200 && sw <= w;
      L.check(ok, `${w}px ${path}: status ${r.status()}, lățime conținut ${sw}`);
      const name = (path === '/' ? 'acasa' : path.replace(/^\//, '').replace(/\//g, '-')) + `-${w}.png`;
      if (w === 390 || w === 1440 || !ok) await p.screenshot({ path: `${dir}/${name}`, fullPage: true });
    }
    L.check(errs.length === 0, `${w}px: fără erori JavaScript` + (errs.length ? ': ' + errs.slice(0, 3).join(' | ') : ''));
    await ctx.close();
  }
  await b.close(); L.summary('traseul 9');
})();
