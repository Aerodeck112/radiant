# Radiant Advanced Consulting — site și administrare

Site de prezentare pentru Radiant Advanced Consulting SRL: business coaching, organizare, sisteme de lucru și vânzări. Include diagnosticul interactiv **Radarul Radiant** și un panou de administrare propriu, cu:
- CRM;
- editor de conținut;
- versiuni ale diagnosticului;
- e-mail marketing cu dublă confirmare;
- roluri;
- actualizări semnate;
- site în română și engleză (`/en/…`), cu Radarul în ambele limbi;
- Business Lab: Maturity Assessment, Business Simulators și Business Benchmark (date Eurostat), fără cont și fără stocare;
- mod de mentenanță.

PHP 8.2+ fără framework și fără dependențe Composer, MariaDB / MySQL, Apache cu `mod_rewrite`. Este gândit pentru hosting partajat cu cPanel.

## Ce se livrează

| Fișier | Pentru ce |
|---|---|
| `releases/radiant-consulting-install-v1.2.0.zip` | **Doar pentru un site nou**: se încarcă prin **cPanel → File Manager** și se rulează `/install/` |
| `releases/radiant-consulting-update-v1.2.0.zip` | **Pentru site-ul deja instalat** (1.0.0, 1.0.1 sau 1.1.0): se încarcă **din administrare → Actualizări**; datele rămân |

Arhivele nu sunt în git; se construiesc cu instrumentele de mai jos.

## Documentație

- [Instalare pe cPanel](docs/INSTALL-cPanel.md)
- [Manual de administrare](docs/ADMIN-MANUAL.md)
- [Regulile Radarului](docs/REGULI-DIAGNOSTIC.md)
- [Actualizări — ghid pentru dezvoltator](docs/UPDATES-DEVELOPER.md)
- [Raport de testare](docs/TEST-REPORT.md)
- [Lista de verificare pentru lansare](docs/LAUNCH-CHECKLIST.md)
- [Istoricul versiunilor](CHANGELOG.md)

## Structura

```
site/                 rădăcina publică (conținutul arhivei de instalare)
  index.php           punctul de intrare
  .htaccess           rescriere adrese, antete de securitate, blocarea fișierelor interne
  install/            instalatorul (se blochează după instalare)
  recover/            recuperare după o actualizare eșuată (cod din configurația privată)
  assets/             CSS, JS, fonturi (Instrument Serif / Sans, OFL), imagini
  app/
    src/              cod (namespace Radiant\)
    views/            șabloane PHP (public, admin, e-mail)
    migrations/       migrații versionate
    seed/             conținutul inițial și definiția v1 a Radarului
    cli/cron.php      sarcinile programate
tools/                build.php, build-update.php, sign-update.php, keygen.php, images/
tests/run.php         teste unitare
tests/e2e/            cele 9 trasee E2E, pachete de test, server SMTP de test
docs/                 documentație și capturi de ecran
```

Datele private (configurare, jurnale, copii de siguranță, sesiuni) stau **în afara** rădăcinii publice când hostingul permite (`../radiant_data_<domeniu>`). Altfel stau în `app/storage`, protejat de `.htaccess`.

## Comenzi pentru dezvoltator

```bash
php tests/run.php
```

```bash
php tools/build.php
```

```bash
php tools/keygen.php
```

```bash
php tools/build-update.php --from=03a503c --version=1.2.0 --min-version=1.0.0 --changelog=tools/changelogs/1.2.0.txt
```

```bash
php tools/benchmark-data.php
```

```bash
python3 tools/images/logo.py
```

```bash
node tools/images/generate.js
```

```bash
sh tests/e2e/pregatire-pachete.sh
```

```bash
sh tests/e2e/run-all.sh
```

- `php tests/run.php` rulează testele unitare.
- `sh tests/e2e/pregatire-pachete.sh` construiește arhiva de instalare, actualizarea semnată la versiunea curentă, versiunile 1.0.0 livrate (refăcute din git, pentru testele de actualizare), actualizarea de test 1.0.1 și pachetele de test (invalide sau care eșuează intenționat).
- `sh tests/e2e/run-all.sh` rulează cele 14 trasee E2E (Playwright; traseul 12 de cinci ori, câte o dată pentru fiecare variantă livrată: 1.0.0 în două variante, cu sau fără 1.0.1, și 1.1.0). Mediul de test este descris în [raportul de testare](docs/TEST-REPORT.md). Traseele 7, 12 și 13 **șterg complet** instalarea și baza de date de test de pe `:8081`.
- `php tools/build.php` construiește arhiva de instalare.
- `php tools/keygen.php` generează cheia de semnare, o singură dată. Cheia privată rămâne în `keys/`, care nu intră în git.
- `php tools/benchmark-data.php` descarcă datele Eurostat pentru Business Benchmark (`site/app/data/benchmark-ro.php`).
- `php tools/build-update.php` construiește și semnează o actualizare. Detalii în [ghidul de actualizări](docs/UPDATES-DEVELOPER.md).
- `python3 tools/images/logo.py` regenerează, din `tools/images/source/logo-radiant-original.jpg`, variantele logoului, marca, favicon-ul și iconițele; apoi `node tools/images/generate.js` regenerează imaginea de partajare și manifestul.

## Principii

- Nicio informație inventată: fără testimoniale, cifre, clienți sau fotografii nereale. Secțiunile fără conținut real rămân ascunse.
- Fără cookie-uri pe site-ul public și fără instrumente de analiză care primesc date financiare.
- Totul funcționează fără JavaScript. Animațiile respectă „reducerea mișcării” din sistemul de operare.
- Securitate:
  - CSP strict, fără scripturi sau stiluri inline;
  - CSRF pe toate formularele;
  - verificare în doi pași obligatorie pentru administratori;
  - permisiuni verificate pe server;
  - export CSV protejat împotriva formulelor;
  - actualizări semnate Ed25519.
