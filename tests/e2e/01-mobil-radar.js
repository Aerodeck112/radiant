// Traseul 1: vizitator pe telefon → manifestul → alegerea din secțiunea „Reflecție” → diagnostic → rezultat util fără e-mail.
const L = require('./lib');
(async () => {
  console.log('# 1. Telefon: primul ecran → Radar → rezultat fără e-mail');
  const b = await L.browser();
  const ctx = await b.newContext({ ...L.devices['iPhone 13'] });
  const p = await ctx.newPage(); const errs = L.errorsOf(p);
  const before = Number(L.sql("SELECT COUNT(*) FROM {p}diagnostic_events WHERE event='completed'"));
  const contactsBefore = Number(L.sql('SELECT COUNT(*) FROM {p}contacts'));
  await p.goto(L.BASE + '/');
  L.check(/People Shape the Future/.test(await p.textContent('h1')), 'primul ecran afișează manifestul (titlul paginii)');
  L.check((await p.locator('main > section').count()) >= 10, 'prima pagină are primul ecran, cele nouă secțiuni numerotate');
  await p.locator('#reflectie').scrollIntoViewIfNeeded();
  await p.click('button[data-choice="vanzari"]');
  const ans = p.locator('#raspuns-vanzari');
  L.check(await ans.isVisible(), 'alegerea „vânzări” afișează observația lângă buton');
  L.check((await p.locator('.symbol--choice').first().getAttribute('data-active')) === 'vanzari', 'raza „vânzări” din simbol se aprinde');
  await ans.locator('a').click();
  await p.waitForURL(/\/radar/);
  L.check(p.url().includes('alegere=vanzari'), 'diagnosticul primește alegerea din secțiunea „Reflecție”');
  // Adresele din prima versiune a site-ului trimit permanent la cele noi
  for (const [from, to] of [['/servicii', '/consultanta'], ['/servicii/business-coaching', '/consultanta/management-strategic'], ['/cum-lucram', '/metodologie'], ['/resurse/delegarea-fara-limite-scrise', '/perspective/delegarea-fara-limite-scrise']]) {
    const r = await p.request.get(L.BASE + from, { maxRedirects: 0 });
    L.check(r.status() === 301 && (r.headers()['location'] || '').endsWith(to), `${from} → 301 → ${to}`);
  }
  const text = await L.runRadar(p, { answers: 'worst', finance: { rev: '1.800.000', prof: '90.000', emp: '9' } });
  L.check(/Ce merită verificat prima dată/.test(text), 'rezultatul apare imediat pe ecran');
  L.check(/vânzările s-ar bloca primele/.test(text), 'rezultatul amintește alegerea din primul ecran');
  L.check(/Marja netă: 5,0%/.test(text), "marja netă calculată corect (90.000 / 1.800.000 = 5,0%)");
  L.check(/200\.000/.test(text), 'cifra de afaceri pe angajat: 200.000');
  const emails = await p.locator('input[type=email]').evaluateAll(els => els.map(e => e.value));
  L.check(emails.every(v => v === ''), 'rezultatul este afișat fără ca vreo adresă de e-mail să fi fost cerută sau completată');
  L.check(Number(L.sql("SELECT COUNT(*) FROM {p}diagnostic_events WHERE event='completed'")) === before + 1, 'se înregistrează un eveniment anonim de finalizare');
  L.check(Number(L.sql('SELECT COUNT(*) FROM {p}contacts')) === contactsBefore, 'niciun contact creat fără acțiunea persoanei');
  const w = await p.evaluate(() => document.documentElement.scrollWidth);
  L.check(w <= 390, 'fără derulare orizontală pe telefon (lățime ' + w + ')');
  await p.screenshot({ path: L.SHOTS + '/01-radar-rezultat-telefon.png', fullPage: true });
  L.check(errs.length === 0, 'fără erori JavaScript' + (errs.length ? ': ' + errs.join(' | ') : ''));
  // Același traseu fără JavaScript (browser vechi, blocare scripturi): formularele clasice trebuie să ajungă la rezultat
  const nj = await (await b.newContext({ ...L.devices['iPhone 13'], javaScriptEnabled: false })).newPage();
  await nj.goto(L.BASE + '/');
  await Promise.all([nj.waitForLoadState('load'), nj.click('button[value="livrare"]')]);
  L.check(await nj.locator('#raspuns-livrare').isVisible(), 'fără JavaScript: alegerea din primul ecran afișează observația');
  await nj.goto(L.BASE + '/radar?alegere=livrare');
  const groups = await nj.locator('form input[type=radio]').evaluateAll(els => [...new Set(els.map(e => e.name))]);
  for (const name of groups) await nj.check(`input[name="${name}"]` + (/_mode$/.test(name) ? '[value="omit"]' : ''), { force: true });
  await L.human(nj);
  await Promise.all([nj.waitForLoadState('load'), nj.locator('[data-submit]').click({ force: true })]);
  L.check(/Ce merită verificat prima dată/.test(await nj.textContent('main')), 'fără JavaScript: Radarul ajunge la rezultat');
  await b.close(); L.summary('traseul 1');
})();
