// Traseul 7: instalare curată din ZIP → editare prima pagină și creare contact → actualizare ZIP → datele sunt păstrate.
// Rulează pe o găzduire de test separată, care imită cPanel (implicit :8081). Rulează întâi: sh tests/e2e/pregatire-pachete.sh
// ATENȚIE: șterge complet instalarea și baza de date de test indicate mai jos.
process.env.BASE = process.env.BASE || 'http://127.0.0.1:8081';
process.env.DB = process.env.DB || 'radiantc_site';
const HOME = process.env.CP_HOME || '/srv/cp/home/radiantc';
process.env.SITE_ROOT = HOME + '/public_html';
const L = require('./lib');
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const REPO = path.resolve(__dirname, '..', '..');
const INSTALL_ZIP = path.join(__dirname, '.packages', 'install-1.0.0-86203be.zip');   // versiunea 1.0.0 livrată
const UPDATE_ZIP = path.join(__dirname, '.packages', 'update-1.0.1.zip');
const DBUSER = 'radiantc_user', DBPASS = 'ZipTest-Pass-2026';
const ADMIN = { email: 'admin@example.test', pass: 'Cafea-cu-lapte-la-7-dimineata' };
const ver = () => fs.readFileSync(L.SITE_ROOT + '/app/version.php', 'utf8').match(/'([\d.]+)'/)[1];

(async () => {
  console.log('# 7. Instalare curată → editări → actualizare → datele rămân');
  // 0. Găzduire goală: director public gol, bază de date goală (ca un cont cPanel nou)
  for (const d of fs.readdirSync(HOME)) fs.rmSync(path.join(HOME, d), { recursive: true, force: true });
  fs.mkdirSync(L.SITE_ROOT);
  execFileSync('mysql', ['-e', `DROP DATABASE IF EXISTS ${L.DB}; CREATE DATABASE ${L.DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS '${DBUSER}'@'localhost' IDENTIFIED BY '${DBPASS}'; GRANT ALL PRIVILEGES ON ${L.DB}.* TO '${DBUSER}'@'localhost';`]);
  // 1. „Upload + Extract” în File Manager
  execFileSync('unzip', ['-q', INSTALL_ZIP, '-d', L.SITE_ROOT]);
  execFileSync('chown', ['-R', 'www-data:www-data', HOME]);
  L.check(fs.existsSync(L.SITE_ROOT + '/.htaccess') && fs.existsSync(L.SITE_ROOT + '/index.php'), 'arhiva conține index.php și .htaccess la rădăcină');
  L.check(!execFileSync('unzip', ['-Z1', INSTALL_ZIP], { encoding: 'utf8' }).match(/update-signing\.key|(^|\/)keys\/|\.env\b|(^|\/)tests\//m), 'arhiva nu conține cheia privată, teste sau fișiere de mediu');

  const b = await L.browser(); const ctx = await b.newContext(); const p = await ctx.newPage(); const errs = L.errorsOf(p);
  // Site-ul neinstalat trimite spre instalator
  const r0 = await p.goto(L.BASE + '/');
  L.check(/\/install\//.test(p.url()) || /instal/i.test(await p.textContent('body')), 'înainte de instalare, site-ul indică instalatorul');
  // 2. Instalatorul
  await p.goto(L.BASE + '/install/');
  await p.waitForSelector('#rewrite-state:not(:text("se verifică"))', { timeout: 10000 }).catch(() => {});
  const fails = await p.locator('tr.fail').count();
  L.check(fails === 0, 'verificarea serverului: toate cerințele obligatorii sunt îndeplinite');
  L.check(/în regulă/.test(await p.textContent('#rewrite-state')), 'rescrierea URL (.htaccess) funcționează');
  const code = fs.readFileSync(L.SITE_ROOT + '/app/install-code.php', 'utf8').match(/[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}/)[0];
  await p.fill('#install_code', 'AAAA-BBBB-CCCC');
  await p.fill('#db_name', L.DB); await p.fill('#db_user', DBUSER); await p.fill('#db_pass', DBPASS);
  await p.fill('#admin_name', 'Administrator Test'); await p.fill('#admin_email', ADMIN.email);
  await p.fill('#admin_pass', ADMIN.pass); await p.fill('#admin_pass2', ADMIN.pass);
  await Promise.all([p.waitForLoadState('load'), p.click('form button[type=submit]')]);
  L.check(/codul|cod/i.test(await p.textContent('body')) && !/Instalarea s-a încheiat/.test(await p.textContent('body')), 'cod de instalare greșit → refuzat');
  await p.fill('#install_code', code);
  await p.fill('#db_pass', DBPASS); await p.fill('#admin_pass', ADMIN.pass); await p.fill('#admin_pass2', ADMIN.pass);
  await Promise.all([p.waitForLoadState('load', { timeout: 60000 }), p.click('form button[type=submit]')]);
  const done = await p.textContent('body');
  L.check(/Instalarea s-a încheiat/.test(done), 'instalarea se încheie cu succes');
  L.check(/cron\.php/.test(done), 'pagina finală afișează comanda pentru cron');
  const storage = HOME + '/radiant_data_127_0_0_1';
  L.check(fs.existsSync(storage + '/config.php'), 'configurația este în afara directorului public');
  L.check(!fs.existsSync(L.SITE_ROOT + '/app/install-code.php'), 'fișierul cu codul de instalare a fost șters');
  L.check((await p.goto(L.BASE + '/install/')).status() === 403, 'instalatorul este blocat după instalare (403)');
  L.check((await p.goto(L.BASE + '/')).status() === 200, 'prima pagină răspunde 200');
  // 3. Prima autentificare: verificarea în doi pași este obligatorie
  await p.goto(L.BASE + '/admin/autentificare');
  await p.fill('#f-email', ADMIN.email); await p.fill('#f-password', ADMIN.pass);
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  L.check(/2fa|doi-pasi|verificare/.test(p.url()), 'administratorul este dus la configurarea verificării în doi pași');
  const secret = (await p.textContent('#totp-secret')).replace(/\s+/g, '');
  await p.fill('#f-code', L.totp(secret));
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  L.check((await p.locator('#codes').count()) === 1, 'se afișează codurile de recuperare');
  await Promise.all([p.waitForNavigation(), p.click('a:has-text("Le-am salvat")')]);
  L.check(/\/admin\/?$/.test(p.url()), 'panoul de administrare se deschide');
  // 4. Editează prima pagină și publică
  const t = Date.now(), heroText = `Text editat înainte de actualizare ${t}.`;
  await p.goto(L.BASE + '/admin/acasa');
  await p.fill('#f-hero-text', heroText);
  await Promise.all([p.waitForLoadState('load'), p.click('button[value=publish]')]);
  const pub = await (await b.newContext()).newPage();
  await pub.goto(L.BASE + '/');
  L.check((await pub.textContent('body')).includes(heroText), 'textul nou apare pe prima pagină');
  // 5. Creează un contact
  const cEmail = `client-${t}@example.test`;
  await p.goto(L.BASE + '/admin/contacte/nou');
  await p.fill('#f-name', 'Client Păstrat'); await p.fill('#f-company', 'Firma Păstrată SRL'); await p.fill('#f-email', cEmail);
  await Promise.all([p.waitForURL(/contacte\/\d+/), p.click('main form button[type=submit]')]);
  const cid = p.url().match(/contacte\/(\d+)/)[1];
  L.check(!!cid, 'contactul este creat');
  // Și o imagine încărcată (fișierele utilizatorului trebuie să rămână)
  await p.goto(L.BASE + '/admin/media');
  const img = path.join(REPO, 'site/assets/img/icon-192.png');
  if (await p.locator('#f-file').count()) {
    await p.setInputFiles('#f-file', img); await p.fill('#f-alt', 'Simbolul Radiant');
    await Promise.all([p.waitForLoadState('load'), p.click('form:has(input[type=file]) button[type=submit]')]);
  }
  const uploads = () => fs.existsSync(L.SITE_ROOT + '/uploads') ? execFileSync('find', [L.SITE_ROOT + '/uploads', '-type', 'f', '-name', '*.png'], { encoding: 'utf8' }).trim().split('\n').filter(Boolean) : [];
  const before = { uploads: uploads(), users: L.sql('SELECT COUNT(*) FROM {p}users'), pages: L.sql('SELECT COUNT(*) FROM {p}pages'), config: fs.readFileSync(storage + '/config.php', 'utf8') };
  L.check(before.uploads.length >= 1, 'imaginea este încărcată în uploads/');
  // 6. Actualizarea din Administrare → Actualizări
  await p.goto(L.BASE + '/admin/actualizari');
  L.check((await p.locator('[data-version]').innerText()) === '1.0.0', 'pagina Actualizări arată versiunea 1.0.0');
  await p.setInputFiles('#f-package', UPDATE_ZIP);
  await Promise.all([p.waitForNavigation(), p.click('form[data-upload] button[type=submit]')]);
  L.check((await p.locator('#verificare').count()) === 1, 'pachetul este verificat (semnătură, sume de control, versiune)');
  await p.check('input[name=confirm_backup]');
  await p.click('form[data-apply] button[type=submit]');
  await p.waitForSelector('dialog.confirm');
  await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('dialog.confirm [data-yes]')]);
  const flash = (await p.locator('.adm-flash').allInnerTexts()).join(' ');
  L.check(/reușit/.test(flash) && ver() === '1.0.1', 'actualizarea la 1.0.1 a reușit');
  L.check((await p.locator('[data-release-notes]').innerText()).includes('1.0.1'), 'noutățile versiunii 1.0.1 sunt afișate');
  // 7. Datele sunt păstrate
  await pub.goto(L.BASE + '/');
  L.check((await pub.textContent('body')).includes(heroText), 'prima pagină editată este păstrată');
  L.check(L.sql(`SELECT CONCAT(name, '|', company) FROM {p}contacts WHERE id = ${cid}`) === 'Client Păstrat|Firma Păstrată SRL', 'contactul creat este păstrat');
  L.check(uploads().join() === before.uploads.join(), 'imaginile încărcate sunt păstrate');
  L.check(L.sql('SELECT COUNT(*) FROM {p}users') === before.users && L.sql('SELECT COUNT(*) FROM {p}pages') === before.pages, 'utilizatorii și paginile sunt păstrate');
  L.check(fs.readFileSync(storage + '/config.php', 'utf8') === before.config, 'configurația (baza de date, chei) este neschimbată');
  L.check(L.sql("SELECT COUNT(*) FROM {p}migrations WHERE id = '0002_release_101'") === '1', 'migrația 0002 a rulat');
  await p.goto(L.BASE + '/admin/contacte/' + cid);
  L.check((await p.textContent('main')).includes('Firma Păstrată SRL'), 'administrarea funcționează după actualizare (sesiunea a rămas activă)');
  L.check((await pub.goto(L.BASE + '/radar')).status() === 200, 'Radarul răspunde 200 după actualizare');
  L.check(errs.length === 0, 'fără erori JavaScript');
  // Pentru traseul 8: autentificarea administratorului în teste, cu cheia TOTP cunoscută
  fs.writeFileSync(path.join(__dirname, '.packages', 'admin7.json'), JSON.stringify({ ...ADMIN, secret }));
  await b.close(); L.summary('traseul 7');
})().catch(e => { console.error(e); process.exit(1); });
