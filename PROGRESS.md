# Radiant Advanced Consulting — progres implementare

Legendă: [x] făcut și verificat · [~] făcut, de verificat · [ ] de făcut

## Fundație
- [x] Mediu de test: PHP 8.3.6, MariaDB, Apache (container Ubuntu 24.04)
- [x] Fonturi Instrument Serif + Instrument Sans (OFL; înlocuiesc Gloock + Barlow la cererea clientului), subset românesc woff2, găzduite local
- [ ] Nucleu PHP (router, request/response, DB, view, setări, securitate)
- [ ] Schema DB + migrații versionate + conținut inițial
- [ ] Instalator /install cu dovadă de acces la hosting

## Site public
- [ ] Layout, identitate vizuală, simbol R vectorial, CSS, JS
- [ ] Primul ecran conversațional (4 opțiuni, raze, fără JS funcțional)
- [ ] Radarul Radiant (diagnostic + motor determinist + rezultat + acțiuni)
- [ ] Pagini: servicii (5), cum lucrăm, programe, despre, resurse, contact, ofertă, legale
- [ ] Fișa de urmărire a ofertelor (exemplu demonstrativ)
- [ ] SEO: sitemap, robots, canonical, OG, JSON-LD, 404, redirecționări

## Administrare
- [ ] Autentificare, 2FA TOTP, coduri recuperare, resetare parolă, blocare încercări
- [ ] Dashboard, mini-CRM, solicitări, notițe, etape
- [ ] Conținut: pagini, homepage, meniuri, media, logo, previzualizare/ciornă/publicare
- [ ] Editor diagnostic cu versiuni
- [ ] Utilizatori și roluri (admin, consultant comercial, editor)
- [ ] Setări SMTP, test, stare sistem, cron
- [ ] Export CSV protejat
- [ ] Marketing: liste, segmente, șabloane, campanii, double opt-in, dezabonare, coadă cron
- [ ] Confidențialitate: retenție, export, ștergere, audit

## Actualizări și livrare
- [ ] Updater semnat Ed25519, staging, backup, mentenanță, migrații, rollback, recuperare
- [ ] Instrumente dezvoltator: keygen, build, semnare
- [ ] ZIP v1.0.0 instalare + ZIP v1.0.1 update
- [ ] Teste unitare + E2E (9 trasee) + capturi 360/390/768/1440 + Lighthouse
- [ ] Documentație: instalare cPanel, manual admin, ghid actualizări, raport teste, listă lansare
