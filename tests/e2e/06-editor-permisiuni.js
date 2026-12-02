// Traseul 6: editorul publică o pagină și nu poate accesa datele financiare ale contactelor.
const L = require('./lib');
(async () => {
  console.log('# 6. Editorul publică o pagină, fără acces la datele financiare');
  L.php(`Radiant\\Security\\RateLimiter::clear('login_ip', '127.0.0.1');`);
  const t = Date.now(), slug = `pagina-test-${t}`, title = `Pagină de test ${t}`;
  const b = await L.browser(); const p = await (await b.newContext()).newPage(); const errs = L.errorsOf(p);
  await L.login(p, L.ensureUser('e2e-editor@example.test', 'editor'));
  // 1. Meniul arată doar zonele permise
  const nav = await p.textContent('nav, .adm-nav');
  L.check(/Conținut/.test(nav), 'meniul editorului conține „Conținut”');
  L.check(!/Contacte|Solicitări|Marketing|Utilizatori|Setări/.test(nav), 'meniul nu arată CRM, marketing, utilizatori sau setări');
  // 2. Creează și publică o pagină
  await p.goto(L.BASE + '/admin/continut/nou/page');
  await p.fill('#f-title', title); await p.fill('#f-slug', slug);
  await Promise.all([p.waitForURL(/continut\/\d+/), p.click('main form button[type=submit]')]);
  await p.fill('textarea[name="c[blocks][0][html]"]', `<p>Conținut publicat de editor ${t}.</p><script>alert(1)</script>`);
  await Promise.all([p.waitForLoadState('load'), p.click('#page-form button[value=publish] >> nth=0')]);
  const pub = await (await b.newContext()).newPage();
  const res = await pub.goto(L.BASE + '/' + slug);
  L.check(res.status() === 200, `pagina publicată răspunde 200 la /${slug}`);
  const html = await pub.content();
  L.check(html.includes(`Conținut publicat de editor ${t}`), 'vizitatorul vede textul publicat');
  L.check(!html.includes('<script>alert(1)</script>'), 'scriptul introdus în editor este eliminat la publicare');
  L.check(L.sql(`SELECT status FROM {p}pages WHERE slug = '${slug}'`) === 'published', 'starea paginii este „publicată”');
  // 3. Nu poate deschide nimic din CRM sau date financiare
  const resultId = L.sql(`SELECT id FROM {p}diagnostic_results ORDER BY id DESC LIMIT 1`) || '1';
  const contactId = L.sql(`SELECT id FROM {p}contacts ORDER BY id DESC LIMIT 1`) || '1';
  const blocked = ['/admin/contacte', `/admin/contacte/${contactId}`, `/admin/contacte/${contactId}/export`, `/admin/diagnostice/${resultId}`,
    '/admin/solicitari', '/admin/export', '/admin/marketing', '/admin/utilizatori', '/admin/setari', '/admin/actualizari'];
  for (const u of blocked) {
    const r = await p.goto(L.BASE + u);
    L.check(r.status() === 403, `${u} → ${r.status()} (blocat)`);
  }
  // Datele financiare nu apar nici pe panoul principal
  await p.goto(L.BASE + '/admin');
  const dash = await p.textContent('main');
  L.check(!/cifra de afaceri|profit|RON|EUR/i.test(dash), 'panoul principal al editorului nu conține date financiare');
  // Nici o cerere POST directă (fără interfață) nu trece
  const csrf = await p.locator('input[name=_csrf]').first().getAttribute('value').catch(() => null);
  const post = await p.request.post(L.BASE + `/admin/contacte/${contactId}`, { form: { _csrf: csrf || '', action: 'note', kind: 'note', body: 'x' } });
  L.check(post.status() === 403, `POST direct pe fișa unui contact → ${post.status()}`);
  // Un formular la care editorul are drept, trimis fără token CSRF, este respins
  const noCsrf = await p.request.post(L.BASE + '/admin/continut/nou/page', { form: { title: 'Fără token', slug: `fara-token-${t}` } });
  L.check(noCsrf.status() === 400 && L.sql(`SELECT COUNT(*) FROM {p}pages WHERE slug = 'fara-token-${t}'`) === '0', `POST fără token CSRF → ${noCsrf.status()}, nimic creat`);
  // 4. Acțiunea a fost înregistrată în jurnalul de audit
  L.check(Number(L.sql(`SELECT COUNT(*) FROM {p}audit_log WHERE action LIKE 'page.publish%' AND entity_id = (SELECT id FROM {p}pages WHERE slug = '${slug}')`)) >= 1, 'publicarea apare în jurnalul de audit');
  L.check(errs.length === 0, 'fără erori JavaScript');
  await b.close(); L.summary('traseul 6');
})();
