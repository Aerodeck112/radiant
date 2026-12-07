// Traseul 11: modul de mentenanță pornit din administrare — vizitatorii primesc 503 cu Retry-After,
// în română și în engleză; echipa autentificată vede site-ul; adresele tehnice rămân disponibile.
const L = require('./lib');
(async () => {
  console.log('# 11. Modul de mentenanță din panoul de control');
  L.resetRateLimits();
  const b = await L.browser();
  const admin = await (await b.newContext({ viewport: { width: 1280, height: 900 } })).newPage(); const errs = L.errorsOf(admin);
  await L.login(admin, L.ensureUser('e2e-admin@example.test', 'admin'));
  const visitorCtx = await b.newContext({ viewport: { width: 390, height: 844 } });
  const v = await visitorCtx.newPage();

  // Pornire din administrare, cu texte proprii
  await admin.goto(L.BASE + '/admin/mentenanta');
  await admin.fill('#f-title', 'Actualizăm site-ul.');
  await admin.fill('#f-title_en', 'We are updating the site.');
  await admin.fill('#f-retry_minutes', '30');
  await admin.click('button[value=on]');
  await Promise.all([admin.waitForNavigation(), admin.click('dialog.confirm [data-yes]')]);
  L.check(/pornit|închis|activ/i.test(await admin.locator('.adm-flash:not(.adm-maint)').first().innerText()), 'mentenanța pornește din administrare, cu mesaj de confirmare');
  L.check(await admin.locator('.adm-maint').count() === 1, 'banda de avertizare apare în administrare');
  L.check(L.sql("SELECT COUNT(*) FROM {p}audit_log WHERE action = 'maintenance.on'").trim() !== '0', 'pornirea este trecută în jurnalul de audit');

  // Vizitator: 503 + Retry-After, RO și EN
  let r = await v.goto(L.BASE + '/');
  L.check(r.status() === 503, 'vizitatorul primește 503 pe prima pagină');
  L.check(r.headers()['retry-after'] === '1800', 'antetul Retry-After corespunde duratei (30 min → 1800 s): ' + r.headers()['retry-after']);
  L.check(/Actualizăm site-ul\./.test(await v.locator('body').innerText()), 'pagina de mentenanță afișează titlul în română');
  await v.screenshot({ path: L.SHOTS + '/11-mentenanta-ro.png' });
  L.check(!L.PERSON_NAME.test(await v.content()), 'pagina de mentenanță nu conține numele unei persoane');
  r = await v.goto(L.BASE + '/en/consulting');
  L.check(r.status() === 503 && /We are updating the site\./.test(await v.locator('body').innerText()), 'pe /en/ pagina de mentenanță este în engleză');
  L.check((await v.getAttribute('html', 'lang')) === 'en', 'pagina de mentenanță în engleză are lang="en"');
  r = await v.goto(L.BASE + '/radar');
  L.check(r.status() === 503, 'Radarul este închis pentru vizitatori');
  r = await v.goto(L.BASE + '/robots.txt');
  L.check(r.status() === 200, 'robots.txt rămâne disponibil');
  r = await v.goto(L.BASE + '/admin/autentificare');
  L.check(r.status() === 200, 'pagina de autentificare în administrare rămâne accesibilă');

  // Echipa vede site-ul
  r = await admin.goto(L.BASE + '/');
  L.check(r.status() === 200, 'utilizatorul autentificat vede site-ul');
  L.check(await admin.locator('.staff-bar').count() === 1, 'și o bandă care îi amintește că site-ul e în mentenanță');

  // Oprire
  await admin.goto(L.BASE + '/admin/mentenanta');
  await Promise.all([admin.waitForNavigation(), admin.click('button[value=off]')]);
  r = await v.goto(L.BASE + '/');
  L.check(r.status() === 200, 'după oprire, vizitatorii văd din nou site-ul');
  L.check(await v.locator('.staff-bar').count() === 0, 'vizitatorul nu vede banda echipei');
  L.check(L.sql("SELECT COUNT(*) FROM {p}audit_log WHERE action = 'maintenance.off'").trim() !== '0', 'oprirea este trecută în jurnalul de audit');
  // Textele salvate rămân pentru data viitoare
  await admin.goto(L.BASE + '/admin/mentenanta');
  L.check((await admin.inputValue('#f-title')) === 'Actualizăm site-ul.', 'textele rămân salvate pentru următoarea pornire');
  L.check(errs.length === 0, 'fără erori JavaScript în administrare');
  await b.close(); L.summary('traseul 11');
})();
