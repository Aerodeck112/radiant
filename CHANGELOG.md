# Istoricul versiunilor

## 1.0.1 — actualizare de test

Pachet semnat `radiant-consulting-update-v1.0.1.zip`. Demonstrează mecanismul de actualizare: se instalează din administrare → *Actualizări*.

- Rapoarte pe perioade mai rapide în panoul principal: index nou pe data solicitărilor (migrația `0002_release_101`).
- Valoare implicită salvată pentru numărul de copii de siguranță păstrate (3).
- Pagina *Actualizări* afișează noutățile versiunii instalate.

## 1.0.0 — prima versiune

**Site public**
- Prima pagină conversațională: alegerea „ce s-ar bloca primul” aprinde razele din direcția corespunzătoare a mărcii și propune ce merită verificat. Funcționează și fără JavaScript.
- **Radarul Radiant**: diagnostic în 2 minute, cu cifre financiare opționale (exact / interval / omis).
  - Rezultatul apare pe ecran fără e-mail; reguli deterministe documentate.
  - Raportul pe e-mail și discuția despre rezultat se cer cu acord explicit.
- Pagini: 5 servicii, 3 programe de vânzări, cum lucrăm, despre, resurse (3 articole), contact, cerere de ofertă, fișa de urmărire a ofertelor, abonare la materiale (dublă confirmare), pagini legale.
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
