# Istoricul versiunilor

## 1.2.0 — Business Lab: toate instrumentele funcționale

Pachete: `radiant-consulting-update-v1.2.0.zip` (actualizare semnată, din administrare → *Actualizări*, pentru site-ul deja instalat, versiunea 1.0.0, 1.0.1 sau 1.1.0) și `radiant-consulting-install-v1.2.0.zip` (instalare nouă, prin cPanel).

**Maturity Assessment** (`/business-lab/maturitate`, `/en/business-lab/maturity`)
- 18 practici în 6 dimensiuni: strategie și direcție, procese și organizare, indicatori de performanță, calitate, oameni și responsabilități, digital și date.
- Scara: Informal / Depinde de anumite persoane / Organizat parțial / Organizat și verificat regulat, plus „Nu știu” (nu intră în calcul).
- Rezultat: indice 0–100 = (media dimensiunilor − 1) / 3 × 100, nivelul general, graficul radar pe 6 axe, dimensiunea cea mai slabă cu primul pas pentru 30 de zile, punctul de sprijin.

**Business Simulators** (`/business-lab/simulatoare`, `/en/business-lab/simulators`)
- Preț și volum: profitul nou = venituri × (1 + volum) × (marjă + preț) − costuri fixe; marja nouă; volumul care păstrează profitul la noul preț.
- Pragul de rentabilitate: costuri fixe / marja de contribuție, marja de siguranță, efectul unui cost fix nou.
- Încasări și numerar: termenul mediu de încasare, numerarul eliberat la o țintă de zile, dobânda evitată.

**Business Benchmark** (`/business-lab/benchmark`, `/en/business-lab/benchmark`)
- Compară cifra de afaceri, valoarea adăugată și costul cu personalul pe persoană ocupată și rata excedentului brut din exploatare cu media sectorului (diviziune CAEN) pentru clasa de mărime a firmei.
- Date: Eurostat `sbs_sc_ovw`, România, 2024; cursul mediu EUR/RON 2024 (`ert_bil_eur_a`). Licență CC BY 4.0; sursa și data actualizării apar pe pagină.
- Unde Eurostat nu publică valoarea (confidențială), se folosește nivelul mai larg (toate mărimile, apoi secțiunea), spus explicit lângă rezultat. Nu se estimează valori lipsă.
- Datele se reîmprospătează cu `php tools/benchmark-data.php` (vezi *UPDATES-DEVELOPER*).

**Comun**
- Calculul se face pe server, la trimiterea formularului (funcționează fără JavaScript); nu se salvează nimic, iar cifrele nu ajung în adrese sau jurnale. Limită: 120 de calcule pe oră de la aceeași adresă IP.
- Paginile sunt în sitemap, în ambele limbi. Textele în engleză sunt marcate „de verificat de client”.
- Migrația `0004_business_lab`: cardurile fără adresă primesc adresa instrumentului (prima pagină RO și EN, inclusiv ciornele); nota „în dezvoltare” și descrierea paginii Business Lab se schimbă doar dacă erau textele inițiale.

## 1.1.0 — site bilingv, Radarul în engleză, mod de mentenanță

Pachete: `radiant-consulting-update-v1.1.0.zip` (actualizare semnată, din administrare → *Actualizări*, pentru site-ul deja instalat, versiunea 1.0.0 sau 1.0.1) și `radiant-consulting-install-v1.1.0.zip` (instalare nouă, prin cPanel).

**Engleză**
- Varianta în engleză sub `/en/`, cu adrese traduse (`/en/consulting`, `/en/philosophy`, `/en/request-a-proposal` …), comutator RO / EN în meniu (păstrează pagina), `hreflang`, `og:locale`, sitemap cu ambele limbi.
  - O adresă românească scrisă sub `/en/` trimite 301 la cea tradusă; o pagină fără traducere nu are variantă în engleză (404 sub `/en/`, fără legătură în comutator).
- Toate textele (pagini, prima pagină, meniuri, formulare, e-mailuri, Radarul) traduse de dezvoltator și marcate „de verificat de client”.
- Editorul de conținut și cel al primei pagini au fila **English**: text, slug englezesc, bifa „Traducere verificată”. Lista de conținut arată „EN lipsă” / „EN de verificat”.
- Meniuri cu etichete în engleză; câmpuri EN pentru titlul și descrierea SEO, textul „Despre”; acordul de marketing în engleză, versionat separat.
- Contactul reține limba (`contacts.lang`): confirmările și raportul se trimit în limba în care a completat formularul.

**Radarul**
- Bilingv: textele în engleză stau în aceeași versiune a Radarului, pe aceleași întrebări și opțiuni; regulile de calcul sunt comune.
- Fila **English** în editorul Radarului, cu textul românesc afișat deasupra fiecărui câmp și numărul de texte netraduse.
- Sumele se pot scrie și în format englezesc (`3,000,000`); rezultatul afișează numerele în formatul limbii.
- Pagina Radarului în stilul primei pagini: antet cu marca, pașii în lateral, rezultatul pe secțiuni numerotate. Graficul din rezultat se afișează corect (înainte rămânea ascuns după calcul).

**Mod de mentenanță**
- *Administrare → Mentenanță*: pornire / oprire, titlu și mesaj în română și engleză, durata estimată. Vizitatorii primesc 503 cu `Retry-After`; echipa autentificată vede site-ul, cu o bandă de avertizare. Pornirea și oprirea se trec în jurnalul de audit.

**Fără numele unei persoane pe site**
- Butoanele și titlurile „Discută cu Angelo” devin „Discută cu un reprezentant Radiant Consulting” (în engleză „Talk to a Radiant Consulting representative”), în antet, subsol, Contact, domeniile de consultanță, Despre, rezultatul Radarului, mesajele de confirmare și raportul pe e-mail.
- Textele din *Despre* și descrierile SEO vorbesc despre firmă; rândul „Reprezentant” a dispărut din *Date societate*; imaginea de distribuire nu mai conține numele. Câmpul *Reprezentant legal* din Setări rămâne doar intern, iar câmpul „Prenume folosit în butoane” a fost eliminat.
- Pe site-urile instalate, actualizarea înlocuiește aceste formulări și în paginile editate, în revizii și în setări.
- Teste automate pentru regulă: sursa site-ului și toate paginile publice, în ambele limbi.

**Actualizarea**
- Migrația `0003_bilingv` adaugă coloanele noi și traducerile. Conținutul editat în administrare nu se suprascrie; un site instalat înainte de noua structură a primei pagini primește și paginile noi.
- Dacă Radarul publicat a fost modificat, textele în engleză se pun într-o ciornă nouă, de verificat și publicat; altfel se adaugă direct în versiunea publicată.

## 1.0.1 — actualizare de test

Pachet semnat `radiant-consulting-update-v1.0.1.zip`. Demonstrează mecanismul de actualizare: se instalează din administrare → *Actualizări*.

- Rapoarte pe perioade mai rapide în panoul principal: index nou pe data solicitărilor (migrația `0002_release_101`).
- Valoare implicită salvată pentru numărul de copii de siguranță păstrate (3).
- Pagina *Actualizări* afișează noutățile versiunii instalate.

## 1.0.0 — prima versiune

**Site public**
- Prima pagină după conceptul „Homepage V2” al clientului:
  - primul ecran cu manifestul *We Shape Systems… People Shape the Future.* și marca prin care lumina trece o dată prin toate razele;
  - nouă secțiuni numerotate automat: Filosofie (inelele organizației în jurul oamenilor și principiilor), Efectul Radiant (ciclul parcurs de un punct de lumină), Reflecție, Business Lab, Consultanță, Metodologie, Diferența (cu diagrama „acum / după”), Perspective, Discuție;
  - în Reflecție, întrebarea interactivă „ce s-ar bloca primul”: alegerea aprinde razele din direcția corespunzătoare și propune ce merită verificat, apoi continuă în Radar. Funcționează și fără JavaScript.
- Meniu în română (Filosofie, Consultanță, Metodologie, Business Lab, Perspective, Despre noi, Contact); sloganurile și denumirile secțiunilor rămân în engleză, marcate `lang="en"`.
- **Radarul Radiant**: diagnostic în 2 minute, cu cifre financiare opționale (exact / interval / omis).
  - Rezultatul apare pe ecran fără e-mail; reguli deterministe documentate.
  - Raportul pe e-mail și discuția despre rezultat se cer cu acord explicit.
- Pagini: filosofie, 8 domenii de consultanță, metodologie în 6 etape, Business Lab, 3 programe de vânzări, despre, perspective (3 articole publicate, 3 titluri propuse ca ciorne), contact, cerere de ofertă, fișa de urmărire a ofertelor, abonare la materiale (dublă confirmare), pagini legale.
  - Domeniile fără text detaliat au doar descrierea din concept și o notă internă „de completat”, vizibilă în administrare.
  - Adresele `/servicii`, `/cum-lucram`, `/resurse` (și paginile lor) trimit 301 la `/consultanta`, `/metodologie`, `/perspective`.
- Identitate vizuală: carbon, grafit, argintiu, auriu și ivoriu; Instrument Serif + Instrument Sans găzduite local.
  - Logoul oficial Radiant Consulting în antet, subsol, administrare și e-mailuri; marca (cercul cu raze și R) pe prima pagină, cu o lumină care trece peste raze; favicon, iconițe și imagine de distribuire generate din logo.
  - Antetul are o riglă care măsoară derularea.
- Animații de business, toate dezactivate la „reducerea mișcării”:
  - fluxul de lucru în diagrama firmei („Acum” totul trece prin proprietar, „După” lucrul circulă între zone);
  - raza care scanează Radarul;
  - pașii metodei care se aprind la derulare;
  - titluri pe rânduri și tranziții între pagini.
- SEO: sitemap, robots, canonical, Open Graph, JSON-LD (organizație, servicii, articole), redirecționări 301, pagină 404. Lighthouse: 100 la performanță, accesibilitate, bune practici și SEO pe paginile verificate.

**Administrare**
- Autentificare cu verificare în doi pași (TOTP; obligatorie pentru administratori), coduri de recuperare, resetarea parolei prin e-mail, blocare după încercări greșite.
- Roluri: administrator, consultant comercial, editor. Permisiunile se verifică pe server.
- Panou cu activitatea pe perioadă și conversiile cu numitorul afișat.
- CRM: contacte, solicitări, etape, responsabil și termen, notițe, cronologie, rezultate ale Radarului (cifrele financiare doar cu permisiune), export CSV protejat, export și ștergere date personale.
- Conținut: pagini și articole cu blocuri, ciornă / publicare / revizii / previzualizare, prima pagină, meniuri, imagini și logo, redirecționări. Editor pentru versiunile Radarului.
- E-mail marketing:
  - liste, segmente, șabloane;
  - campanii cu previzualizare, test și programare;
  - import CSV fără abonare automată; dezabonare și suprimare;
  - jurnal de e-mailuri cu statusurile separate.
- Setări: firmă, contact, SMTP cu test, notificări, retenția datelor, texte de consimțământ, stare sistem cu lista de verificare pentru lansare, jurnal de audit.
- Actualizări semnate Ed25519, cu copie de siguranță, mentenanță, migrații, verificare de sănătate și revenire automată; pagina de recuperare `/recover/`.

**Instalare**
- Instalator `/install/` cu dovada accesului la hosting, verificarea serverului, configurarea bazei de date și a primului administrator, comanda cron. Se blochează după instalare.
- Datele private se păstrează în afara `public_html` când hostingul permite.
