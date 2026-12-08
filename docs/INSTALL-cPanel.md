# Instalarea site-ului pe un hosting cu cPanel

Ghid pas cu pas pentru prima instalare. Durează 15–25 de minute. Nu e nevoie de cunoștințe de programare.

## Ce îți trebuie

- Un hosting cu cPanel, PHP **8.2 sau mai nou** și MariaDB / MySQL.
- Domeniul îndreptat spre hosting, cu certificat SSL activ (AutoSSL / Let's Encrypt din cPanel).
- Arhiva **`radiant-consulting-install-v1.2.0.zip`**.
- O căsuță de e-mail pentru trimiterea mesajelor (de exemplu `site@domeniul-tau.ro`), creată din cPanel → *Email Accounts*.

## 1. Verifică versiunea PHP

cPanel → **Select PHP Version** (sau *MultiPHP Manager*):

1. Alege PHP **8.2** sau **8.3**.
2. La *Extensions*, bifează: `pdo_mysql`, `mbstring`, `openssl`, `sodium`, `fileinfo`, `gd`, `dom`, `zip`, `intl` și `curl`.
3. Majoritatea sunt deja active. Instalatorul îți spune exact ce lipsește.

## 2. Creează baza de date

cPanel → **MySQL® Databases**:

1. *Create New Database*: de exemplu `radiant` (cPanel adaugă un prefix, rezultă ceva de tipul `cont_radiant`).
2. *Add New User*: de exemplu `radiant` cu o parolă lungă, generată. **Notează parola.**
3. *Add User To Database*: alege utilizatorul și baza, apoi bifează **ALL PRIVILEGES**.

Notează cele trei valori: numele bazei, utilizatorul și parola.

## 3. Încarcă arhiva

cPanel → **File Manager**:

1. Deschide `public_html`. Dacă site-ul e pe un subdomeniu, deschide în schimb folderul subdomeniului.
2. Dacă folderul are fișiere vechi, mută-le într-un folder de rezervă. Instalarea are nevoie de un folder curat.
3. **Upload** → alege `radiant-consulting-install-v1.2.0.zip`.
4. Selectează arhiva → **Extract**. Fișierele trebuie să ajungă direct în `public_html`, adică `public_html/index.php`, nu `public_html/radiant/index.php`.
5. Poți șterge arhiva după extragere.

> Fișierele ascunse (`.htaccess`) sunt necesare. Dacă nu le vezi în File Manager, activează *Settings → Show Hidden Files*.

## 4. Pornește instalatorul

Deschide în browser `https://domeniul-tau.ro/install/`.

**Dovada accesului la hosting.** Instalatorul cere un cod. Codul se află în fișierul `app/install-code.php` din File Manager: deschide-l cu *View* și copiază codul de forma `XXXX-XXXX-XXXX`.

- Așa ne asigurăm că doar cine are acces la cPanel poate instala site-ul.
- După 8 încercări greșite codul se schimbă și trebuie citit din nou.

Instalatorul trece prin pașii de mai jos.

1. **Verificarea serverului.** Afișează versiunea PHP, extensiile, drepturile de scriere și rescrierea adreselor (`mod_rewrite`). Toate rândurile obligatorii trebuie să fie verzi.
2. **Baza de date.** Completează serverul (de obicei `localhost`), numele bazei, utilizatorul și parola de la pasul 2. Prefixul tabelelor poate rămâne `rac_`.
   - Dacă baza conține deja tabele cu același prefix, instalatorul te întreabă ce faci cu ele. Le șterge doar dacă scrii `DA`.
3. **Site-ul.** Adresa site-ului este completată automat; verifică să înceapă cu `https://`. Completează numele firmei.
4. **Primul cont de administrator.** Completează numele, e-mailul și o parolă de cel puțin 12 caractere.
5. **Finalizare.** Instalatorul creează tabelele și conținutul inițial, apoi afișează **comanda pentru cron**.

**Unde se păstrează datele private.** Configurarea, jurnalele, copiile de siguranță și sesiunile se păstrează **în afara** `public_html` dacă hostingul permite (folderul `radiant_data_...` de lângă `public_html`). Altfel rămân în `app/storage`, protejat de `.htaccess`.

După instalare, `/install/` se blochează automat: răspunde cu 403 și nu poate fi rulat din nou.

## 5. Configurează cron (obligatoriu)

Fără cron nu pleacă e-mailurile: notificări, rapoarte, confirmări de abonare, campanii. Nu rulează nici curățarea datelor vechi.

1. cPanel → **Cron Jobs** → *Add New Cron Job*.
2. *Common Settings*: **Once Per Five Minutes** (`*/5 * * * *`).
3. *Command*: copiază exact comanda afișată de instalator. Comanda apare și în administrare → *Stare sistem*. Arată de obicei așa:

   ```bash
   /usr/local/bin/php /home/CONT/public_html/app/cli/cron.php >/dev/null 2>&1
   ```

4. Dacă hostingul nu permite rularea PHP din linia de comandă, folosește varianta web afișată tot acolo. Conține un cod secret, de exemplu:

   ```bash
   wget -q -O /dev/null "https://domeniul-tau.ro/cron/COD-SECRET"
   ```

În 5–10 minute, *Stare sistem* trebuie să arate „Cron a rulat acum câteva minute”.

## 6. Primii pași în administrare

Intră la `https://domeniul-tau.ro/admin`.

1. **Verificarea în doi pași** este obligatorie pentru administrator. Scanează codul QR cu Google Authenticator, Microsoft Authenticator, 1Password sau Bitwarden.
   - **Salvează cele 10 coduri de recuperare** într-un loc sigur.
2. **Setări → E-mail**: serverul SMTP din cPanel → *Email Accounts* → *Connect Devices*. De obicei:
   - server `mail.domeniul-tau.ro`, port `465` (SSL) sau `587` (TLS);
   - utilizatorul este adresa completă de e-mail.

   Apasă **Trimite e-mail de test**.
3. **Setări**: completează datele firmei (CUI, nr. Registrul Comerțului, sediu), e-mailul și telefonul de contact. Alege și cine primește notificările pentru solicitări noi.
4. **Paginile legale** (confidențialitate, cookie-uri) sunt marcate „de completat și validat juridic”. Completează-le cu un specialist, apoi bifează „validat juridic” în editor.
5. **Stare sistem → Lista de verificare pentru lansare**: rezolvă toate rândurile marcate.

## Probleme frecvente

| Simptom | Cauză probabilă | Soluție |
|---|---|---|
| Pagină albă sau „500” la `/install/` | Versiune PHP prea veche | Selectează PHP 8.2+ (pasul 1) |
| Instalatorul spune că rescrierea adreselor nu funcționează | `.htaccess` lipsește sau `mod_rewrite` e oprit | Verifică dacă `.htaccess` a fost extras; cere hostingului activarea `mod_rewrite` |
| „Nu mă pot conecta la baza de date” | Utilizatorul nu e adăugat la bază sau numele nu are prefixul cPanel | Refă pasul 2.3; folosește numele complete (cu prefix) |
| E-mailurile rămân „în coadă” | Cron nu rulează sau SMTP nu e configurat | Pașii 5 și 6.2; vezi *Jurnal e-mailuri* pentru eroarea exactă |
| Am pierdut telefonul cu aplicația de autentificare | — | Folosește un cod de recuperare. Dacă nu le ai, alt administrator îți poate reseta verificarea din *Utilizatori* |
| Site-ul arată „în mentenanță” după o actualizare eșuată | Actualizarea a fost întreruptă | Vezi `docs/UPDATES-DEVELOPER.md`, secțiunea „Recuperare” (`/recover/`) |

## Actualizări ulterioare

Versiunile noi vin ca arhive **semnate** `radiant-consulting-update-vX.Y.Z.zip`:

- **Nu** se încarcă prin File Manager. Se încarcă din administrare → **Actualizări**.
- Sistemul verifică semnătura și face automat o copie de siguranță.
- Dacă ceva nu merge, revine automat la versiunea anterioară.
