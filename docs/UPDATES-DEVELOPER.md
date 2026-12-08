# Actualizări semnate — ghid pentru dezvoltator

Site-ul instalat acceptă doar pachete semnate cu cheia privată a dezvoltatorului. Administratorul încarcă arhiva în **Administrare → Actualizări**. Sistemul o verifică, face backup și o aplică. Dacă ceva nu merge, revine automat la versiunea anterioară.

## 1. Cheile (o singură dată)

```bash
php tools/keygen.php
```

- **Cheia privată:** `keys/update-signing.key`, cu permisiuni 0600.
  - `keys/` este în `.gitignore`. Cheia nu intră niciodată în `site/`, în depozit sau într-o arhivă; `build-update.php` refuză orice fișier care o conține.
  - Păstrează o copie offline, de exemplu într-un manager de parole.
- **Cheia publică:** `site/app/config/update-public-key.php`. Intră în arhiva de instalare.
  - `tools/build.php` refuză să construiască arhiva fără ea.
- **Dacă pierzi cheia privată:** site-urile instalate nu mai pot primi actualizări prin panou. Soluția este înlocuirea manuală a fișierului cu cheia publică prin cPanel, apoi semnarea cu cheia nouă.
- **Rotirea cheii:** `keygen.php --force` creează o pereche nouă. Livrează noul fișier de cheie publică într-un pachet semnat încă cu cheia veche, apoi semnează următoarele pachete cu cheia nouă.

## 2. Construirea unui pachet

```bash
php tools/build-update.php --from=<versiunea instalată> --to=site --overlay=<director> --version=1.2.0
```

Opțiunile:
- `--from`: versiunea de la client.
  - Poate fi un director, de exemplu arhiva de instalare livrată, dezarhivată.
  - Poate fi o referință git (tag sau commit). Din ea se ia directorul `site/`.
- `--to`: noua versiune. Implicit este `site`.
- `--overlay`: opțional. Fișierele lui au prioritate față de `--to`. Un `changelog.txt` din rădăcina lui devine lista de noutăți.
  - Alternativa este `--changelog=fisier.txt`, cu câte o noutate pe rând.
- `--min-version`: implicit, versiunea din `--from`.
- `--out`: calea arhivei. Implicit `releases/radiant-consulting-update-v<versiune>.zip`.

Instrumentul procedează astfel:
- compară sumele sha256;
- include fișierele noi sau modificate;
- listează la ștergere fișierele care au dispărut;
- detectează migrațiile noi (`app/migrations/NNNN_*.php`);
- semnează manifestul;
- verifică semnătura cu cheia publică din site.

Excluderi:
- Nu intră niciodată în pachet: `app/storage-path.php`, `app/config.php`, `uploads/`, codurile instalatorului, jurnalele.
- Legăturile simbolice sunt ignorate.

Pentru a semna din nou un manifest editat manual (rar):

```bash
php tools/sign-update.php cale/manifest.json
```

### Actualizarea 1.1.0 (site bilingv, mentenanță)

Clientul poate avea instalată oricare dintre versiunile 1.0.0 livrate: cea dinaintea primei pagini v2 (`03a503c`, apoi `cfebe78` cu logoul) sau cea cu prima pagină v2 (`86203be`), eventual cu actualizarea de test 1.0.1. Pachetul se construiește de la **cea mai veche** (`03a503c`). Astfel cuprinde toate fișierele schimbate de atunci, iar peste o versiune mai nouă fișierele deja identice se rescriu fără efect:

```bash
php tools/build-update.php --from=03a503c --version=1.1.0 --min-version=1.0.0 --changelog=tools/changelogs/1.1.0.txt
```

Rezultatul este `releases/radiant-consulting-update-v1.1.0.zip`: 109 fișiere, 2 ștergeri (`favicon.svg` și `og-default.png` din prima versiune; ștergerea unui fișier care lipsește este ignorată), migrația `0003_bilingv`.

Migrația `0003_bilingv` este idempotentă. Ea:
- adaugă `pages.slug_en` și `contacts.lang`;
- apelează `Radiant\Upgrade::toV110()`, care:
  - completează conținutul care lipsește;
  - adaugă traducerile în engleză paginilor (paginile editate de client își păstrează textul și primesc doar engleza);
  - aduce prima pagină la structura v2 pe site-urile vechi (cea veche rămâne în istoric);
  - adaugă etichetele în engleză în meniuri;
  - adaugă textele în engleză ale Radarului. Ele intră direct în versiunea publicată dacă aceasta e neschimbată; altfel, într-o ciornă nouă.

Traseul E2E 12 aplică pachetul peste fiecare variantă livrată (`tests/e2e/run-all.sh`).

### Actualizarea 1.2.0 (instrumentele Business Lab)

Se construiește tot de la cea mai veche versiune 1.0.0 livrată, ca să se aplice peste 1.0.0, 1.0.1 și 1.1.0:

```bash
php tools/build-update.php --from=03a503c --version=1.2.0 --min-version=1.0.0 --changelog=tools/changelogs/1.2.0.txt
```

Rezultatul este `releases/radiant-consulting-update-v1.2.0.zip`: 121 de fișiere, 2 ștergeri, migrațiile `0003_bilingv` și `0004_business_lab`. Peste un site 1.1.0, migrația `0003_bilingv` este deja înregistrată și nu mai rulează.

Migrația `0004_business_lab` nu schimbă structura bazei de date. Ea apelează `Radiant\Upgrade::toV120()`, care:
- completează adresa cardurilor Maturity Assessment, Business Simulators și Business Benchmark care nu au adresă, în `home`, `home_en` și în ciornele lor (o adresă completată de client rămâne);
- înlocuiește nota „în dezvoltare” și descrierea SEO a paginii Business Lab doar dacă sunt exact textele inițiale (`Upgrade::LAB_TEXTS`).

Traseul E2E 12 aplică pachetul peste fiecare variantă livrată, inclusiv 1.1.0 (`tests/e2e/run-all.sh`).

### Datele Business Benchmark (Eurostat)

`site/app/data/benchmark-ro.php` se generează, nu se editează manual:

```bash
php tools/benchmark-data.php            # ultimul an publicat
php tools/benchmark-data.php --year=2024
```

Scriptul descarcă din API-ul Eurostat (fără cheie):
- `sbs_sc_ovw`: statistica structurală a întreprinderilor pe clase de mărime, pentru România: întreprinderi, persoane ocupate, cifra de afaceri netă pe persoană, costul muncii pe persoană, productivitatea aparentă a muncii, rata brută a excedentului din exploatare;
- `ert_bil_eur_a`: cursul mediu anual EUR/RON pentru același an.

Sunt păstrate secțiunile și diviziunile CAEN/NACE și clasele de mărime `TOTAL`, `0-9`, `10-19`, `20-49`, `50-249`, `GE250`. Valorile confidențiale rămân `null`, iar site-ul trece atunci la nivelul mai larg. Denumirile românești ale diviziunilor sunt în `site/app/data/caen-ro.php` (CAEN Rev. 2). Dacă Eurostat trece la NACE Rev. 2.1 (coduri noi), lista trebuie revăzută.

Licență: CC BY 4.0, cu sursa citată pe pagină. După reîmprospătare: rulează testele unitare (grupul *Business Benchmark*), apoi construiește o actualizare.

### Pachetul de test v1.0.1

Conținutul se află în `tests/e2e/fixtures/update-1.0.1/` (overlay):
- `app/version.php` = 1.0.1;
- migrația `0002_release_101`: index pe `requests.created_at` și setarea implicită `updates.keep_backups`;
- `app/release-notes.php`: schimbarea vizibilă, adică „Ce este nou în versiunea 1.0.1” în pagina Actualizări.

`sh tests/e2e/pregatire-pachete.sh` îl construiește peste versiunea 1.0.0 cu prima pagină v2, refăcută din git, în `tests/e2e/.packages/update-1.0.1.zip`.

## 3. Formatul pachetului

```
manifest.json   descrierea (octeții exacți sunt semnați)
manifest.sig    semnătura Ed25519 detașată, base64
files/<cale>    fișierele, cu căi relative la rădăcina site-ului
```

Exemplu de `manifest.json`:

```json
{
  "format": 1,
  "app": "radiant-consulting",
  "version": "1.0.1",
  "min_version": "1.0.0",
  "created_at": "2026-12-02T20:22:33+00:00",
  "changelog": ["…"],
  "files": [{"path": "app/version.php", "sha256": "…", "size": 50}],
  "delete": [],
  "migrations": ["0002_release_101"]
}
```

## 4. Verificarea pe site (`Radiant\Update\Package`)

Ordinea contează: nimic din manifest nu este folosit înainte de verificarea semnăturii.

1. **Arhiva.** Limite: 50 MB, maximum 5.000 de intrări, 150 MB dezarhivat.
   - Arhiva poate conține doar `manifest.json`, `manifest.sig` și `files/…`.
   - Se respinge orice legătură simbolică.
2. **Căile.**
   - Sunt permise doar `index.php`, `.htaccess`, `robots.txt`, `favicon.ico`, `app/…`, `assets/…`, `install/…`, `recover/…`.
   - Sunt interzise: `app/storage-path.php`, `app/config.php`, `app/storage/`, codurile instalatorului, `uploads/`, `..`, căile absolute, fișierele ascunse (cu excepția `.htaccess`).
3. **Semnătura Ed25519** (sodium) a octeților exacți din `manifest.json`.
4. **Versiunea.**
   - Trebuie să fie strict mai mare decât cea instalată; versiunile egale sau mai vechi sunt respinse.
   - Versiunea instalată trebuie să fie cel puțin `min_version`.
5. **Fișierele.**
   - Suma sha256 a fiecărui fișier declarat trebuie să corespundă.
   - Fișierele nedeclarate din `files/` duc la respingere.
   - Migrațiile declarate trebuie să existe în pachet.

## 5. Aplicarea (`Radiant\Update\Updater`)

1. **Blocare:** `storage/locks/update.lock` (flock). O a doua actualizare simultană este refuzată.
2. **Verificare completă** și pregătire în `storage/updates/<versiune>/`.
3. **Backup** în `storage/backups/<data>-<de-la>-la-<spre>/`:
   - `files/`: fișierele care vor fi suprascrise sau șterse;
   - `database.jsonl`: toate tabelele cu prefixul site-ului, o instrucțiune SQL pe rând, codificată JSON;
   - `backup.json`: descrierea backupului;
   - `restorer.php`: copia restauratorului din versiunea veche.
4. **Mentenanță:** se creează `storage/maintenance.flag`.
   - Vizitatorii văd „Actualizare în curs” (503).
   - Administrarea și `/__radiant/health` rămân disponibile.
5. **Copiere atomică:** fișier temporar alăturat, apoi `rename`. Urmează ștergerile și `opcache_reset()`.
6. **Migrații:** `Migrator::migrate()`. Fiecare migrație trebuie să fie idempotentă, pentru că DDL în MySQL face commit implicit.
7. **Verificare de sănătate:**
   - Intern: versiunea de pe disc, baza de date, sha256 al fiecărui fișier scris.
   - Prin HTTP: `GET /__radiant/health?t=<token>`. Răspunde cu `{"ok","version","db","maintenance"}` doar cu tokenul HMAC derivat din cheia aplicației; fără token, doar `{"ok":true}`.
   - Dacă serverul nu se poate apela singur, rămâne doar verificarea internă, iar faptul este notat în jurnal.
8. **Ieșire din mentenanță** și verificarea primei pagini (orice răspuns sub 500 este acceptat).
9. **La orice eroare** după pasul 4: restaurare automată a fișierelor și a bazei de date, ieșire din mentenanță, rând `rolled_back` în istoric. Istoricul actualizărilor supraviețuiește restaurării bazei de date.
10. **Curățenie:**
    - Se păstrează ultimele N backupuri: setarea `updates.keep_backups`, implicit 3, modificabilă din pagina Actualizări.
    - Arhivele încărcate dar neaplicate se șterg după 24 de ore.

Toate operațiunile apar în jurnalul de audit: `update.verified`, `update.rejected`, `update.applied`, `update.failed`, `update.restored`.

## 6. Restaurare

**Din administrare** (Actualizări → Backupuri → Restaurează):
- Readuce fișierele atinse de acea actualizare și, opțional, baza de date.
- Starea curentă se salvează întâi într-un backup nou.

**Pagina `/recover/`** pentru cazul în care administrarea nu mai pornește:
- Este independentă de aplicație. Citește doar `app/storage-path.php` și configurația privată și folosește `restorer.php` din cel mai recent backup.
- Acces cu codul din `<director privat>/recovery-code.php`, citibil doar prin cPanel → File Manager. Codul este afișat și în pagina Actualizări.
- Limită: 5 coduri greșite la 15 minute (fișierul `storage/locks/recover-attempts.json`). Jurnal în `storage/logs/recover.log`.
- Poate opri modul de mentenanță și poate restaura orice backup, cu sau fără baza de date.
- Este `noindex`. `.htaccess` permite doar `index.php` și `recover.css`.

## 7. Reguli pentru migrații

- Fișier `app/migrations/NNNN_nume.php` care returnează `static function (Radiant\Db $db): void`.
- Trebuie să fie idempotentă: `CREATE TABLE IF NOT EXISTS`; verifică existența unui index sau a unei coloane în `information_schema` înainte de `ALTER`.
- Nu șterge date fără o migrație de date separată și testată pe o copie.
- Dacă aruncă o excepție, actualizarea este anulată automat, inclusiv tabelele create între timp.
