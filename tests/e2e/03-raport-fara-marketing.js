// Traseul 3: solicitare raport fără marketing → raport trimis → contact exclus din campanii.
const L = require('./lib');
(async () => {
  console.log('# 3. Raport pe e-mail fără acord de marketing');
  L.startMail();
  const email = `raport-${Date.now()}@example.test`;
  const b = await L.browser(); const p = await (await b.newContext()).newPage(); const errs = L.errorsOf(p);
  await p.goto(L.BASE + '/radar?alegere=decizii');
  await L.runRadar(p, { answers: 0, finance: { rev: '3.000.000', prof: '240.000', emp: '20' } });
  await L.human(p);
  const form = p.locator('form[action$="/radar/raport"]');
  await form.locator('input[name=email]').fill(email);
  L.check(!(await form.locator('input[name=marketing]').isChecked()), 'bifa de marketing este nebifată implicit');
  await Promise.all([p.waitForLoadState('load'), form.locator('button[type=submit]').click()]);
  await p.waitForTimeout(1200);
  const body = await p.locator('main').innerText();
  L.check(/trimis|primești|verifică/i.test(body), 'confirmare afișată după trimitere');
  const c = L.sql(`SELECT id, marketing_status FROM {p}contacts WHERE email = '${email}'`).split('\t');
  L.check(c.length === 2, 'contactul a fost creat în CRM');
  L.check(c[1] === 'none', 'statutul de marketing rămâne „none” (fără abonare): ' + c[1]);
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}requests WHERE contact_id = ${c[0]} AND type = 'diagnostic_report'`)) === 1, 'solicitarea „raport” este înregistrată');
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}diagnostic_results r JOIN {p}contacts c ON c.id = r.contact_id WHERE c.email = '${email}'`)) === 1, 'rezultatul este salvat cu versiunea definiției');
  L.cron();
  const sent = L.mails(email);
  L.check(sent.length >= 1, 'raportul a ajuns la adresa persoanei (server SMTP de test)');
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}consents WHERE contact_id = ${c[0]} AND purpose = 'marketing'`)) === 0, 'niciun consimțământ de marketing înregistrat');
  // Eligibilitate pentru campanii: contactul nu apare în audiența „toți abonații”
  const eligible = L.php(`echo json_encode(Radiant\\Marketing\\Consent::eligible($app->db()->one('SELECT * FROM {p}contacts WHERE id = ${c[0]}')));`);
  L.check(eligible.trim() === 'false', 'contactul NU este eligibil pentru campanii');
  const aud = L.php(`echo json_encode(in_array(${c[0]}, array_map('intval', array_column(Radiant\\Marketing\\Campaigns::audience(['all_subscribers' => true]), 'id')), true));`);
  L.check(aud.trim() === 'false', 'contactul nu apare în audiența campaniilor');
  L.check(errs.length === 0, 'fără erori JavaScript');
  await b.close(); L.stopMail(); L.summary('traseul 3');
})();
