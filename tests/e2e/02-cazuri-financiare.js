// Traseul 2: firmă cu pierdere, zero angajați sau cifre omise → rezultat coerent, fără calcule invalide.
const L = require('./lib');
const BAD = /NaN|Infinity|INF|undefined|null|-0%|\b\d{4,}%/;
(async () => {
  console.log('# 2. Pierdere / zero angajați / cifre omise');
  const b = await L.browser();
  const cases = [
    ['pierdere', { rev: '2.400.000', prof: '-150.000', emp: '14' }, [/Marja netă: -6,3%/, /pierdere/]],
    ['zero angajați', { rev: '350.000', prof: '40.000', emp: '0' }, [/Marja netă: 11,4%/, /pe angajat nu se aplică: firma nu a avut angajați/]],
    ['toate omise', null, [/Ai ales să omiți cifrele financiare, așa că nu am calculat indicatori/]],
    ['profit mai mare decât cifra de afaceri', { rev: '100.000', prof: '500.000', emp: '3' }, [/profitul indicat depășește cifra de afaceri/]],
    ['cifra de afaceri zero', { rev: '0', prof: '0', emp: '2' }, [/cifra de afaceri indicată este zero/]],
  ];
  for (const [name, fin, expect] of cases) {
    const ctx = await b.newContext({ viewport: { width: 1440, height: 900 } });
    const p = await ctx.newPage(); const errs = L.errorsOf(p);
    await p.goto(L.BASE + '/radar');
    const text = await L.runRadar(p, { answers: 1, finance: fin });
    for (const re of expect) L.check(re.test(text), `${name}: conține ${re}`);
    L.check(!BAD.test(text), `${name}: fără valori invalide (NaN, Infinity, procente absurde)`);
    L.check(errs.length === 0, `${name}: fără erori JavaScript`);
    if (name === 'pierdere') await p.locator('[data-result]').screenshot({ path: L.SHOTS + '/02-rezultat-pierdere.png' });
    await ctx.close();
  }
  // „Nu știu” la toate întrebările
  const ctx = await b.newContext(); const p = await ctx.newPage();
  await p.goto(L.BASE + '/radar');
  const text = await L.runRadar(p, { answers: 'unknown', finance: null });
  L.check(/Nu știu|nu știu/.test(text), 'toate „Nu știu”: rezultatul explică lipsa informațiilor');
  L.check(!BAD.test(text), 'toate „Nu știu”: fără valori invalide');
  await b.close(); L.summary('traseul 2');
})();
