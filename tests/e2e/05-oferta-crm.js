// Traseul 5: cerere de ofertă → notificare → fișă CRM → responsabil și termen → actualizare etapă.
const L = require('./lib');
(async () => {
  console.log('# 5. Cerere de ofertă → notificare → fișă CRM → responsabil, termen, etapă');
  L.startMail();
  const t = Date.now(), email = `oferta-${t}@example.test`, company = `Firma Test ${t} SRL`;
  const b = await L.browser();
  const p = await (await b.newContext({ ...L.devices['iPhone 13'] })).newPage(); const errs = L.errorsOf(p);
  // 1. Vizitatorul trimite cererea de pe telefon
  await p.goto(L.BASE + '/solicita-oferta');
  await p.selectOption('#f-service', { index: 1 });
  await p.fill('#f-name', 'Ioana Test'); await p.fill('#f-company', company); await p.fill('#f-email', email);
  await p.fill('#f-message', 'Ofertele noastre se pierd după primul e-mail. Vrem un proces de urmărire.');
  await L.human(p);
  await Promise.all([p.waitForLoadState('load'), p.click('main form button[type=submit]')]);
  const body = await p.textContent('main');
  L.check(/Cererea a fost trimisă/.test(body), 'vizitatorul vede confirmarea trimiterii');
  const cid = L.sql(`SELECT id FROM {p}contacts WHERE email = '${email}'`);
  L.check(!!cid, 'contactul este creat în CRM');
  L.check(L.sql(`SELECT type FROM {p}requests WHERE contact_id = ${cid || 0}`) === 'offer', 'solicitarea este înregistrată ca cerere de ofertă');
  L.check(L.sql(`SELECT marketing_status FROM {p}contacts WHERE id = ${cid || 0}`) === 'none', 'fără bifă de marketing → nu este abonat');
  // 2. Notificarea către echipă pleacă la rularea cron
  L.cron();
  const note = L.mails('echipa@example.test').find(m => m.includes(company));
  L.check(!!note, 'echipa primește notificarea cu numele firmei');
  L.check(!!note && /\/admin\/contacte\/\d+/.test(note), 'notificarea conține linkul spre fișa CRM');
  L.check(L.mails(email).length === 0, 'solicitantul nu primește e-mailuri nesolicitate (confirmarea e pe ecran)');
  // 3. Consultantul comercial deschide fișa, setează responsabil, următorul pas și termenul
  const salesEmail = 'e2e-sales@example.test';
  const sales = await (await b.newContext()).newPage(); const errs2 = L.errorsOf(sales);
  await L.login(sales, L.ensureUser(salesEmail, 'sales'));
  await sales.goto(L.BASE + '/admin/solicitari');
  L.check((await sales.textContent('main')).includes(company), 'cererea apare în lista de solicitări');
  await sales.goto(L.BASE + '/admin/contacte/' + cid);
  L.check((await sales.textContent('main')).includes('Ofertele noastre se pierd'), 'fișa arată mesajul solicitării');
  const salesId = L.sql(`SELECT id FROM {p}users WHERE email = '${salesEmail}'`);
  const due = new Date(Date.now() + 2 * 86400e3).toISOString().slice(0, 10);
  await sales.selectOption('#f-owner_id', salesId);
  await sales.fill('#f-next_action', 'Sun pentru a programa discuția');
  await sales.fill('#f-next_action_due', due);
  await Promise.all([sales.waitForLoadState('load'), sales.click('form:has(input[value=pipeline]) button[type=submit]')]);
  const row = L.sql(`SELECT CONCAT_WS('|', owner_id, next_action, next_action_due) FROM {p}contacts WHERE id = ${cid}`);
  L.check(row === `${salesId}|Sun pentru a programa discuția|${due}`, 'responsabilul, următorul pas și termenul sunt salvate');
  // 4. Administratorul mută contactul în etapa următoare
  const admin = await (await b.newContext()).newPage(); const errs3 = L.errorsOf(admin);
  await L.login(admin, L.ensureUser('e2e-admin@example.test', 'admin'));
  await admin.goto(L.BASE + '/admin/contacte/' + cid);
  const before = L.sql(`SELECT stage_id FROM {p}contacts WHERE id = ${cid}`);
  const next = L.sql(`SELECT id FROM {p}pipeline_stages WHERE active = 1 AND id <> ${before || 0} AND kind = 'open' ORDER BY sort LIMIT 1 OFFSET 1`);
  await admin.selectOption('#f-stage_id', next);
  await Promise.all([admin.waitForLoadState('load'), admin.click('form:has(input[value=pipeline]) button[type=submit]')]);
  L.check(L.sql(`SELECT stage_id FROM {p}contacts WHERE id = ${cid}`) === next, 'etapa este actualizată');
  L.check(L.sql(`SELECT owner_id FROM {p}contacts WHERE id = ${cid}`) === salesId, 'schimbarea etapei păstrează responsabilul');
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}contact_notes WHERE contact_id = ${cid} AND kind = 'stage'`)) >= 1, 'schimbarea etapei apare în istoricul fișei');
  // 5. Starea solicitării
  await admin.selectOption('form.crm-status select', 'in_progress');
  if (await admin.locator('form.crm-status button').count()) await Promise.all([admin.waitForLoadState('load'), admin.click('form.crm-status button')]);
  else await admin.waitForLoadState('load');
  await admin.waitForTimeout(500);
  L.check(L.sql(`SELECT status FROM {p}requests WHERE contact_id = ${cid}`) === 'in_progress', 'solicitarea trece în „În lucru”');
  await sales.goto(L.BASE + '/admin');
  L.check((await sales.textContent('main')).includes('Sun pentru a programa'), 'pasul următor apare pe panoul responsabilului');
  await sales.goto(L.BASE + '/admin/contacte?responsabil=' + salesId);
  L.check((await sales.textContent('main')).includes(company), 'filtrul „responsabil” găsește contactul');
  L.check([...errs, ...errs2, ...errs3].length === 0, 'fără erori JavaScript');
  await b.close(); L.stopMail(); L.summary('traseul 5');
})();
