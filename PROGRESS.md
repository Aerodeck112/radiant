# Radiant Advanced Consulting — progres implementare

Legendă: [x] făcut și verificat (test executat) · [~] făcut, verificat parțial · [ ] de făcut

Rezultatele detaliate sunt în [docs/TEST-REPORT.md](docs/TEST-REPORT.md).

## Fundație
- [x] Mediu de test: PHP 8.3.6, MariaDB, Apache (container Ubuntu 24.04)
- [x] Fonturi Instrument Serif + Instrument Sans (OFL), subset românesc woff2, găzduite local
- [x] Nucleu PHP: router, request/response, DB, view, setări, securitate (teste unitare: rute, sanitizare, TOTP, parole)
- [x] Schema DB, migrații versionate, conținut inițial
- [x] Instalator `/install/` cu dovada accesului la hosting (traseul E2E 7)

## Site public
- [x] Layout, identitate vizuală, logoul oficial (antet, subsol, admin, e-mailuri, iconițe), CSS, JS, animații cu „reducerea mișcării”
- [x] Prima pagină după conceptul „Homepage V2”: manifestul în primul ecran și 9 secțiuni numerotate (Filosofie, Efect, Reflecție, Business Lab, Consultanță, Metodologie, Diferență, Perspective, Discuție), animate, cu „reducerea mișcării” (traseele 1 și 9)
- [x] Întrebarea interactivă (secțiunea Reflecție): 4 alegeri, lumina pe razele mărcii, funcționează fără JS (traseul 1)
- [x] Radarul Radiant: diagnostic, motor determinist, rezultat fără e-mail, acțiuni (traseele 1–3)
- [x] Pagini: filosofie, consultanță (8 domenii; 4 domenii + partea de marketing au doar textul din concept, marcate „de completat”), metodologie (6 etape), Business Lab, programe, despre, perspective, contact, ofertă, pagini legale
- [x] Adresele din prima versiune trimit 301 la cele noi (teste unitare + traseul 1)
- [ ] De la client: textele domeniilor „de completat”, cele 3 articole propuse (ciorne), instrumentele Business Lab 2–4, adresa LinkedIn, pagina „Termeni și condiții” (text juridic)
- [x] Fișa de urmărire a ofertelor (exemplu demonstrativ)
- [x] SEO: sitemap, robots, canonical, Open Graph, JSON-LD, 404, redirecționări; Lighthouse 100

## Administrare
- [x] Autentificare, 2FA TOTP, coduri de recuperare, resetarea parolei, blocare după încercări greșite
- [x] Panou, CRM, solicitări, notițe, etape (traseul 5)
- [x] Conținut: pagini, prima pagină, meniuri, imagini, logo, previzualizare / ciornă / publicare (traseele 6–7)
- [x] Editor pentru întrebările Radarului, cu versiuni
- [x] Utilizatori și roluri: administrator, consultant comercial, editor (traseul 6)
- [x] Setări SMTP, test, stare sistem, cron
- [x] Export CSV protejat
- [x] Marketing: liste, segmente, șabloane, campanii, dublă confirmare, dezabonare, coadă cron (traseul 4)
- [x] Confidențialitate: retenție, export, ștergere, audit

## Actualizări și livrare
- [x] Actualizări semnate Ed25519: staging, backup, mentenanță, migrații, revenire automată, `/recover/` (traseele 7–8)
- [x] Instrumente pentru dezvoltator: keygen, build, semnare, pachete de test
- [x] ZIP de instalare v1.0.0 și ZIP de actualizare v1.0.1
- [x] Teste unitare și E2E (9 trasee), capturi la 360/390/768/1440, Lighthouse
- [x] Documentație: instalare cPanel, manual de administrare, ghid de actualizări, raport de teste, listă de lansare
