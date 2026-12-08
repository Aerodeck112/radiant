// Traseul 12: site instalat cu o versiune deja livrată (1.0.0 sau 1.1.0) → date reale → actualizarea semnată la versiunea
// curentă (VERSION) din administrare. Verifică: migrațiile 0003 și 0004, conținutul editat păstrat, varianta în engleză,
// Radarul în engleză, instrumentele Business Lab, modul de mentenanță.
//
//   BASE_ZIP   arhiva de instalare de la care se pornește (implicit: 1.0.0 cu prima pagină v2, construită din 86203be;
//              .packages/install-1.1.0.zip = arhiva 1.1.0 livrată)
//   WITH_101=1 aplică întâi actualizarea de test 1.0.1 (cazul în care clientul a instalat-o)
//   PRE_V2=1   arhiva este dinaintea primei pagini v2 (prima pagină e înlocuită, cea veche rămâne în istoric)
//
// Pachetele de pornire se construiesc cu tools/build.php din commiturile livrate (vezi tests/e2e/pregatire-pachete.sh).
// Rulează pe găzduirea de test care imită cPanel (implicit :8081). ATENȚIE: șterge instalarea și baza de date de test.
process.env.BASE = process.env.BASE || 'http://127.0.0.1:8081';
process.env.DB = process.env.DB || 'radiantc_site';
const HOME = process.env.CP_HOME || '/srv/cp/home/radiantc';
process.env.SITE_ROOT = HOME + '/public_html';
const L = require('./lib');
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const REPO = path.resolve(__dirname, '..', '..');
const PK = path.join(__dirname, '.packages');
const BASE_ZIP = process.env.BASE_ZIP || PK + '/install-1.0.0-86203be.zip';
const PRE_V2 = process.env.PRE_V2 === '1';
const WITH_101 = process.env.WITH_101 === '1';
const UPDATE_101 = PK + '/update-1.0.1.zip';
const VERSION = fs.readFileSync(REPO + '/VERSION', 'utf8').trim();
const UPDATE = REPO + `/releases/radiant-consulting-update-v${VERSION}.zip`;
const DBUSER = 'radiantc_user', DBPASS = 'ZipTest-Pass-2026';
const ADMIN = { email: 'admin@example.test', pass: 'Cafea-cu-lapte-la-7-dimineata' };
const ver = () => fs.readFileSync(L.SITE_ROOT + '/app/version.php', 'utf8').match(/'([\d.]+)'/)[1];
const label = path.basename(BASE_ZIP, '.zip') + (WITH_101 ? ' + 1.0.1' : '');

async function applyUpdate(p, zip) {
  await p.goto(L.BASE + '/admin/actualizari');
  await p.setInputFiles('#f-package', zip);
  await Promise.all([p.waitForNavigation(), p.click('form[data-upload] button[type=submit]')]);
  if (!(await p.locator('#verificare').count())) return (await p.locator('.adm-flash').allInnerTexts()).join(' ');
  await p.check('input[name=confirm_backup]');
  await p.click('form[data-apply] button[type=submit]');
  await p.waitForSelector('dialog.confirm');
  await Promise.all([p.waitForNavigation({ timeout: 180000 }), p.click('dialog.confirm [data-yes]')]);
  return (await p.locator('.adm-flash').allInnerTexts()).join(' ') + ' ' + (await p.locator('#rezultat').innerText().catch(() => ''));
}

(async () => {
  console.log(`# 12. Actualizarea ${VERSION} pornind de la ${label}`);
  // 0. Găzduire goală și instalarea versiunii livrate
  for (const d of fs.readdirSync(HOME)) fs.rmSync(path.join(HOME, d), { recursive: true, force: true });
  fs.mkdirSync(L.SITE_ROOT);
  execFileSync('mysql', ['-e', `DROP DATABASE IF EXISTS ${L.DB}; CREATE DATABASE ${L.DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS '${DBUSER}'@'localhost' IDENTIFIED BY '${DBPASS}'; GRANT ALL PRIVILEGES ON ${L.DB}.* TO '${DBUSER}'@'localhost';`]);
  execFileSync('unzip', ['-q', BASE_ZIP, '-d', L.SITE_ROOT]);
  execFileSync('chown', ['-R', 'www-data:www-data', HOME]);
  // Mediul de test: opcache din Apache revalidează fișierele la 2 s; o instalare făcută imediat după rularea precedentă
  // ar putea folosi încă fișierele compilate ale versiunii noi (la client, actualizarea golește opcache).
  try { execFileSync('apachectl', ['-k', 'graceful'], { stdio: 'ignore' }); } catch { /* fără acces la Apache: rămâne așteptarea */ }
  await new Promise(r => setTimeout(r, 3000));
  const b = await L.browser(); const ctx = await b.newContext(); const p = await ctx.newPage(); const errs = L.errorsOf(p);
  await p.goto(L.BASE + '/install/');
  const code = fs.readFileSync(L.SITE_ROOT + '/app/install-code.php', 'utf8').match(/[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}/)[0];
  await p.fill('#install_code', code);
  await p.fill('#db_name', L.DB); await p.fill('#db_user', DBUSER); await p.fill('#db_pass', DBPASS);
  await p.fill('#admin_name', 'Administrator Test'); await p.fill('#admin_email', ADMIN.email);
  await p.fill('#admin_pass', ADMIN.pass); await p.fill('#admin_pass2', ADMIN.pass);
  await Promise.all([p.waitForNavigation({ timeout: 60000 }), p.click('form button[type=submit]')]);
  const instBody = await p.textContent('body');
  const baseVer = ver();
  L.check(/Instalarea s-a încheiat/.test(instBody) && /^1\.(0\.0|1\.0)$/.test(baseVer), `versiunea ${baseVer} livrată se instalează` + (/Instalarea s-a încheiat/.test(instBody) ? '' : ': ' + instBody.replace(/\s+/g, ' ').slice(0, 400)));
  await p.goto(L.BASE + '/admin/autentificare');
  await p.fill('#f-email', ADMIN.email); await p.fill('#f-password', ADMIN.pass);
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  const secret = (await p.textContent('#totp-secret')).replace(/\s+/g, '');
  await p.fill('#f-code', L.totp(secret));
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  await Promise.all([p.waitForNavigation(), p.click('a:has-text("Le-am salvat")')]);

  // 1. Date ca la client: prima pagină editată, un contact, o pagină de conținut editată, setări proprii
  const t = Date.now(), heroText = `Text al clientului înainte de actualizare ${t}.`;
  await p.goto(L.BASE + '/admin/acasa');
  await p.fill('#f-hero-text', heroText);
  await Promise.all([p.waitForNavigation(), p.click('button[value=publish]')]);
  const homeNow = L.sql("SELECT value FROM {p}settings WHERE name = 'home'");
  L.check(homeNow.includes(heroText), 'textul primei pagini este editat și publicat înainte de actualizare' + (homeNow.includes(heroText) ? '' : ': ' + p.url() + ' ' + (await p.locator('.adm-flash, .field-error, .err').allInnerTexts()).join(' / ').slice(0, 300)));
  const cEmail = `client-${t}@example.test`;
  await p.goto(L.BASE + '/admin/contacte/nou');
  await p.fill('#f-name', 'Client Păstrat'); await p.fill('#f-company', 'Firma Păstrată SRL'); await p.fill('#f-email', cEmail);
  await Promise.all([p.waitForURL(/contacte\/\d+/), p.click('main form button[type=submit]')]);
  const cid = p.url().match(/contacte\/(\d+)/)[1];
  const contactPage = L.sql("SELECT id FROM {p}pages WHERE system_key = 'contact'");
  const contactMarker = `Program editat de client ${t}`;
  L.sql(`UPDATE {p}pages SET published_json = JSON_SET(published_json, '$.intro', '${contactMarker}'), draft_json = JSON_SET(draft_json, '$.intro', '${contactMarker}'), updated_by = 1 WHERE id = ${contactPage}`);
  // Nota Business Lab editată de client (în engleză): trebuie să rămână; cardurile primesc totuși adresele instrumentelor.
  const labNote = `Notă Business Lab a clientului ${t}`;
  if (!PRE_V2) L.sql(`UPDATE {p}settings SET value = JSON_SET(value, '$.lab.note', '${labNote}') WHERE name = '${baseVer === '1.0.0' ? 'home' : 'home_en'}'`);
  const before = { users: L.sql('SELECT COUNT(*) FROM {p}users'), contacts: L.sql('SELECT COUNT(*) FROM {p}contacts'),
    config: fs.readFileSync(HOME + '/radiant_data_127_0_0_1/config.php', 'utf8'), radarVersions: L.sql('SELECT COUNT(*) FROM {p}diagnostic_versions') };

  if (WITH_101) {
    const out = await applyUpdate(p, UPDATE_101);
    L.check(/reușit/.test(out) && ver() === '1.0.1', 'actualizarea de test 1.0.1 aplicată întâi');
  }

  // 2. Actualizarea din Administrare → Actualizări
  const out = await applyUpdate(p, UPDATE);
  L.check(/reușit/.test(out) && ver() === VERSION, `actualizarea la ${VERSION} a reușit` + (/reușit/.test(out) ? '' : ': ' + out.slice(0, 300)));
  L.check((await p.locator('[data-release-notes]').innerText()).includes(VERSION), `noutățile versiunii ${VERSION} sunt afișate`);
  L.check(L.sql("SELECT GROUP_CONCAT(id ORDER BY id) FROM {p}migrations WHERE id IN ('0003_bilingv', '0004_business_lab')") === '0003_bilingv,0004_business_lab', 'migrațiile 0003_bilingv și 0004_business_lab au rulat');
  L.check(L.sql("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('slug_en', 'lang') AND TABLE_NAME IN ('rac_pages', 'rac_contacts')") === '2', 'coloanele noi pages.slug_en și contacts.lang există');
  L.check(L.sql("SELECT status FROM {p}update_history ORDER BY id DESC LIMIT 1") === 'success', 'istoricul actualizărilor notează succesul');
  L.check(!fs.existsSync(L.SITE_ROOT + '/assets/img/favicon.svg') && fs.existsSync(L.SITE_ROOT + '/assets/img/logo-radiant.webp'), 'fișierele vechi au fost eliminate, cele noi copiate');

  // 3. Datele clientului sunt păstrate
  const pub = await (await b.newContext()).newPage(); const perr = L.errorsOf(pub);
  if (PRE_V2) {
    L.check(L.sql("SELECT value FROM {p}settings WHERE name = 'home_history'").includes(heroText), 'prima pagină veche (editată) este păstrată în istoricul primei pagini');
    L.check(L.sql("SELECT COUNT(*) FROM {p}pages WHERE system_key = 'philosophy'") === '1', 'site instalat înainte de v2: pagina Filosofie a fost adăugată');
  } else {
    await pub.goto(L.BASE + '/');
    L.check((await pub.textContent('body')).includes(heroText), 'textul editat pe prima pagină este păstrat');
  }
  L.check(L.sql(`SELECT CONCAT(name, '|', company, '|', lang) FROM {p}contacts WHERE id = ${cid}`) === 'Client Păstrat|Firma Păstrată SRL|ro', 'contactul este păstrat (limba implicită: română)');
  L.check(L.sql(`SELECT JSON_UNQUOTE(JSON_EXTRACT(published_json, '$.intro')) FROM {p}pages WHERE id = ${contactPage}`) === contactMarker, 'pagina de conținut editată de client nu a fost suprascrisă');
  L.check(L.sql(`SELECT JSON_CONTAINS_PATH(published_json, 'one', '$.en') FROM {p}pages WHERE id = ${contactPage}`) === '1', 'și a primit traducerea în engleză');
  L.check(L.sql('SELECT COUNT(*) FROM {p}users') === before.users && L.sql('SELECT COUNT(*) FROM {p}contacts') === before.contacts, 'utilizatorii și contactele sunt păstrate');
  L.check(fs.readFileSync(HOME + '/radiant_data_127_0_0_1/config.php', 'utf8') === before.config, 'configurația este neschimbată');

  // 4. Varianta în engleză
  for (const u of ['/en/', '/en/consulting', '/en/contact', '/en/radar']) {
    const r = await pub.goto(L.BASE + u);
    L.check(r.status() === 200 && (await pub.getAttribute('html', 'lang')) === 'en', `${u} răspunde 200, în engleză`);
  }
  await pub.goto(L.BASE + '/en/contact');
  L.check(!(await pub.textContent('main')).includes(contactMarker), 'pagina editată în română are textul în engleză pe /en/');
  await pub.goto(L.BASE + '/consultanta');
  await Promise.all([pub.waitForURL(/\/en\/consulting$/), pub.click('.lang-switch')]);
  L.check(true, 'comutatorul de limbă din meniu funcționează');
  L.check(L.sql("SELECT JSON_CONTAINS_PATH(definition, 'one', '$.en') FROM {p}diagnostic_versions WHERE status = 'published'") === '1'
    && L.sql('SELECT COUNT(*) FROM {p}diagnostic_versions') === before.radarVersions, 'Radarul publicat (neschimbat) a primit textele în engleză, fără versiune nouă');
  await pub.goto(L.BASE + '/en/radar');
  L.check(/Two minutes on how your company/.test(await pub.locator('.dx-step:not([hidden]) > legend').innerText()), 'Radarul în engleză pornește');
  const txt = await L.runRadar(pub, { answers: 0, finance: { rev: '3,000,000', prof: '240,000', emp: '20' } });
  L.check(/What is worth checking first/i.test(txt) && /Net margin: 8(\.0)?%/.test(txt), 'rezultatul Radarului apare în engleză, cu marja calculată');
  await pub.evaluate(() => sessionStorage.clear());
  await pub.goto(L.BASE + '/radar');
  L.check(/Două minute despre cum funcționează firma ta/.test(await pub.locator('.dx-step:not([hidden]) > legend').innerText()), 'Radarul în română rămâne neschimbat');

  const scan = await L.pagesWithPersonName(pub, ['/radar', '/en/radar']);
  L.check(scan.bad.length === 0, `numele reprezentantului nu mai apare pe site (${scan.checked} pagini RO/EN, inclusiv pagina Contact editată)` + (scan.bad.length ? ': ' + scan.bad.join(', ') : ''));
  L.check(L.sql(`SELECT JSON_UNQUOTE(JSON_EXTRACT(published_json, '$.title')) FROM {p}pages WHERE id = ${contactPage}`) === 'Discută cu un reprezentant Radiant Consulting', 'titlul paginii Contact editate devine „Discută cu un reprezentant Radiant Consulting”');

  // 4b. Business Lab: cardurile trimit la instrumente, iar instrumentele funcționează
  for (const [home, links] of [['/', ['/business-lab/maturitate', '/business-lab/simulatoare', '/business-lab/benchmark']], ['/en/', ['/en/business-lab/maturity', '/en/business-lab/simulators', '/en/business-lab/benchmark']]]) {
    await pub.goto(L.BASE + home);
    const hrefs = await pub.locator('.lab-card--live h3 a').evaluateAll(as => as.map(a => a.getAttribute('href')));
    L.check(links.every(u => hrefs.includes(u)), `prima pagină ${home}: cardurile Business Lab trimit la cele trei instrumente`);
    for (const u of links) L.check((await pub.goto(L.BASE + u)).status() === 200, `${u} răspunde 200`);
  }
  if (!PRE_V2) {
    const noteKey = baseVer === '1.0.0' ? 'home' : 'home_en';
    L.check(L.sql(`SELECT JSON_UNQUOTE(JSON_EXTRACT(value, '$.lab.note')) FROM {p}settings WHERE name = '${noteKey}'`) === labNote, 'nota Business Lab editată de client este păstrată');
  }
  L.check(!/în dezvoltare/.test(L.sql("SELECT value FROM {p}settings WHERE name = 'home'")) && !/in development/.test(L.sql("SELECT value FROM {p}settings WHERE name = 'home_en'")), 'nota inițială „în dezvoltare” a fost înlocuită (RO și EN)');
  await pub.goto(L.BASE + '/business-lab/simulatoare');
  await pub.fill('#f-breakeven-revenue', '2.500.000'); await pub.fill('#f-breakeven-margin', '35'); await pub.fill('#f-breakeven-fixed', '700.000');
  await Promise.all([pub.waitForNavigation(), pub.click('#prag button[type=submit]')]);
  L.check((await pub.locator('[data-breakeven]').innerText()) === '2.000.000 RON', 'simulatorul pragului de rentabilitate calculează după actualizare (700.000 / 35% = 2.000.000)');

  // 5. Administrarea după actualizare: fila English și modul de mentenanță
  await p.goto(L.BASE + '/admin/contacte/' + cid);
  const fisa = await p.textContent('main');
  L.check(fisa.includes('Firma Păstrată SRL'), 'administrarea funcționează după actualizare (sesiunea a rămas activă)');
  L.check(/Limbă\s*română/.test(fisa), 'fișa contactului arată limba în care i se scrie');
  L.check((await p.goto(L.BASE + '/admin/acasa?limba=en')).status() === 200 && (await p.locator('.lang-tabs').count()) === 1, 'editorul primei pagini are fila English');
  await p.goto(L.BASE + '/admin/mentenanta');
  await p.click('button[value=on]');
  await Promise.all([p.waitForNavigation(), p.click('dialog.confirm [data-yes]')]);
  let r = await pub.goto(L.BASE + '/en/');
  L.check(r.status() === 503 && !!r.headers()['retry-after'], 'modul de mentenanță pornește: vizitatorii primesc 503 cu Retry-After');
  await p.goto(L.BASE + '/admin/mentenanta');
  await Promise.all([p.waitForNavigation(), p.click('button[value=off]')]);
  r = await pub.goto(L.BASE + '/');
  L.check(r.status() === 200, 'și se oprește: site-ul revine');
  const jsErr = errs.concat(perr).filter(e => !/status of 503/.test(e));   // pagina de mentenanță răspunde intenționat 503
  L.check(jsErr.length === 0, 'fără erori JavaScript' + (jsErr.length ? ': ' + jsErr.join(' | ') : ''));
  await b.close(); L.summary('traseul 12 (' + label + ')');
})().catch(e => { console.error(e); process.exit(1); });
