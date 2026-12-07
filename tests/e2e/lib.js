// Utilitare comune pentru testele E2E (Playwright).
// Variabile de mediu: BASE (adresa site-ului), DB (baza de date de test), SITE_ROOT (rădăcina instalării, pentru cron).
const { chromium, devices } = require('playwright');
const crypto = require('crypto');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const DB = process.env.DB || 'radiant_t';
const PREFIX = process.env.PREFIX || 'rac_';
const SITE_ROOT = process.env.SITE_ROOT || '/srv/radiant-test/public_html';
const SHOTS = process.env.SHOTS || path.resolve(__dirname, '..', '..', 'docs', 'screenshots', 'e2e');
fs.mkdirSync(SHOTS, { recursive: true });

let passed = 0, failed = 0;
const results = [];
function check(cond, msg) { if (cond) { passed++; console.log('  ✓ ' + msg); } else { failed++; console.log('  ✗ ' + msg); } results.push([!!cond, msg]); return !!cond; }
function summary(name) { console.log(`\n${failed ? 'EȘUAT' : 'OK'} ${name}: ${passed} verificări trecute, ${failed} eșuate`); process.exitCode = failed ? 1 : 0; return { passed, failed }; }

function sql(q) {
  return execFileSync('mysql', ['--default-character-set=utf8mb4', '-N', '-B', DB, '-e', q.replaceAll('{p}', PREFIX)], { encoding: 'utf8' }).trim();
}
// Limitele pe IP (Radar: 30 de rezultate pe oră; autentificare) sunt atinse repede când testele rulează în serie de pe 127.0.0.1.
// Fiecare test pornește cu contoarele golite, doar în baza de date de test.
function resetRateLimits() { try { execFileSync('mysql', [DB, '-e', 'DELETE FROM ' + PREFIX + 'rate_limits'], { stdio: 'ignore' }); } catch { /* baza nu există încă (înainte de instalare) */ } }
if (!process.env.E2E_KEEP_LIMITS) resetRateLimits();
function cron() { return execFileSync('php', [path.join(SITE_ROOT, 'app/cli/cron.php')], { encoding: 'utf8' }); }

function b32(s) { const A = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; let bits = '', out = []; for (const c of s.replace(/[\s=]/g, '')) bits += A.indexOf(c).toString(2).padStart(5, '0'); for (let i = 0; i + 8 <= bits.length; i += 8) out.push(parseInt(bits.slice(i, i + 8), 2)); return Buffer.from(out); }
function totp(secret) { const step = Math.floor(Date.now() / 1000 / 30); const b = Buffer.alloc(8); b.writeBigUInt64BE(BigInt(step)); const h = crypto.createHmac('sha1', b32(secret)).update(b).digest(); const o = h[h.length - 1] & 15; return String((h.readUInt32BE(o) & 0x7fffffff) % 1e6).padStart(6, '0'); }

// Creează un utilizator de test cu 2FA cunoscut (prin PHP, în instalarea de test).
const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
function ensureUser(email, role, pass = 'Parola-Test-Lunga-2026') {
  const php = `define('RADIANT', true); require '${SITE_ROOT}/app/bootstrap.php'; $app = Radiant\\App::boot(); $db = $app->db();
  $d = ['name' => ucfirst(strtok('${email}', '@')), 'role' => '${role}', 'password_hash' => password_hash('${pass}', PASSWORD_DEFAULT), 'must_change_password' => 0,
   'totp_secret_enc' => Radiant\\Security\\Crypto::encrypt('${SECRET}'), 'totp_enabled' => 1, 'totp_last_step' => 0, 'recovery_codes' => '[]', 'active' => 1, 'failed_count' => 0, 'locked_until' => null, 'updated_at' => gmdate('Y-m-d H:i:s')];
  $id = $db->value('SELECT id FROM {p}users WHERE email = :e', ['e' => '${email}']);
  if ($id) { $db->update('users', $d, 'id = :id', ['id' => $id]); } else { $db->insert('users', $d + ['email' => '${email}', 'created_at' => gmdate('Y-m-d H:i:s')]); }`;
  execFileSync('php', ['-r', php]);
  return { email, pass };
}
async function login(page, u) {
  await page.goto(BASE + '/admin/autentificare');
  await page.fill('#f-email', u.email); await page.fill('#f-password', u.pass);
  await Promise.all([page.waitForNavigation(), page.click('form button[type=submit]')]);
  for (let i = 0; i < 3 && page.url().includes('/2fa'); i++) {
    await page.fill('#f-code', totp(SECRET));
    await Promise.all([page.waitForNavigation(), page.click('form button[type=submit]')]);
    if (page.url().includes('/2fa')) { await page.waitForTimeout(31000 - (Date.now() % 30000)); }
  }
  return page.url();
}

// Parcurge Radarul. answers: 'best' | 'worst' | 'unknown' | index 0–3; finance: {rev, prof, emp} (exact) sau null (omis)
async function runRadar(page, { answers = 1, finance = null } = {}) {
  for (let i = 0; i < 12; i++) {
    const step = page.locator('.dx-step:not([hidden])');
    // Pasul intră cu o animație de alunecare: așteptăm să se oprească, altfel clicul nimerește alături
    await step.evaluate(el => Promise.all(el.getAnimations({ subtree: true }).map(a => a.finished.catch(() => {}))));
    const qs = step.locator('.q-block');
    for (let k = 0; k < await qs.count(); k++) {
      const radios = qs.nth(k).locator('input[type=radio]');
      const n = await radios.count();
      const idx = answers === 'unknown' ? n - 1 : answers === 'worst' ? 0 : answers === 'best' ? n - 2 : answers;
      await radios.nth(idx).check({ force: true });
    }
    if (await step.locator('input[name="rev_mode"]').count()) {
      for (const key of ['rev', 'prof', 'emp']) {
        const v = finance && finance[key];
        if (v === undefined || v === null) { const o = step.locator(`input[name="${key}_mode"][value="omit"]`); if (await o.count()) await o.check({ force: true }); }
        else { await step.locator(`input[name="${key}_mode"][value="exact"]`).check({ force: true }); await page.fill(`#f-${key}_exact`, v); }
      }
    }
    const next = page.locator('[data-next]');
    if (await next.isVisible()) { await next.click(); await page.waitForTimeout(250); }
    else { await page.click('[data-submit]'); await page.locator('[data-result]').waitFor({ timeout: 10000 }); break; }
  }
  return (await page.locator('[data-result]').innerText());
}

// Rulează cod PHP în contextul aplicației instalate.
function php(code) {
  return execFileSync('php', ['-r', `define('RADIANT', true); require '${SITE_ROOT}/app/bootstrap.php'; $app = Radiant\\App::boot(); ${code}`], { encoding: 'utf8' });
}
// Server SMTP de test (mesajele ajung în tests/e2e/.mails) + setările de e-mail ale site-ului îndreptate spre el.
let smtpProc = null;
const MAILDIR = path.join(__dirname, '.mails');
function startMail() {
  const { spawn } = require('child_process');
  fs.mkdirSync(MAILDIR, { recursive: true });
  if (!smtpProc) { smtpProc = spawn('python3', [path.join(__dirname, 'fakesmtp.py'), '2526', MAILDIR], { stdio: 'ignore' }); }
  php(`$s = $app->settings();
    $s->merge('smtp', ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2526, 'encryption' => 'none', 'user' => '', 'pass_enc' => '', 'verify_peer' => false]);
    $s->merge('mail', ['from_email' => 'site@example.test', 'from_name' => 'Radiant (test)']);
    $s->merge('notify', ['emails' => ['echipa@example.test']]);
    Radiant\\Security\\RateLimiter::clear('login_ip', '127.0.0.1');`);
  execFileSync('sleep', ['0.5']);
}
function stopMail() { if (smtpProc) { smtpProc.kill(); smtpProc = null; } }
// Decodează antetul Subject (=?UTF-8?B?...?=) și părțile base64 / quoted-printable, ca testele să caute în text clar.
function decodeMail(raw) {
  let out = raw.replace(/=\?UTF-8\?B\?([A-Za-z0-9+/=]+)\?=/gi, (_, b) => Buffer.from(b, 'base64').toString('utf8'));
  const parts = raw.split(/\r?\n--[^\r\n]+\r?\n/);
  for (const part of parts) {
    const m = part.match(/^([\s\S]*?)\r?\n\r?\n([\s\S]*)$/); if (!m) continue;
    if (/Content-Transfer-Encoding:\s*base64/i.test(m[1])) out += '\n' + Buffer.from(m[2].replace(/--[^\s]*--\s*$/, '').replace(/\s+/g, ''), 'base64').toString('utf8');
    else if (/quoted-printable/i.test(m[1])) out += '\n' + m[2].replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, h) => String.fromCharCode(parseInt(h, 16)));
  }
  return out;
}
function mails(to) {
  if (!fs.existsSync(MAILDIR)) return [];
  return fs.readdirSync(MAILDIR).map(f => decodeMail(fs.readFileSync(path.join(MAILDIR, f), 'utf8'))).filter(m => !to || m.toLowerCase().includes(to.toLowerCase()));
}
// Formularele publice au un timp minim de completare (protecție anti-spam).
const human = (page) => page.waitForTimeout(3300);

/**
 * Regula clientului: pe site nu apare numele unei persoane. Parcurge paginile din sitemap (română și engleză)
 * și adresele date în plus; întoarce adresele al căror HTML conține numele.
 */
const PERSON_NAME = /angelo|mitache/i;
async function pagesWithPersonName(page, extra = []) {
  const xml = await (await fetch(BASE + '/sitemap.xml')).text();
  const paths = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => new URL(m[1]).pathname);
  const all = [...new Set([...paths, ...extra])];
  const bad = [];
  for (const u of all) {
    await page.goto(BASE + u);
    if (PERSON_NAME.test(await page.content())) bad.push(u);
  }
  return { checked: all.length, bad };
}
async function browser() { return chromium.launch(); }
function errorsOf(page) { const errs = []; page.on('pageerror', e => errs.push(e.message)); page.on('console', m => { if (m.type() === 'error' && !/status of 4\d\d/.test(m.text())) errs.push(m.text()); }); return errs; }

module.exports = { pagesWithPersonName, PERSON_NAME, resetRateLimits, php, startMail, stopMail, mails, human, BASE, DB, SITE_ROOT, SHOTS, devices, check, summary, sql, cron, totp, ensureUser, login, runRadar, browser, errorsOf, results };
