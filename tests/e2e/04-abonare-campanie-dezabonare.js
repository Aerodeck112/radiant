// Traseul 4: abonare confirmată → campanie programată → dezabonare înainte de cron → mesaj promoțional oprit.
const L = require('./lib');
(async () => {
  console.log('# 4. Abonare confirmată → campanie programată → dezabonare → mesaj oprit');
  L.startMail();
  const t = Date.now();
  const leaver = `pleaca-${t}@example.test`, stayer = `ramane-${t}@example.test`;
  const subject = `Campanie de test ${t}`;
  const b = await L.browser(); const ctx = await b.newContext(); const p = await ctx.newPage(); const errs = L.errorsOf(p);
  // 1. Două persoane se abonează prin formular și confirmă din e-mail
  for (const email of [leaver, stayer]) {
    await p.goto(L.BASE + '/abonare');
    await p.fill('#f-email', email);
    await p.check('#f-consent');
    await L.human(p);
    await Promise.all([p.waitForLoadState('load'), p.click('form button[type=submit]')]);
    L.check(L.sql(`SELECT marketing_status FROM {p}contacts WHERE email = '${email}'`) === 'pending', `${email.split('-')[0]}: după formular statutul este „în așteptare”, nu abonat`);
  }
  L.cron();
  for (const email of [leaver, stayer]) {
    const msg = L.mails(email).join('\n').replace(/=\r?\n/g, '').replace(/=3D/g, '=');
    const m = msg.match(/https?:\/\/[^\s"<>]*\/abonare\/confirmare\/[A-Za-z0-9_-]+/);
    L.check(!!m, `${email.split('-')[0]}: e-mailul de confirmare conține linkul`);
    if (!m) continue;
    await p.goto(m[0].replace(/^https?:\/\/[^/]+/, L.BASE));
    const btn = p.locator('main form button[type=submit]');
    if (await btn.count()) await Promise.all([p.waitForLoadState('load'), btn.click()]);
    L.check(L.sql(`SELECT marketing_status FROM {p}contacts WHERE email = '${email}'`) === 'subscribed', `${email.split('-')[0]}: după confirmare este abonat`);
  }
  // 2. Administratorul creează și programează campania
  const admin = await (await b.newContext()).newPage();
  await L.login(admin, L.ensureUser('e2e-admin@example.test', 'admin'));
  await admin.goto(L.BASE + '/admin/marketing/campanii/nou');
  await admin.fill('#f-name', subject); await admin.fill('#f-subject', subject);
  await admin.fill('#f-body_html', '<p>Un material nou despre urmărirea ofertelor.</p>');
  await admin.check('#aud-all');
  await Promise.all([admin.waitForURL(/campanii\/\d+/), admin.click('.sticky-actions button[type=submit]')]);
  const cid = admin.url().match(/campanii\/(\d+)/)[1];
  const when = new Date(Date.now() + 3 * 3600e3).toLocaleString('sv-SE', { timeZone: 'Europe/Bucharest' }).slice(0, 16).replace(' ', 'T');
  await admin.fill('#f-scheduled_at', when);
  await Promise.all([admin.waitForLoadState('load'), admin.click('form:has(input[value=schedule]) button[type=submit]')]);
  L.check(L.sql(`SELECT status FROM {p}campaigns WHERE id = ${cid}`) === 'scheduled', 'campania este programată');
  // 3. O persoană se dezabonează înainte de rularea cron, din linkul de dezabonare
  const id = L.sql(`SELECT id FROM {p}contacts WHERE email = '${leaver}'`);
  const unsub = L.php(`echo Radiant\\Marketing\\Consent::unsubscribeUrl(${id}, '${leaver}');`).trim();
  await p.goto(unsub.replace(/^https?:\/\/[^/]+/, L.BASE));
  await Promise.all([p.waitForLoadState('load'), p.click('main form button[type=submit]')]);
  L.check(L.sql(`SELECT marketing_status FROM {p}contacts WHERE email = '${leaver}'`) === 'unsubscribed', 'dezabonarea este înregistrată imediat');
  // 4. Ora programată sosește; cron rulează
  L.sql(`UPDATE {p}campaigns SET scheduled_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE id = ${cid}`);
  L.cron(); L.cron();
  const gotLeaver = L.mails(leaver).some(m => m.includes(subject));
  const gotStayer = L.mails(stayer).some(m => m.includes(subject));
  L.check(!gotLeaver, 'persoana dezabonată NU primește mesajul promoțional');
  L.check(gotStayer, 'abonatul rămas primește campania (mecanismul funcționează)');
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}email_queue WHERE campaign_id = ${cid} AND contact_id = ${id} AND status = 'sent'`)) === 0, 'în coadă nu există trimitere către persoana dezabonată');
  const st = L.mails(stayer).find(m => m.includes(subject)) || '';
  L.check(/List-Unsubscribe:/i.test(st), 'mesajul promoțional are antetul List-Unsubscribe');
  L.check(/dezabonare/i.test(st), 'mesajul promoțional conține linkul de dezabonare');
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}suppressions`)) > 0, 'adresa dezabonată este în lista de suprimare');
  L.check(errs.length === 0, 'fără erori JavaScript');
  await b.close(); L.stopMail(); L.summary('traseul 4');
})();
