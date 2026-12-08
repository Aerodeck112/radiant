// Traseul 14: instrumentele Business Lab (v1.2.0) pe site-ul de test (implicit :8080):
// Maturity Assessment, Business Simulators, Business Benchmark — în română și engleză, cu și fără JavaScript, pe mobil.
// Verifică și că nimic nu se salvează: nicio înregistrare nouă în baza de date, cifrele nu apar în adresa paginii.
const L = require('./lib');

const IDS = ['s1', 's2', 's3', 'p1', 'p2', 'p3', 'k1', 'k2', 'k3', 'q1', 'q2', 'q3', 'o1', 'o2', 'o3', 'd1', 'd2', 'd3'];
// Profil: strategie 4, procese 3, indicatori 1, calitate 3, oameni 2, digital 3 (d3 = „Nu știu”) → media 2,67 → indice 56
const ANS = id => (id === 'd3' ? 'nk' : { s: '4', p: '3', k: '1', q: '3', o: '2', d: '3' }[id[0]]);
const counts = () => ['contacts', 'requests', 'diagnostic_events', 'diagnostic_results', 'audit_log', 'consents'].map(t => L.sql(`SELECT COUNT(*) FROM {p}${t}`)).join(',');

async function maturity(p, path) {
  await p.goto(L.BASE + path);
  for (const id of IDS) await p.check(`input[name="a[${id}]"][value="${ANS(id)}"]`, { force: true });
  await submit(p, '#evaluare button[type=submit]');
}
async function submit(p, sel) { await Promise.all([p.waitForNavigation(), p.click(sel)]); }
async function noOverflow(p) { return p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1); }

(async () => {
  console.log('# 14. Business Lab: Maturity Assessment, Business Simulators, Business Benchmark');
  L.resetRateLimits();
  const before = counts();
  const b = await L.browser();
  const p = await (await b.newContext({ viewport: { width: 1366, height: 900 } })).newPage(); const errs = L.errorsOf(p);

  // Business Lab: cardurile
  await p.goto(L.BASE + '/business-lab');
  const hrefs = await p.locator('.lab-card--live h3 a').evaluateAll(as => as.map(a => a.getAttribute('href')));
  L.check(['/radar', '/business-lab/maturitate', '/business-lab/simulatoare', '/business-lab/benchmark'].every(u => hrefs.includes(u)), 'Business Lab: cele patru carduri trimit la instrumente');

  // ---------- Maturity Assessment ----------
  await p.goto(L.BASE + '/business-lab/maturitate');
  L.check((await p.locator('.q-block').count()) === 18 && (await p.locator('.dx-step').count()) === 6, 'Maturity Assessment: 18 practici în 6 dimensiuni');
  await submit(p, '#evaluare button[type=submit]');
  L.check((await p.locator('.q-block .err').count()) === 18 && /Mai sunt practici fără răspuns/.test(await p.locator('.alert--err').innerText()), 'formularul gol: fiecare practică este marcată');
  await maturity(p, '/business-lab/maturitate');
  L.check(p.url() === L.BASE + '/business-lab/maturitate', 'răspunsurile nu apar în adresa paginii');
  L.check((await p.locator('[data-maturity-index]').innerText()) === '56', 'indicele de maturitate: 56 din 100');
  L.check((await p.locator('[data-weakest]').innerText()) === 'Indicatori de performanță', 'dimensiunea cea mai slabă: Indicatori de performanță');
  L.check(/Alege cinci indicatori/.test(await p.locator('.result-card').innerText()), 'primul pas pentru dimensiunea cea mai slabă');
  L.check(/„Nu știu” la 1 din 18/.test(await p.locator('.result-card').innerText()), '„Nu știu” este semnalat și nu intră în calcul');
  L.check((await p.locator('.maturity-chart polygon.shape').count()) === 1 && (await p.locator('[data-dimensions] li').count()) === 6, 'graficul radar și profilul pe cele 6 dimensiuni');
  L.check((await p.locator('input[name="a[k1]"][value="1"]').isChecked()) && (await p.locator('input[name="a[d3]"][value="nk"]').isChecked()), 'răspunsurile rămân bifate pentru modificare');
  await p.locator('.lab-result').screenshot({ path: L.SHOTS + '/14-maturitate-rezultat.png' }).catch(() => {});
  await maturity(p, '/en/business-lab/maturity');
  const matEn = await p.locator('.lab-result').innerText();
  L.check(/Maturity index/.test(matEn) && /Performance indicators/.test(matEn) && !/[ăâîșț]/i.test(matEn), 'în engleză: rezultatul este în engleză');

  // ---------- Business Simulators ----------
  await p.goto(L.BASE + '/business-lab/simulatoare');
  L.check((await p.locator('.lab-sim form').count()) === 3, 'Business Simulators: trei simulatoare');
  for (const [k, v] of [['revenue', '2.500.000'], ['margin', '35'], ['fixed', '600.000'], ['dp', '5'], ['dq', '-3']]) await p.fill('#f-price-' + k, v);
  await submit(p, '#pret-volum button[type=submit]');
  const pr = await p.locator('[data-sim-result=price]').innerText();
  L.check(/Profitul anual crește cu 95\.000 RON/.test(pr) && /275\.000 RON/.test(pr) && /370\.000 RON/.test(pr), 'preț +5%, volum −3%: profitul crește de la 275.000 la 370.000 RON');
  L.check(/scade cu până la 12,5%/.test(await p.locator('[data-same-volume]').innerText()), 'volumul poate scădea cu 12,5% la același profit');
  L.check(p.url().split('#')[0] === L.BASE + '/business-lab/simulatoare', 'cifrele nu apar în adresa paginii');
  await p.locator('[data-sim-result=price]').screenshot({ path: L.SHOTS + '/14-simulator-pret.png' }).catch(() => {});
  for (const [k, v] of [['revenue', '2.500.000'], ['margin', '35'], ['fixed', '700.000'], ['extra', '70.000']]) await p.fill('#f-breakeven-' + k, v);
  await submit(p, '#prag button[type=submit]');
  L.check((await p.locator('[data-breakeven]').innerText()) === '2.000.000 RON', 'pragul de rentabilitate: 700.000 / 35% = 2.000.000 RON');
  L.check(/venituri în plus de 200\.000 RON pe an/.test(await p.locator('[data-extra-revenue]').innerText()), 'un cost fix nou de 70.000 cere 200.000 RON venituri în plus');
  for (const [k, v] of [['revenue', '2.500.000'], ['receivables', '450.000'], ['target', '45'], ['rate', '8']]) await p.fill('#f-cash-' + k, v);
  await submit(p, '#incasari button[type=submit]');
  L.check((await p.locator('[data-days]').innerText()) === '66 zile' && (await p.locator('[data-freed]').innerText()) === '141.781 RON', 'încasări: 66 de zile acum, 141.781 RON eliberați la 45 de zile');
  for (const [k, v] of [['revenue', '1.000.000'], ['margin', '30'], ['fixed', '100.000'], ['dp', '-40'], ['dq', 'mult']]) await p.fill('#f-price-' + k, v);
  await submit(p, '#pret-volum button[type=submit]');
  L.check((await p.locator('#pret-volum .err').count()) === 2 && (await p.locator('#f-price-dp').getAttribute('aria-invalid')) === 'true' && !(await p.locator('[data-sim-result]').count()), 'valorile greșite sunt marcate, fără rezultat');
  await p.goto(L.BASE + '/en/business-lab/simulators');
  for (const [k, v] of [['revenue', '2,500,000'], ['margin', '35'], ['fixed', '700,000']]) await p.fill('#f-breakeven-' + k, v);
  await p.check('#prag input[name=currency][value=EUR]', { force: true });
  await submit(p, '#prag button[type=submit]');
  L.check((await p.locator('[data-breakeven]').innerText()) === '2,000,000 EUR' && /Break-even point/.test(await p.locator('[data-sim-result]').innerText()), 'în engleză: format englezesc și moneda aleasă (EUR)');

  // ---------- Business Benchmark ----------
  await p.goto(L.BASE + '/business-lab/benchmark');
  L.check((await p.locator('#f-sector option').count()) > 70 && /Eurostat/.test(await p.locator('[data-source]').innerText()), 'Business Benchmark: peste 70 de activități CAEN și sursa Eurostat afișată');
  await submit(p, '#comparatie button[type=submit]');
  L.check((await p.locator('#comparatie .err').count()) === 3, 'formularul gol: activitatea, persoanele și cifra de afaceri sunt cerute');
  await p.selectOption('#f-sector', 'C25'); await p.fill('#f-persons', '35'); await p.fill('#f-turnover', '12.000.000');
  await p.fill('#f-personnel', '2.600.000'); await p.fill('#f-ebitda', '1.500.000');
  await submit(p, '#comparatie button[type=submit]');
  L.check(p.url() === L.BASE + '/business-lab/benchmark', 'cifrele nu apar în adresa paginii');
  L.check(/25 · Industria construcțiilor metalice.*20–49 persoane.*2024/.test(await p.locator('[data-group]').innerText()), 'grupul de comparație: diviziunea 25, 20–49 persoane, 2024');
  L.check((await p.locator('.bm-row [data-firm]').count()) === 4, 'toate cele patru indicatori sunt comparați');
  L.check((await p.locator('[data-indicator=turn_emp] [data-firm]').innerText()) === '342.900 RON', 'cifra de afaceri pe persoană: 12.000.000 / 35 = 342.900 RON');
  L.check((await p.locator('[data-indicator=gor] [data-firm]').innerText()) === '12,5%', 'rata excedentului: 1.500.000 / 12.000.000 = 12,5%');
  await p.locator('.lab-result').screenshot({ path: L.SHOTS + '/14-benchmark-rezultat.png' }).catch(() => {});
  await p.selectOption('#f-sector', 'M70'); await p.fill('#f-persons', '12'); await p.fill('#f-turnover', '1.500.000');
  await p.fill('#f-personnel', '600.000'); await p.fill('#f-ebitda', '250.000');
  await submit(p, '#comparatie button[type=submit]');
  L.check(/Eurostat nu publică valoarea.*toate mărimile/.test(await p.locator('[data-indicator=gor]').innerText()), 'valoare confidențială: comparația cu toate mărimile este spusă explicit');
  await p.goto(L.BASE + '/en/business-lab/benchmark');
  await p.selectOption('#f-sector', 'J62'); await p.fill('#f-persons', '4'); await p.fill('#f-turnover', '800,000');
  await p.check('input[name=currency][value=EUR]', { force: true });
  await submit(p, '#comparatie button[type=submit]');
  const bmEn = await p.locator('.lab-result').innerText();
  L.check(/Computer programming/.test(bmEn) && /Enter EBITDA to see this indicator/.test(bmEn) && (await p.locator('[data-indicator=turn_emp] [data-firm]').innerText()) === '200,000 EUR', 'în engleză: denumirea Eurostat a sectorului, indicatorii opționali explicați');

  // ---------- Fără JavaScript ----------
  // Fără JavaScript, derularea lină (scroll-behavior: smooth) lasă butonul în mișcare cât îl caută Playwright;
  // cu „mișcare redusă” site-ul derulează instant (ca pentru vizitatorii care au cerut asta).
  const nj = await (await b.newContext({ javaScriptEnabled: false, reducedMotion: 'reduce' })).newPage();
  await maturity(nj, '/business-lab/maturitate');
  L.check((await nj.locator('[data-maturity-index]').innerText()) === '56', 'fără JavaScript: evaluarea maturității funcționează');
  await nj.goto(L.BASE + '/business-lab/simulatoare');
  for (const [k, v] of [['revenue', '2.500.000'], ['margin', '35'], ['fixed', '700.000']]) await nj.fill('#f-breakeven-' + k, v);
  await submit(nj, '#prag button[type=submit]');
  L.check((await nj.locator('[data-breakeven]').innerText()) === '2.000.000 RON', 'fără JavaScript: simulatoarele funcționează');

  // ---------- Mobil ----------
  const m = await (await b.newContext({ ...L.devices['iPhone 13'] })).newPage(); const merr = L.errorsOf(m);
  await maturity(m, '/business-lab/maturitate');
  L.check(await noOverflow(m), 'mobil: rezultatul evaluării fără derulare orizontală');
  await m.goto(L.BASE + '/business-lab/simulatoare');
  for (const [k, v] of [['revenue', '2.500.000'], ['margin', '35'], ['fixed', '600.000'], ['dp', '5'], ['dq', '-3']]) await m.fill('#f-price-' + k, v);
  await submit(m, '#pret-volum button[type=submit]');
  L.check(await noOverflow(m), 'mobil: tabelul simulatorului se afișează pe rânduri, fără derulare orizontală');
  await m.locator('[data-sim-result=price]').screenshot({ path: L.SHOTS + '/14-simulator-pret-mobil.png' }).catch(() => {});
  await m.goto(L.BASE + '/business-lab/benchmark');
  await m.selectOption('#f-sector', 'C25'); await m.fill('#f-persons', '35'); await m.fill('#f-turnover', '12.000.000');
  await submit(m, '#comparatie button[type=submit]');
  L.check(await noOverflow(m), 'mobil: comparația cu sectorul fără derulare orizontală');

  // ---------- Nimic salvat, sitemap, regula numelui ----------
  L.check(counts() === before, 'nimic nu se salvează: contacte, solicitări, rezultate, jurnal și acorduri neschimbate');
  const sm = await (await p.goto(L.BASE + '/sitemap.xml')).text();
  L.check(['/business-lab/maturitate', '/en/business-lab/maturity', '/business-lab/simulatoare', '/en/business-lab/simulators', '/business-lab/benchmark', '/en/business-lab/benchmark'].every(u => sm.includes(L.BASE + u + '<')), 'sitemap-ul conține instrumentele, în ambele limbi');
  await p.goto(L.BASE + '/en/business-lab/maturity');
  L.check((await p.getAttribute('link[hreflang=ro]', 'href')).endsWith('/business-lab/maturitate') && (await p.getAttribute('.lang-switch', 'href')).endsWith('/business-lab/maturitate'), 'hreflang și comutatorul de limbă leagă variantele RO / EN');
  const scan = await L.pagesWithPersonName(p, []);
  L.check(scan.bad.length === 0, `numele unei persoane nu apare pe site (${scan.checked} pagini RO/EN, inclusiv instrumentele)` + (scan.bad.length ? ': ' + scan.bad.join(', ') : ''));
  const jsErr = errs.concat(merr);
  L.check(jsErr.length === 0, 'fără erori JavaScript' + (jsErr.length ? ': ' + jsErr.join(' | ') : ''));
  await b.close(); L.summary('traseul 14');
})().catch(e => { console.error(e); process.exit(1); });
