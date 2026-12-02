// Traseul 8: actualizare invalidă sau întreruptă → respingere ori recuperare → site și administrare funcționale.
// Rulează după traseul 7, pe aceeași găzduire de test (versiunea 1.0.1). Pachetele: sh tests/e2e/pregatire-pachete.sh
process.env.BASE = process.env.BASE || 'http://127.0.0.1:8081';
process.env.DB = process.env.DB || 'radiantc_site';
const HOME = process.env.CP_HOME || '/srv/cp/home/radiantc';
process.env.SITE_ROOT = HOME + '/public_html';
const L = require('./lib');
const fs = require('fs'), path = require('path');
const PK = path.join(__dirname, '.packages');
const STORAGE = HOME + '/radiant_data_127_0_0_1';
const A = JSON.parse(fs.readFileSync(PK + '/admin7.json', 'utf8'));
const ver = () => { try { return fs.readFileSync(L.SITE_ROOT + '/app/version.php', 'utf8').match(/'([\d.]+)'/)[1]; } catch { return '?'; } };
const status = async (u) => (await fetch(L.BASE + u, { redirect: 'manual' })).status;

async function login(p) {
  await p.goto(L.BASE + '/admin/autentificare');
  if (!/autentificare/.test(p.url())) return;   // sesiunea este încă activă
  await p.fill('#f-email', A.email); await p.fill('#f-password', A.pass);
  await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
  for (let i = 0; i < 3 && /2fa/.test(p.url()); i++) {
    await p.fill('#f-code', L.totp(A.secret));
    await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);
    if (/2fa/.test(p.url())) await p.waitForTimeout(31000 - (Date.now() % 30000));   // același cod nu se acceptă de două ori
  }
}
async function adminWorks(p, label) {
  const r = await p.goto(L.BASE + '/admin/contacte');
  L.check(r.status() === 200 && (await p.textContent('main')).includes('Firma Păstrată SRL'), `${label}: administrarea funcționează și contactul există`);
  L.check(await status('/') === 200 && await status('/radar') === 200, `${label}: site-ul public răspunde 200`);
}

(async () => {
  console.log('# 8. Actualizare invalidă sau întreruptă → respingere ori recuperare');
  L.check(ver() === '1.0.1', 'pornim de la versiunea 1.0.1 (după traseul 7)');
  const heroBefore = L.sql("SELECT value FROM {p}settings WHERE name = 'home'");
  const b = await L.browser(); const ctx = await b.newContext(); const p = await ctx.newPage(); const errs = L.errorsOf(p);
  await login(p);
  const upload = async (file) => {
    await p.goto(L.BASE + '/admin/actualizari');
    await p.setInputFiles('#f-package', path.join(PK, file));
    await Promise.all([p.waitForNavigation(), p.click('form[data-upload] button[type=submit]')]);
    return (await p.locator('.adm-flash').allInnerTexts()).join(' ');
  };
  // 1. Pachete invalide: respinse înainte de orice modificare
  const bad = [['tampered-file.zip', 'un fișier modificat după semnare', /sum/], ['tampered-manifest.zip', 'manifest modificat după semnare'],
    ['wrong-key.zip', 'semnat cu altă cheie'], ['older.zip', 'versiune mai veche (downgrade)'], ['forbidden-path.zip', 'scrie peste fișierul de configurare'],
    ['traversal.zip', 'cale cu „../”'], ['symlink.zip', 'legătură simbolică'], ['truncated.zip', 'încărcare întreruptă (arhivă trunchiată)'],
    ['not-a-zip.zip', 'fișier care nu e arhivă']];
  for (const [f, what] of bad) {
    const msg = await upload(f);
    const rejected = (await p.locator('#verificare').count()) === 0 && msg.trim() !== '';
    L.check(rejected && ver() === '1.0.1', `respins: ${what} — „${msg.replace(/\s+/g, ' ').slice(0, 80)}”`);
  }
  L.check(!fs.existsSync(STORAGE + '/maintenance.flag'), 'niciun pachet invalid nu a pornit mentenanța');
  await adminWorks(p, 'după pachetele invalide');

  // 2. Actualizare semnată corect, dar care eșuează la migrare → restaurare automată
  const backupsBefore = fs.readdirSync(STORAGE + '/backups').length;
  await upload('update-fail-1.0.2.zip');
  L.check((await p.locator('#verificare').count()) === 1, 'pachetul 1.0.2 (cu migrație defectă) trece verificarea');
  await p.check('input[name=confirm_backup]');
  await p.click('form[data-apply] button[type=submit]');
  await p.waitForSelector('dialog.confirm');
  await Promise.all([p.waitForNavigation({ timeout: 120000 }), p.click('dialog.confirm [data-yes]')]);
  const flash = (await p.locator('.adm-flash').allInnerTexts()).join(' ');
  L.check(/readus automat la versiunea 1\.0\.1/.test(flash) && ver() === '1.0.1', 'eșec la migrare → site readus automat la 1.0.1');
  L.check(L.sql("SHOW TABLES LIKE '%test_rollback'") === '', 'tabelul creat de migrația defectă a fost eliminat');
  L.check(L.sql("SELECT COUNT(*) FROM {p}migrations WHERE id LIKE '0003%'") === '0', 'migrația defectă nu e înregistrată');
  L.check(fs.existsSync(L.SITE_ROOT + '/app/release-notes.php') && fs.existsSync(L.SITE_ROOT + '/app/migrations/0002_release_101.php'), 'fișierele șterse de pachet au fost puse la loc');
  L.check(!fs.existsSync(L.SITE_ROOT + '/app/migrations/0003_test_failure.php'), 'fișierul adăugat de pachet a fost eliminat');
  L.check(!fs.existsSync(STORAGE + '/maintenance.flag'), 'mentenanța este oprită');
  L.check(L.sql("SELECT value FROM {p}settings WHERE name = 'home'") === heroBefore, 'prima pagină editată este neschimbată');
  await adminWorks(p, 'după restaurarea automată');

  // 3. Actualizare întreruptă (procesul oprit în timpul copierii): mentenanță activă, fișiere pe jumătate copiate.
  //    Simulăm starea rămasă: version.php trunchiat (PHP invalid), un fișier nou copiat, un fișier șters.
  fs.writeFileSync(STORAGE + '/maintenance.flag', 'update in progress');
  fs.writeFileSync(L.SITE_ROOT + '/app/version.php', "<?php\ndefined('RADIANT') || exit;\nreturn '1.0");
  fs.copyFileSync(path.join(__dirname, 'fixtures/update-fail-1.0.2/app/migrations/0003_test_failure.php'), L.SITE_ROOT + '/app/migrations/0003_test_failure.php');
  fs.unlinkSync(L.SITE_ROOT + '/app/release-notes.php');
  const broken = await status('/');
  L.check(broken >= 500, `site-ul stricat de întrerupere răspunde ${broken} (nu mai poate porni)`);
  // Pagina /recover/ funcționează independent de aplicație
  const rp = await ctx.newPage();
  await rp.goto(L.BASE + '/recover/');
  await rp.fill('#code', 'AAAA-BBBB-CCCC');
  const [bad1] = await Promise.all([rp.waitForNavigation(), rp.click('button[type=submit]')]);
  L.check(bad1.status() === 403, '/recover/ refuză un cod greșit');
  const code = fs.readFileSync(STORAGE + '/recovery-code.php', 'utf8').match(/COD:\s*(\S+)/)[1];
  await rp.fill('#code', code);
  await Promise.all([rp.waitForNavigation(), rp.click('button[type=submit]')]);
  const n = await rp.locator('.backups li').count();
  L.check(n >= 1, `/recover/ listează copiile de siguranță (${n})`);
  console.log('    cea mai recentă: ' + (await rp.locator('.backups li').first().innerText()).replace(/\s+/g, ' ').slice(0, 100));
  await Promise.all([rp.waitForNavigation({ timeout: 120000 }), rp.locator('.backups li form button').first().click()]);
  const rt = (await rp.locator('.ok').allInnerTexts()).join(' ');
  L.check(/Restaurare încheiată/.test(rt), '/recover/ confirmă restaurarea');
  L.check(/^1\.0\.[01]$/.test(ver()), `codul este readus la o versiune validă (${ver()})`);
  L.check(!fs.existsSync(STORAGE + '/maintenance.flag'), 'mentenanța este oprită după recuperare');
  L.check(!fs.existsSync(L.SITE_ROOT + '/app/migrations/0003_test_failure.php'), 'fișierul rămas din actualizarea întreruptă a fost eliminat');
  L.check(fs.existsSync(L.SITE_ROOT + '/app/release-notes.php'), 'fișierul lipsă a fost pus la loc');
  await login(p);
  await adminWorks(p, 'după recuperarea din /recover/');
  L.check(errs.length === 0, 'fără erori JavaScript în administrare');
  await b.close(); L.summary('traseul 8');
})().catch(e => { console.error(e); process.exit(1); });
