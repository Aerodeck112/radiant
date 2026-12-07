// Traseul 10: site-ul în engleză — adrese /en/, comutatorul de limbă, hreflang, Radarul complet în engleză,
// raportul trimis în engleză și limba contactului salvată în CRM.
const L = require('./lib');
(async () => {
  console.log('# 10. Varianta în engleză și Radarul bilingv');
  L.startMail();
  L.resetRateLimits();
  const b = await L.browser(); const p = await (await b.newContext({ viewport: { width: 1280, height: 900 } })).newPage(); const errs = L.errorsOf(p);

  // Pagini și redirecționări
  for (const [ro, en] of [['/', '/en/'], ['/filosofie', '/en/philosophy'], ['/consultanta', '/en/consulting'], ['/radar', '/en/radar'], ['/contact', '/en/contact'], ['/solicita-oferta', '/en/request-a-proposal']]) {
    const r = await p.goto(L.BASE + en);
    L.check(r.status() === 200, `${en} răspunde 200`);
    const lang = await p.getAttribute('html', 'lang');
    L.check(lang === 'en', `${en} are <html lang="en">`);
    const alt = await p.locator('link[rel=alternate][hreflang=ro]').getAttribute('href').catch(() => '');
    L.check((alt || '').endsWith(ro === '/' ? '/' : ro), `${en} indică varianta română prin hreflang (${alt})`);
  }
  const r301 = await p.goto(L.BASE + '/en/consultanta');
  L.check(p.url().endsWith('/en/consulting'), 'adresa românească sub /en/ redirecționează la cea tradusă');
  const r404 = await p.goto(L.BASE + '/en/nu-exista');
  L.check(r404.status() === 404, 'pagină inexistentă în engleză → 404');

  // Comutatorul de limbă păstrează pagina
  await p.goto(L.BASE + '/metodologie');
  await p.click('.lang-switch');
  L.check(p.url().endsWith('/en/methodology'), 'comutatorul din meniu duce la aceeași pagină în engleză');
  await p.click('.lang-switch');
  L.check(p.url().endsWith('/metodologie'), 'și înapoi, la varianta în română');

  // Radarul în engleză, până la raport
  const email = `en-report-${Date.now()}@example.test`;
  await p.goto(L.BASE + '/en/radar');
  L.check(/Two minutes on how your company/.test(await p.locator('.dx-step:not([hidden]) > legend').innerText()), 'Radarul începe cu textele în engleză');
  const txt = await L.runRadar(p, { answers: 0, finance: { rev: '3,000,000', prof: '240,000', emp: '20' } });
  L.check(/What is worth checking first/i.test(txt), 'rezultatul are titlul în engleză');
  L.check(/You indicated that/.test(txt), 'observația este în engleză');
  L.check(/Net margin: 8(\.0)?%/.test(txt), 'marja netă calculată din sume scrise în stil englezesc (3,000,000 / 240,000 → 8%)');
  L.check(/150,000 RON per year/.test(txt), 'cifra de afaceri pe angajat afișată cu separatorul englezesc');
  L.check(!/[ăîșțâ]/i.test(txt.replace(/Radiant/g, '')), 'rezultatul nu conține text în română');
  L.check(!L.PERSON_NAME.test(txt) && /Radiant Consulting representative/.test(txt), 'rezultatul propune discuția cu un reprezentant Radiant Consulting, fără numele unei persoane');
  await p.locator('[data-result]').screenshot({ path: L.SHOTS + '/10-radar-en-rezultat.png' }).catch(() => {});
  await L.human(p);
  const form = p.locator('form[action$="/en/radar/report"]');
  L.check(await form.count() === 1, 'formularul de raport trimite la /en/radar/report');
  await form.locator('input[name=email]').fill(email);
  await Promise.all([p.waitForLoadState('load'), form.locator('button[type=submit]').click()]);
  await p.waitForTimeout(1200);
  L.check(/has been sent to/.test(await p.locator('main').innerText()), 'confirmarea trimiterii este în engleză');
  L.check(L.sql(`SELECT lang FROM {p}contacts WHERE email = '${email}'`).trim() === 'en', 'contactul are limba „en” în CRM');
  const res = L.sql(`SELECT r.result FROM {p}diagnostic_results r JOIN {p}contacts c ON c.id = r.contact_id WHERE c.email = '${email}'`);
  L.check(/"lang":"en"/.test(res), 'rezultatul salvat reține limba engleză');
  L.cron();
  const m = L.mails(email).join('\n');
  L.check(/Your report: the Radiant Radar/i.test(m), 'subiectul raportului este în engleză');
  L.check(/Priority to check/.test(m) && /Action for the next 7 days/.test(m), 'conținutul raportului este în engleză');
  L.check(!L.PERSON_NAME.test(m), 'raportul pe e-mail nu conține numele unei persoane');

  // Radarul în română rămâne neschimbat
  await p.evaluate(() => sessionStorage.clear());
  await p.goto(L.BASE + '/radar');
  L.check(/Două minute despre cum funcționează firma ta/.test(await p.locator('.dx-step:not([hidden]) > legend').innerText()), 'Radarul în română își păstrează textele');
  const ro = await L.runRadar(p, { answers: 1 });
  L.check(!L.PERSON_NAME.test(ro) && /reprezentant Radiant Consulting/.test(ro), 'rezultatul în română: discuția cu un reprezentant Radiant Consulting, fără nume');
  const scan = await L.pagesWithPersonName(p, ['/radar', '/en/radar', '/abonare', '/en/subscribe', '/nu-exista', '/en/nu-exista']);
  L.check(scan.bad.length === 0, `regula „fără numele unei persoane pe site”: ${scan.checked} pagini în română și engleză verificate` + (scan.bad.length ? ': ' + scan.bad.join(', ') : ''));
  L.check(errs.length === 0, 'fără erori JavaScript' + (errs.length ? ': ' + errs.join(' | ') : ''));
  await b.close(); L.stopMail(); L.summary('traseul 10');
})();
