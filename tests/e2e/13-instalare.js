// Traseul 13: instalare curată a versiunii curente (VERSION) din arhiva de livrat (ca prin cPanel) → site în română și engleză,
// Radarul și instrumentele Business Lab în ambele limbi, fila English în administrare, modul de mentenanță.
// Rulează pe găzduirea de test care imită cPanel (implicit :8081). ATENȚIE: șterge instalarea și baza de date de test.
process.env.BASE = process.env.BASE || 'http://127.0.0.1:8081';
process.env.DB = process.env.DB || 'radiantc_site';
const HOME = process.env.CP_HOME || '/srv/cp/home/radiantc';
process.env.SITE_ROOT = HOME + '/public_html';
const L = require('./lib');
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const REPO = path.resolve(__dirname, '..', '..');
const VERSION = fs.readFileSync(REPO + '/VERSION', 'utf8').trim();
const INSTALL_ZIP = REPO + `/releases/radiant-consulting-install-v${VERSION}.zip`;
const DBUSER = 'radiantc_user', DBPASS = 'ZipTest-Pass-2026';
const ADMIN = { email: 'admin@example.test', pass: 'Cafea-cu-lapte-la-7-dimineata' };
const ver = () => fs.readFileSync(L.SITE_ROOT + '/app/version.php', 'utf8').match(/'([\d.]+)'/)[1];

(async () => {
  console.log(`# 13. Instalare curată a versiunii ${VERSION}`);
  for (const d of fs.readdirSync(HOME)) fs.rmSync(path.join(HOME, d), { recursive: true, force: true });
  fs.mkdirSync(L.SITE_ROOT);
  execFileSync('mysql', ['-e', `DROP DATABASE IF EXISTS ${L.DB}; CREATE DATABASE ${L.DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS '${DBUSER}'@'localhost' IDENTIFIED BY '${DBPASS}'; GRANT ALL PRIVILEGES ON ${L.DB}.* TO '${DBUSER}'@'localhost';`]);
  const list = execFileSync('unzip', ['-Z1', INSTALL_ZIP], { encoding: 'utf8' });
  L.check(!/update-signing\.key|(^|\/)keys\/|\.env\b|(^|\/)tests\/|install-code\.php|(^|\/)config\.php$/m.test(list), 'arhiva nu conține cheia privată, teste, coduri sau configurații');
  L.check(/^index\.php$/m.test(list) && /^\.htaccess$/m.test(list) && /^app\/lang\/en\.php$/m.test(list), 'arhiva are index.php și .htaccess la rădăcină și traducerile');
  execFileSync('unzip', ['-q', INSTALL_ZIP, '-d', L.SITE_ROOT]);
  execFileSync('chown', ['-R', 'www-data:www-data', HOME]);
  try { execFileSync('apachectl', ['-k', 'graceful'], { stdio: 'ignore' }); } catch { /* opcache se revalidează oricum în 2 s */ }
  await new Promise(r => setTimeout(r, 3000));
  L.check(ver() === VERSION, `versiunea din arhivă este ${VERSION}`);

  const b = await L.browser(); const p = await (await b.newContext()).newPage(); const errs = L.errorsOf(p);
  await p.goto(L.BASE + '/install/');
  L.check((await p.locator('tr.fail').count()) === 0, 'verificarea serverului: toate cerințele sunt îndeplinite');
  const code = fs.readFileSync(L.SITE_ROOT + '/app/install-code.php', 'utf8').match(/[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}/)[0];
  await p.fill('#install_code', code);
  await p.fill('#db_name', L.DB); await p.fill('#db_user', DBUSER); await p.fill('#db_pass', DBPASS);
  await p.fill('#admin_name', 'Administrator Test'); await p.fill('#admin_email', ADMIN.email);
  await p.fill('#admin_pass', ADMIN.pass); await p.fill('#admin_pass2', ADMIN.pass);
  await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('form button[type=submit]')]);
  L.check(/Instalarea s-a încheiat/.test(await p.textContent('body')), 'instalarea se încheie cu succes');
  L.check(!fs.existsSync(L.SITE_ROOT + '/app/install-code.php') && (await p.goto(L.BASE + '/install/')).status() === 403, 'codul de instalare este șters și instalatorul blocat');
  L.check(L.sql("SELECT GROUP_CONCAT(id ORDER BY id) FROM {p}migrations") === '0001_initial,0003_bilingv,0004_business_lab', 'migrațiile 0001, 0003 și 0004 sunt înregistrate');

  // Site-ul în ambele limbi
  const pub = await (await b.newContext()).newPage(); const perr = L.errorsOf(pub);
  for (const [ro, en] of [['/', '/en/'], ['/consultanta', '/en/consulting'], ['/filosofie', '/en/philosophy'], ['/radar', '/en/radar'], ['/contact', '/en/contact']]) {
    const a = await pub.goto(L.BASE + ro); const ra = a.status();
    const c = await pub.goto(L.BASE + en);
    L.check(ra === 200 && c.status() === 200 && (await pub.getAttribute('html', 'lang')) === 'en', `${ro} și ${en} răspund 200`);
  }
  await pub.goto(L.BASE + '/en/');
  L.check(!/[ăâîșț]/i.test((await pub.locator('main').innerText()).replace(/Radiant/g, '')), 'prima pagină în engleză nu conține text în română');
  L.check(L.sql("SELECT JSON_CONTAINS_PATH(definition, 'one', '$.en') FROM {p}diagnostic_versions WHERE status = 'published'") === '1', 'Radarul publicat are textele în engleză');
  await pub.goto(L.BASE + '/en/radar');
  const txt = await L.runRadar(pub, { answers: 1, finance: { rev: '3,000,000', prof: '240,000', emp: '20' } });
  L.check(/What is worth checking first/i.test(txt) && /Net margin: 8(\.0)?%/.test(txt), 'Radarul în engleză dă rezultatul în engleză');
  await pub.evaluate(() => sessionStorage.clear());
  await pub.goto(L.BASE + '/radar');
  const txtRo = await L.runRadar(pub, { answers: 1, finance: { rev: '3.000.000', prof: '240.000', emp: '20' } });
  L.check(/Marja netă: 8(,0)?%/.test(txtRo), 'Radarul în română dă rezultatul în română');

  // Business Lab: cardurile, instrumentele, sitemap-ul
  await pub.goto(L.BASE + '/business-lab');
  L.check((await pub.locator('.lab-card--live').count()) === 4 && !/În dezvoltare/.test(await pub.locator('.lab-tools').innerText()), 'Business Lab: toate cele patru carduri sunt disponibile');
  const sm = await (await pub.goto(L.BASE + '/sitemap.xml')).text();
  L.check(['/business-lab/maturitate', '/en/business-lab/maturity', '/business-lab/simulatoare', '/en/business-lab/simulators', '/business-lab/benchmark', '/en/business-lab/benchmark'].every(u => sm.includes(L.BASE + u + '<')), 'sitemap-ul conține instrumentele, în ambele limbi');
  await pub.goto(L.BASE + '/en/business-lab/benchmark');
  await pub.selectOption('#f-sector', 'J62'); await pub.fill('#f-persons', '4'); await pub.fill('#f-turnover', '800,000'); await pub.check('input[name=currency][value=EUR]', { force: true });
  await Promise.all([pub.waitForNavigation(), pub.click('#comparatie button[type=submit]')]);
  L.check(/Your company/.test(await pub.locator('.bm-row[data-indicator=turn_emp]').innerText()) && (await pub.locator('[data-indicator=turn_emp] [data-firm]').innerText()) === '200,000 EUR', 'Business Benchmark în engleză: 800.000 EUR / 4 persoane = 200.000 EUR pe persoană');

  const scan = await L.pagesWithPersonName(pub, ['/radar', '/en/radar', '/business-lab/maturitate', '/en/business-lab/maturity', '/business-lab/simulatoare', '/en/business-lab/simulators', '/business-lab/benchmark', '/en/business-lab/benchmark']);
  L.check(scan.bad.length === 0, `numele unei persoane nu apare pe site (${scan.checked} pagini RO/EN)` + (scan.bad.length ? ': ' + scan.bad.join(', ') : ''));
  // Administrarea
  await p.goto(L.BASE + '/admin/autentificare');
  await p.fill('#f-email', ADMIN.email); await p.fill('#f-password', ADMIN.pass);
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  const secret = (await p.textContent('#totp-secret')).replace(/\s+/g, '');
  await p.fill('#f-code', L.totp(secret));
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  await Promise.all([p.waitForNavigation(), p.click('a:has-text("Le-am salvat")')]);
  await p.goto(L.BASE + '/admin/actualizari');
  L.check((await p.locator('[data-version]').innerText()) === VERSION, `pagina Actualizări arată versiunea ${VERSION}`);
  const id = L.sql("SELECT id FROM {p}diagnostic_versions WHERE status = 'published'");
  L.check((await p.goto(L.BASE + '/admin/diagnostic/' + id + '?limba=en')).status() === 200 && (await p.locator('.lang-tabs').count()) === 1, 'editorul Radarului are fila English');
  L.check((await p.goto(L.BASE + '/admin/acasa?limba=en')).status() === 200, 'editorul primei pagini are fila English');
  await p.goto(L.BASE + '/admin');
  L.check(/Traducerile în engleză .* trebuie verificate/.test(await p.locator('main').innerText()), 'panoul anunță traducerile de verificat');
  await p.goto(L.BASE + '/admin/mentenanta');
  await p.click('button[value=on]');
  await Promise.all([p.waitForNavigation(), p.click('dialog.confirm [data-yes]')]);
  const m = await pub.goto(L.BASE + '/');
  L.check(m.status() === 503, 'modul de mentenanță pornește din administrare');
  await p.goto(L.BASE + '/admin/mentenanta');
  await Promise.all([p.waitForNavigation(), p.click('button[value=off]')]);
  L.check((await pub.goto(L.BASE + '/')).status() === 200, 'și se oprește');
  const jsErr = errs.concat(perr).filter(e => !/status of 503/.test(e));
  L.check(jsErr.length === 0, 'fără erori JavaScript' + (jsErr.length ? ': ' + jsErr.join(' | ') : ''));
  await b.close(); L.summary('traseul 13');
})().catch(e => { console.error(e); process.exit(1); });
