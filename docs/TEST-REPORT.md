# Raport de testare — v1.2.0 (instalare și actualizare)

Data rulării: 8 decembrie 2026, pe arhivele finale ale versiunii 1.2.0. Noutatea versiunii: cele trei instrumente Business Lab devin funcționale (Maturity Assessment, Business Simulators, Business Benchmark), în română și engleză. Rămân acoperite tot ce aduceau versiunile anterioare: site bilingv, Radarul în engleză, modul de mentenanță, regula „fără numele unei persoane pe site”. Toate rezultatele de mai jos provin din teste **executate efectiv**. Ce nu a fost testat apare explicit la final.

## Mediu

- Ubuntu 24.04, PHP 8.3.6, MariaDB, Apache 2.4 cu `mod_rewrite`. Chromium (Playwright) pentru testele în browser.
- **Site de test** pe `http://127.0.0.1:8080`, folosit de traseele 1–6, 9–11 și 14.
- **Găzduire care imită un cont cPanel** pe `http://127.0.0.1:8081`, folosită de traseele 7, 8, 12 și 13:
  - `public_html` gol;
  - stocarea privată alături (`radiant_data_…`);
  - bază de date și utilizator separate;
  - Apache rulează ca `www-data`.
- **E-mail**: un server SMTP local de test (`tests/e2e/fakesmtp.py`) salvează fiecare mesaj. Testele citesc mesajele și urmează linkurile din ele.
- **Limite**: nu s-a testat pe un cPanel real, cu un furnizor de e-mail real, nici pe Safari sau Firefox. Vezi secțiunea „Ce nu a fost testat”.

## Cum se rulează

```bash
php tests/run.php
```

```bash
sh tests/e2e/pregatire-pachete.sh
```

```bash
sh tests/e2e/run-all.sh
```

- `php tests/run.php` rulează testele unitare.
- `sh tests/e2e/pregatire-pachete.sh` construiește arhivele versiunii curente (din `VERSION`), versiunile 1.0.0 livrate (refăcute din git), arhiva de instalare 1.1.0 ca punct de plecare și pachetele de test. Are nevoie de cheia privată.
- `sh tests/e2e/run-all.sh` rulează cele 14 trasee E2E; traseul 12 rulează de cinci ori, câte o dată pentru fiecare variantă livrată (patru variante 1.0.0 / 1.0.1 și 1.1.0).

## Teste unitare — 228 / 228

| Grup | Ce verifică |
|---|---|
| Finance | sume în format românesc, intervale, „omis”, marja fără precizie inventată, cifra de afaceri pe angajat, valori invalide respinse |
| Engine | determinism, regula de egalitate, „Nu știu”, variante de text (solo / departament), moneda lipsă |
| Sanitizer, SvgSanitizer | HTML din editor (scripturi, `on*`, `javascript:` eliminate), SVG încărcat |
| TOTP | vectorii RFC 6238, fereastra de timp, codul refolosit respins, coduri de recuperare |
| Parole | lungime, varietate, identică cu e-mailul |
| Rute | parametri cu cuantificatori (`{20,80}`), metoda greșită → 405 |
| Export CSV | celulele care încep cu `=`, `+`, `-`, `@` devin text; ghilimele și `;` sunt încadrate corect |
| Structura site-ului | redirecționările de la adresele vechi, adresele noi, cele 8 domenii (fiecare cu interes în CRM, denumire în engleză, notă „de completat” unde lipsește textul), cele 3 ciorne, meniul, secțiunile primei pagini acoperite de editor, cele 4 alegeri, metodologia în 6 etape |
| Utilitare | escapare HTML, diacritice cu virgulă |
| Limbă | adresele `/en/` în ambele sensuri, pentru toate secțiunile; `t()` și revenirea la română pentru un text netradus; `url()` și `fmt_num()` după limbă; dicționarul (fără traduceri goale, aceleași variabile `{…}`) |
| Finance, format englezesc | `1,250,000.50`, `3,000,000`, `240,000` |
| Radarul în engleză | traducerea acoperă toate textele; doar id-uri existente; aceleași întrebări, niveluri și reguli; același rezultat în ambele limbi; un text netradus rămâne în română |
| Regula clientului | niciun fișier al site-ului nu conține numele reprezentantului; înlocuirile pentru site-urile instalate nu îl reintroduc |
| Business Simulators | preț și volum (veniturile, marja și profitul noi, volumul care păstrează profitul, o reducere care anulează profitul), pragul de rentabilitate, marja de siguranță și costul fix nou, încasările (zile de încasare, numerar eliberat sau blocat, dobânda evitată); procente și sume scrise românește; valori lipsă, marjă peste 100%, cost negativ, text și o reducere de preț mai mare decât marja sunt respinse |
| Maturity Assessment | 18 practici în 6 dimensiuni; indicele 0–100 (0, 100 și un profil mixt → 56); dimensiunea cea mai slabă și punctul de sprijin; „Nu știu” nu intră în calcul, iar dimensiunea fără răspuns este semnalată; doar „Nu știu” → fără indice; egalitate; valori lipsă sau în afara scalei semnalate pe practică; toate textele au traducere în engleză |
| Business Benchmark | peste 80 de diviziuni CAEN, fiecare cu denumire românească; sursa și licența înregistrate; clasele de mărime; valoarea exactă când Eurostat o publică; indicatorii firmei în mii EUR pe persoană, din lei la cursul mediu; fără costul cu personalul și EBITDA rămâne doar cifra de afaceri pe persoană; pragurile „apropiat” (±15%, ±3 pp); erori pentru secțiune în loc de diviziune, zero persoane, sume negative, persoane fracționare; denumirea sectorului în limba paginii. Revenirea la referința mai largă pentru valorile confidențiale este verificată în traseul 14 |
| Business Lab: adrese și actualizarea 1.2.0 | adresele RO / EN ale celor trei instrumente; în conținutul inițial (RO și EN), toate cele patru carduri au adresă și nu mai apare „în dezvoltare”; actualizarea cunoaște cele trei instrumente; migrația 0004 există. Comportamentul actualizării pe un site instalat este verificat în traseul 12 |

## Traseele E2E cerute

| # | Traseu | Rezultat |
|---|---|---|
| 1 | Telefon → manifest → alegere în secțiunea „Reflecție” → diagnostic → rezultat fără e-mail; adresele vechi → 301 | 20 / 20 |
| 2 | Pierdere, zero angajați, cifre omise → rezultat coerent | 19 / 19 |
| 3 | Raport fără marketing → contact exclus din campanii | 11 / 11 |
| 4 | Abonare confirmată → campanie programată → dezabonare înainte de cron → mesaj oprit | 15 / 15 |
| 5 | Cerere de ofertă → notificare → fișă CRM → responsabil și termen → etapă | 17 / 17 |
| 6 | Editorul publică o pagină, fără acces la datele financiare | 21 / 21 |
| 7 | Instalare curată 1.0.0 → editare prima pagină și contact → actualizare de test 1.0.1 → date păstrate | 31 / 31 |
| 8 | Actualizare invalidă sau întreruptă → respingere ori recuperare → site și administrare funcționale | 34 / 34 |
| 9 | Vizual la 360 / 390 / 768 / 1440 px | 156 / 156 |
| 10 | Site-ul în engleză: adrese `/en/`, hreflang, comutator, Radarul complet în engleză, raportul în engleză, limba contactului; fără numele reprezentantului pe 65 de pagini | 40 / 40 |
| 11 | Modul de mentenanță din administrare: 503 + Retry-After în română și engleză, echipa vede site-ul, jurnal de audit | 19 / 19 |
| 14 | Business Lab: Maturity Assessment, Business Simulators și Business Benchmark în română și engleză, fără JavaScript, pe telefon; nu se salvează nimic | 39 / 39 |
| 12 | Actualizarea 1.2.0 peste 1.0.0 cu prima pagină v2 | 43 / 43 |
| 12 | … peste 1.0.0 v2 + 1.0.1 | 44 / 44 |
| 12 | … peste 1.0.0 dinaintea primei pagini v2 | 43 / 43 |
| 12 | … peste 1.0.0 dinaintea primei pagini v2 + 1.0.1 | 44 / 44 |
| 12 | … peste 1.1.0 | 43 / 43 |
| 13 | Instalare curată 1.2.0 din arhiva de livrat | 27 / 27 |
| | **Total** | **666 / 666** |

Rulare completă cu `sh tests/e2e/run-all.sh`. După rulare, Lighthouse a cerut o corectură de contrast (o regulă CSS); arhivele au fost reconstruite, iar traseele 14, 13 și 12 (peste 1.1.0) au fost rulate din nou pe arhivele finale, cu aceleași rezultate:

| Arhivă | Pentru ce | SHA-256 |
|---|---|---|
| `radiant-consulting-update-v1.2.0.zip` | site-ul deja instalat (1.0.0, 1.0.1 sau 1.1.0), din *Actualizări* | `39d9ddceeca99303d22fc6b684ead9795015a65bdcf03e85ea3c40ed74dd6dab` |
| `radiant-consulting-install-v1.2.0.zip` | un site nou, prin cPanel | `13496bc5cdbbfb998e600c946d13e0c5a9a82e4eec6d15832ee010ee7b5aa6ee` |

Versiunile 1.0.0 folosite ca punct de plecare sunt refăcute din git, din aceleași commituri din care au fost livrate: `03a503c` (înainte de prima pagină v2) și `86203be` (cu prima pagină v2). Versiunea 1.1.0 de plecare este arhiva de instalare livrată.

### Ce s-a verificat pe fiecare traseu

1. **Telefon → manifest → Reflecție → Radar → rezultat fără e-mail** (iPhone 13 emulat):
   - primul ecran afișează manifestul, iar prima pagină are toate secțiunile;
   - în secțiunea „Reflecție”, alegerea „vânzări” aprinde razele mărcii din direcția corespunzătoare și afișează observația;
   - diagnosticul primește alegerea și o amintește în rezultat;
   - marja (5,0%) și cifra de afaceri pe angajat (200.000) sunt corecte;
   - rezultatul apare fără nicio adresă de e-mail;
   - se înregistrează un singur eveniment anonim, iar în CRM nu apare niciun contact;
   - `/servicii`, `/servicii/business-coaching`, `/cum-lucram` și un articol de sub `/resurse` răspund 301 spre adresele noi.
2. **Pierdere, zero angajați, cifre omise**:
   - pierderea dă marjă negativă, fără erori;
   - la zero angajați, cifra pe angajat „nu se aplică”, fără împărțire la zero;
   - cifrele omise apar ca omise, fără calcule;
   - profitul mai mare decât cifra de afaceri este semnalat, fără procent absurd;
   - o cifră de afaceri zero este explicată, fără împărțire;
   - cu toate răspunsurile „Nu știu”, rezultatul explică lipsa informațiilor și nu inventează valori;
   - în niciun caz nu apar `NaN`, `Infinity` sau procente absurde. Intervalele prea largi sunt acoperite de testele unitare.
3. **Raport fără marketing**:
   - raportul pleacă pe e-mail, iar contactul apare în CRM;
   - statutul de marketing rămâne „none”, fără acord înregistrat;
   - persoana nu intră în publicul niciunei campanii.
4. **Abonare → campanie programată → dezabonare înainte de cron**:
   - două persoane se abonează și confirmă din linkul primit pe e-mail;
   - campania se programează din administrare;
   - una se dezabonează din linkul semnat, apoi rulează cron;
   - persoana dezabonată **nu** primește mesajul; cealaltă îl primește, cu `List-Unsubscribe` și linkul de dezabonare.
5. **Cerere de ofertă → notificare → fișă CRM → responsabil, termen, etapă**:
   - formularul se trimite de pe telefon;
   - echipa primește notificarea, cu linkul spre fișă;
   - consultantul comercial setează responsabilul, pasul următor și termenul;
   - administratorul schimbă etapa (notată în istoric), iar solicitarea trece „în lucru”;
   - pasul apare pe panoul responsabilului.
6. **Editorul publică o pagină, fără acces la date financiare**:
   - pagina publicată răspunde 200, iar scriptul introdus în editor este eliminat;
   - CRM, fișa, exportul, diagnosticul, solicitările, marketingul, utilizatorii, setările și actualizările răspund toate 403, inclusiv la un POST direct;
   - publicarea apare în jurnalul de audit.
7. **Instalare curată → editări → actualizare → date păstrate**:
   - pe o găzduire goală, arhiva se extrage și instalatorul rulează: verifică serverul și `.htaccess`, refuză un cod greșit, afișează comanda pentru cron, apoi se blochează cu 403;
   - prima autentificare cere 2FA și afișează codurile de recuperare;
   - se editează prima pagină, se creează un contact și se încarcă o imagine;
   - actualizarea 1.0.1 se aplică din *Actualizări*;
   - după actualizare rămân neschimbate textul publicat, contactul, imaginea, utilizatorii, paginile și configurația; migrația 0002 a rulat, iar sesiunea a rămas activă.
8. **Actualizare invalidă sau întreruptă**:
   - **9 pachete invalide sunt respinse** fără să pornească mentenanța: fișier modificat, manifest modificat, altă cheie, versiune mai veche, cale nepermisă, traversare `../`, legătură simbolică, arhivă trunchiată, fișier care nu e ZIP;
   - **un pachet 1.0.2 semnat, cu migrație defectă**, este anulat automat: tabelul creat este șters, fișierele șterse revin, fișierul nou dispare, iar prima pagină și contactul rămân;
   - **o actualizare întreruptă** lasă PHP invalid (site 500) și mentenanța activă. `/recover/` refuză un cod greșit; cu codul corect, restaurează ultima copie de siguranță. Site-ul și administrarea funcționează din nou, iar datele există.
9. **Vizual la 360 / 390 / 768 / 1440 px**:
   - pagini: 18 publice (prima pagină, filosofie, consultanță și două domenii, metodologie, Business Lab, perspective și un articol, programe, despre, contact, ofertă, Radar, fișa, abonare, confidențialitate), inclusiv 404, rezultatul complet al Radarului și 21 de ecrane de administrare (tabelele CRM, fișa contactului, diagnosticul, campaniile);
   - pentru fiecare: statusul, lipsa derulării orizontale, **niciun text ieșit din ecran** (cu excepția benzilor care se derulează intenționat) și lipsa erorilor JavaScript;
   - planșele cu cele 4 lățimi sunt în `docs/screenshots/vizual-*.png`: prima pagină, rezultatul Radarului, cererea de ofertă, solicitările, lista CRM, fișa contactului.
   - capturile pe toată pagina se fac cu „reducerea mișcării” activă doar pe durata capturii: în Chromium, captura redimensionează fereastra și ar reporni animația de intrare a mărcii, care ar apărea pe jumătate. Verificările de mai sus rulează cu animațiile normale.

10. **Site-ul în engleză**:
   - `/en/`, `/en/philosophy`, `/en/consulting`, `/en/radar`, `/en/contact`, `/en/request-a-proposal` răspund 200, cu `lang="en"` și legătura `hreflang` spre varianta în română;
   - o adresă românească sub `/en/` trimite 301 la cea tradusă; o pagină inexistentă dă 404;
   - comutatorul din meniu duce la aceeași pagină în cealaltă limbă și înapoi;
   - Radarul în engleză, cu sume scrise `3,000,000` / `240,000`: marja netă 8%, cifra pe angajat `150,000 RON per year`, niciun text în română;
   - formularul trimite la `/en/radar/report`, confirmarea este în engleză, contactul are limba `en`, rezultatul salvat reține limba, iar raportul pe e-mail este în engleză;
   - Radarul în română rămâne neschimbat;
   - regula clientului: nici rezultatul (RO și EN), nici raportul, nici cele 65 de pagini publice (sitemap, Radar, abonare, 404) nu conțin numele reprezentantului.
11. **Modul de mentenanță**:
   - pornit din administrare cu texte proprii și durata de 30 de minute: vizitatorul primește 503 și `Retry-After: 1800`, pagina în română pe `/` și în engleză pe `/en/…`, cu `lang="en"`;
   - Radarul este închis; `robots.txt` și autentificarea rămân disponibile;
   - utilizatorul autentificat vede site-ul, cu banda de avertizare;
   - oprirea redeschide site-ul; pornirea și oprirea apar în jurnalul de audit; textele rămân salvate.
12. **Actualizarea 1.2.0 din administrare, peste fiecare variantă livrată** (instalare 1.0.0 → date ca la client → eventual 1.0.1 → 1.2.0; sau instalare 1.1.0 → 1.2.0):
   - datele de dinainte: prima pagină editată, un contact, pagina Contact editată (marcată ca modificată de client) și o notă proprie în secțiunea Business Lab a primei pagini (în română pe 1.0.0, în engleză pe 1.1.0);
   - pachetul este verificat și aplicat; noutățile 1.2.0 apar; migrațiile `0003_bilingv` (doar unde lipsea) și `0004_business_lab` sunt înregistrate; istoricul notează succesul; fișierele vechi sunt șterse;
   - prima pagină editată, nota proprie, contactul, utilizatorii și configurația rămân; pagina editată nu este suprascrisă;
   - cardurile celor trei instrumente au linkuri, în română și în engleză; textul „în dezvoltare” nu mai apare; paginile instrumentelor răspund 200, iar simulatorul de prag dă rezultatul corect (2.000.000 RON);
   - tot ce verifica traseul la 1.1.0 rămâne verificat: paginile `/en/`, Radarul în engleză, limba în fișa contactului, fila English din editor, modul de mentenanță, lipsa numelui reprezentantului.
13. **Instalare curată 1.2.0**:
   - arhiva nu conține cheia privată, teste, coduri sau configurații; are traducerile și datele Eurostat;
   - instalatorul trece verificările, se încheie, șterge codul de instalare și se blochează; migrațiile 0001, 0003 și 0004 sunt înregistrate;
   - perechile de pagini RO / EN răspund 200; prima pagină în engleză nu conține text în română; Radarul dă rezultatul în ambele limbi;
   - pagina Business Lab are patru carduri active; sitemap-ul conține instrumentele; benchmarkul în engleză afișează sumele în format englezesc (`200,000 EUR`); numele reprezentantului nu apare, inclusiv pe paginile instrumentelor;
   - administrarea arată versiunea 1.2.0; modul de mentenanță funcționează.
14. **Business Lab** (site-ul de test):
   - **Maturity Assessment**: 18 practici în 6 dimensiuni; formularul gol marchează toate cele 18 practici; 18 răspunsuri, dintre care unul „Nu știu” → indicele 56, dimensiunea cea mai slabă (Indicatori de performanță) cu primul pas, „Nu știu” semnalat, graficul și profilul pe cele 6 dimensiuni; răspunsurile rămân bifate și nu apar în adresa paginii;
   - **Business Simulators**: preț +5% și volum −3% → profitul crește cu 95.000 RON, iar volumul poate scădea cu 12,5% la același profit; pragul de rentabilitate 2.000.000 RON și 200.000 RON venituri în plus pentru un cost fix nou; încasări: 66 de zile, 141.781 RON eliberați; valorile greșite sunt marcate lângă câmp, fără rezultat;
   - **Business Benchmark**: peste 70 de activități, sursa Eurostat afișată; formularul gol cere activitatea, persoanele și cifra de afaceri; diviziunea 25, 35 de persoane (clasa 20–49), 2024 → cifra de afaceri pe persoană 342.900 RON, rata excedentului 12,5%, toți cei patru indicatori comparați; pentru o valoare confidențială (M70), comparația cu toate mărimile este spusă explicit;
   - paginile în engleză: rezultatul maturității în engleză, fără diacritice românești; simulatorul de prag în EUR (`2,000,000 EUR`); benchmarkul cu denumirea Eurostat a sectorului (`200,000 EUR` pe persoană) și explicația pentru indicatorii opționali; hreflang și comutatorul de limbă;
   - **fără JavaScript**, toate cele trei formulare funcționează (calculul se face pe server);
   - pe iPhone 13: fără derulare orizontală, tabelele se așază pe rânduri;
   - numărul de rânduri din baza de date nu se schimbă după calcule (nu se salvează nimic); instrumentele apar în sitemap; nicio pagină nu conține numele reprezentantului;
   - capturile sunt în `docs/screenshots/e2e/14-*.png`.

### Defecte găsite de teste și corectate

| Defect | Cum s-a manifestat | Corectură |
|---|---|---|
| Router: parametrii cu `{20,80}` nu se potriveau | Linkurile de confirmare a abonării, dezabonare, resetarea parolei, cron prin URL și webhook răspundeau 404 | Tiparul acceptă cuantificatori; test unitar nou |
| Butonul „Continuă” vizibil pe ultimul pas al Radarului | `display` din `.btn` anula `[hidden]` | `[hidden]{display:none!important}` global |
| Fișa de urmărire a ofertelor tăiată pe telefon | Coloana grilei se lățea după tabelul de 760 px, iar `overflow-x: clip` o ascundea | `grid-template-columns: minmax(0, 1fr)` |
| Tabelele din panoul principal tăiate la 360 px | Adrese lungi, trei coloane fără variantă mobilă | Celulele curg una sub alta sub 480 px; cuvintele lungi se rup |
| Sarcinile proprii puteau lipsi de pe panou | Cele nealocate ocupau cele 8 locuri | Sarcinile proprii apar primele |
| Meniul de administrare pe telefon | Secțiunea curentă (de ex. Audit) era în afara ecranului | Banda se derulează la secțiunea curentă; marginile se estompează |
| Contrastul textului pe fundal grafit | Sub pragul WCAG AA (Lighthouse) | Culori dedicate pentru `.theme-graphite` |
| Meniul „Adaugă conținut” pe telefon | Se deschidea spre stânga, în afara ecranului | Aliniat la stânga sub 900 px |
| Numele accesibil al logoului | `aria-label` diferit de textul vizibil (WCAG 2.5.3) | Textul vizibil + „pagina principală” ascuns vizual |
| Graficul din rezultatul Radarului invizibil | Elementele încărcate după calcul nu primeau clasa de apariție, apoi SVG-ul se strângea la 27 px, iar eticheta „Măsurare” era tăiată | Clasa se adaugă la afișarea rezultatului; lățime 100%; `viewBox` mai lat |
| Sufixul titlurilor fără spațiu după salvarea setărilor | „Contact| Radiant…” | Spațiul se adaugă la afișare |
| Limba contactului lipsea din fișă pentru administrator | Rândul era doar în modul de citire, iar administratorul vede formularul | Rândul apare în ambele moduri |
| Business Lab: depășire orizontală pe telefon la simulatoare | Coloana formularului se lățea după tabelul rezultatului | `min-width: 0` pe coloană; tabelul se așază pe rânduri sub 640 px |
| Business Lab: formularul fără JavaScript nu putea fi trimis în test | Derularea lină a paginii mișca butonul în timpul clicului | Contextul de test cu „reducerea mișcării”; site-ul dezactivează deja derularea lină în acest caz |
| Business Lab: contrastul notei de sub butonul „Calculează” | 4,15:1, sub pragul de 4,5:1 (Lighthouse, Accesibilitate 97) | Culoare mai deschisă pentru nota din bara formularului |
| Performanța a scăzut la 96–99 după integrarea logoului | Marca (108 KB) se descărca pe fiecare pagină pentru meniul mobil închis; pe prima pagină masca luminii descărca aceeași imagine a doua oară; logoul din antet era mai mare decât e nevoie | Mărcile se încarcă doar când sunt vizibile; variantă de 360 px pentru telefon; mască separată de 13 KB; logoul la dublul mărimii afișate (15 KB) |

## Lighthouse (mobil, configurația implicită)

### Versiunea 1.2.0: paginile Business Lab

Rulat pe codul final 1.2.0, pe site-ul de test (fără HTTP/2 și fără compresia unui hosting real), după corectura de contrast.

| Pagina | Performanță | Accesibilitate | Bune practici | SEO | LCP |
|---|---|---|---|---|---|
| `/business-lab/maturitate` | 100 | 100 | 100 | 100 | 1,7 s |
| `/business-lab/simulatoare` | 100 | 100 | 100 | 100 | 1,4 s |
| `/business-lab/benchmark` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/business-lab/maturity` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/business-lab/simulators` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/business-lab/benchmark` | 100 | 100 | 100 | 100 | 1,7 s |
| `/business-lab` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/business-lab` | 100 | 100 | 100 | 100 | 1,7 s |
| `/` | 99 | 100 | 100 | 100 | 1,7 s |
| `/en/` | 100 | 100 | 100 | 100 | 1,7 s |
| `/radar` | 100 | 100 | 100 | 100 | 1,7 s |

Prima rulare a dat Accesibilitate 97 pe Maturitate și Benchmark (contrastul notei de sub buton); după corectură, cele patru pagini au fost rulate din nou: 100. Prima pagină a avut 99 la Performanță (100 la 1.1.0); în 1.2.0 s-au schimbat doar linkurile cardurilor Business Lab și nota de sub ele, deci diferența ține cel mai probabil de variația dintre rulări (nu a fost investigată mai departe).

Lighthouse auditează paginile goale ale instrumentelor (GET). **Paginile de rezultat** (după trimiterea formularului, POST) nu au fost auditate de Lighthouse; ele sunt verificate de traseul 14: fără derulare orizontală pe telefon și fără erori JavaScript.

### Versiunea 1.1.0

Rulat pe codul final 1.1.0.

| Pagina | Performanță | Accesibilitate | Bune practici | SEO | LCP |
|---|---|---|---|---|---|
| `/en/` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/philosophy` | 100 | 100 | 100 | 100 | 1,5 s |
| `/en/consulting` | 100 | 100 | 100 | 100 | 1,5 s |
| `/en/consulting/strategic-management` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/methodology` | 100 | 100 | 100 | 100 | 1,5 s |
| `/en/business-lab` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/insights` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/about` | 100 | 100 | 100 | 100 | 1,4 s |
| `/en/radar` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/contact` | 100 | 100 | 100 | 100 | 1,7 s |
| `/en/request-a-proposal` | 100 | 100 | 100 | 100 | 1,5 s |
| `/` | 100 | 100 | 100 | 100 | 1,7 s |
| `/radar` | 100 | 100 | 100 | 100 | 1,7 s |
| `/contact` | 100 | 100 | 100 | 100 | 1,5 s |
| `/despre` | 100 | 100 | 100 | 100 | 1,7 s |

Celelalte pagini în română (filosofie, consultanță, metodologie, Business Lab, perspective, ofertă) au avut 100 în toate categoriile la versiunea 1.0.0; structura lor nu s-a schimbat în 1.1.0.

Unele rulări s-au oprit cu o eroare a instrumentului (pagina nu a fost înregistrată, fără scor); fiecare a fost repetată, iar rezultatele de mai sus sunt din rulări complete. Prima pagină: LCP 1,7 s, CLS 0, 121 KB transferați; celelalte pagini: LCP 1,5–1,7 s, ≈ 100 KB.

Două probleme găsite de Lighthouse la prima pagină nouă au fost corectate:

- **Performanță 99 pe prima pagină**: pe telefon primul ecran avea doar 541 px, iar marca decorativă (57 KB) se descărca imediat, deși era ascunsă. Manifestul ocupă acum tot primul ecran, iar marca se încarcă doar unde se vede (desktop).
- **Accesibilitate 98 pe Business Lab**: cardurile instrumentelor (h3) urmau direct după titlul paginii (h1). S-a adăugat un titlu de secțiune pentru cititoarele de ecran.

Lighthouse a semnalat anterior și o problemă care nu scade scorul (WCAG 2.5.3, „eticheta conține textul vizibil”) la linkul logoului; numele accesibil este textul vizibil plus „pagina principală”, ascuns vizual.

## Securitate verificată prin teste

- **CSRF**: un POST fără token, chiar de la un utilizator cu drept, este respins cu 400. Permisiunile se verifică pe server, inclusiv la un POST direct (traseul 6).
- **Verificarea în doi pași** este obligatorie pentru administrator. Un cod refolosit este respins, iar codurile de recuperare se folosesc o singură dată.
- **Conținut din editor**: scripturile sunt eliminate. SVG-urile încărcate sunt curățate.
- **Export CSV** protejat împotriva formulelor (teste unitare pe `CsvExport::cell`).
- **Actualizări**: semnătură Ed25519, sume de control, căi, legături simbolice și versiune minimă, toate verificate (traseul 8).
- **Fișiere private**: `/install/` răspunde 403 după instalare; configurația stă în afara `public_html` (traseul 7).

## Ce nu a fost testat

- **Un cPanel real.** Găzduirea de test îl imită: director gol, bază și utilizator separate, Apache ca `www-data`, stocare alături de `public_html`. Pe hostingul real, verifică rândurile din [LAUNCH-CHECKLIST.md](LAUNCH-CHECKLIST.md).
- **Livrarea reală a e-mailurilor** (SPF, DKIM, dosarul Spam). Testele folosesc un server SMTP local.
- **Logoul din e-mailuri în clienți reali** (Gmail, Outlook, Apple Mail): verificat doar în previzualizarea din administrare. Unii clienți blochează imaginile până la acceptul cititorului; atunci apare textul „Radiant Consulting”.
- **Alte browsere**: doar Chromium. Safari pe iPhone și Firefox nu au fost rulate.
- **Traducerile în engleză** au fost scrise de dezvoltator și nu au fost revizuite de un vorbitor nativ sau de client. Sunt marcate „de verificat” în administrare. La fel textele noi ale instrumentelor Business Lab, în ambele limbi.
- **Formulele și reperele Business Lab** sunt verificate pe exemple calculate de mână, nu de un expert contabil. Datele Eurostat sunt pentru 2024 (ultimul an disponibil la descărcare); se actualizează manual, cu `php tools/benchmark-data.php`.
- **Paginile de rezultat Business Lab** (după trimiterea formularului) nu au fost auditate cu Lighthouse; vezi secțiunea Lighthouse.
- **Actualizarea pe site-ul real al clientului**: testată pe găzduirea care imită cPanel, pornind de la versiunile 1.0.0 livrate, refăcute din git. Dacă versiunea publicată a Radarului a fost modificată în administrare, textele în engleză intră într-o ciornă nouă (cazul este acoperit de cod, nu de un traseu E2E).
- **Cititoare de ecran**: verificate doar automat (Lighthouse și structura semantică), nu manual cu VoiceOver sau NVDA.
- **Încărcarea și volumul**: nu s-au făcut teste de performanță cu mii de contacte sau campanii mari.
- **Webhook-ul de livrare** de la un furnizor de e-mail: ruta răspunde, dar nu s-a testat cu un furnizor real.
