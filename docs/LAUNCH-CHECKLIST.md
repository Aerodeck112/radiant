# Lista de verificare pentru lansare

Bifează fiecare rând înainte de a anunța site-ul. Multe dintre ele sunt verificate automat în administrare → **Stare sistem → Lista de verificare pentru lansare**.

## Hosting și securitate
- [ ] PHP 8.2+ cu extensiile cerute (instalatorul le verifică)
- [ ] Certificat SSL activ; `http://` redirecționează spre `https://`
- [ ] Adresa site-ului din configurare începe cu `https://`
- [ ] `/install/` răspunde 403
- [ ] `Stare sistem → Fișiere protejate`: toate verzi (`/app/...`, `/.htaccess` și stocarea privată nu sunt accesibile din browser)
- [ ] Stocarea privată este în afara `public_html` (recomandat)
- [ ] Toți administratorii au verificarea în doi pași activă și și-au salvat codurile de recuperare
- [ ] Există cel puțin o copie de siguranță a bazei de date făcută din cPanel (*Backup*)

## E-mail
- [ ] SMTP configurat (*Setări → E-mail*) și e-mailul de test a ajuns
- [ ] Adresa expeditorului este pe domeniul site-ului
- [ ] Domeniul are înregistrări SPF și DKIM (cPanel → *Email Deliverability*: ambele „Valid”); DMARC recomandat
- [ ] Destinatarii notificărilor sunt setați (*Setări → Notificări*)
- [ ] Cron rulează la 5 minute (*Stare sistem*: „ultima rulare” sub 10 minute)

## Conținut
- [ ] Datele firmei: denumire, CUI, nr. Registrul Comerțului, sediu (*Setări*), afișate în pagina *Date societate*
- [ ] E-mail și telefon de contact completate
- [ ] Politica de confidențialitate și politica de cookie-uri completate **și validate juridic** (bifa „validat juridic” în editor), fără mențiunea „[DE COMPLETAT]”
- [ ] Textul de consimțământ pentru materiale prin e-mail verificat (*Setări → Confidențialitate*)
- [ ] Pagina *Despre*: textul de prezentare (despre firmă și echipă, fără numele unei persoane) completat cu date reale sau lăsat dezactivat
- [ ] Pe site nu apare numele reprezentantului nicăieri (butoanele spun „Discută cu un reprezentant Radiant Consulting”); câmpul *Reprezentant legal* din Setări este doar intern
- [ ] Secțiunea „Ce spun clienții” rămâne dezactivată până există testimoniale reale, cu acordul scris al clienților
- [ ] Logoul oficial (inclus în site) verificat în antet, subsol, e-mailuri și pe iconița din fila browserului; numele afișat în logo este „Radiant Consulting”, denumirea juridică „Radiant Advanced Consulting SRL” apare în subsol și în paginile legale
- [ ] Prețurile nu sunt afișate decât dacă au fost aprobate

## Conținut de completat de client (conceptul „Homepage V2”)
Conceptul spune că meniurile, serviciile și etapele metodologice sunt propuneri preliminare. Pe site au fost folosite textele din concept, fără conținut inventat; rămân de completat:
- [ ] Domeniile de consultanță cu eticheta „De completat” (*Conținut → Stare: De completat*): **Managementul performanței**, **Sisteme de management al calității**, **Transformare digitală și IT**, **Resurse umane**. Au acum doar fraza din concept. Partea de **marketing** din *Vânzări și marketing* (poziționare, brand) nu are încă text detaliat. Ștergeți nota internă după completare.
- [ ] Cele trei articole propuse (*Creștere economică sau dezvoltare organizațională?*, *Costul invizibil al lipsei de sistematizare*, *De la compania dependentă de antreprenor la organizația autonomă*) sunt ciorne nepublicate: de scris, apoi de publicat.
- [ ] Business Lab: doar **Business Diagnostic** (Radarul) funcționează. *Maturity Assessment*, *Business Simulators* și *Business Benchmark* apar „În dezvoltare”, fără link, cum cere conceptul.
- [ ] Pagina LinkedIn (*Setări → Pagina LinkedIn*): opțională; apare în subsol doar după completare.
- [ ] Pagina „Termeni și condiții” din subsolul conceptului **nu a fost creată**: necesită un text juridic validat. Se adaugă ca pagină juridică și în meniul de subsol.
- [ ] Conceptul menționează „studii de caz” la Perspective; site-ul nu le promite până nu există.
- [ ] Textele în engleză (manifestul, denumirile secțiunilor, motto-ul) verificate de client.

## Varianta în engleză (versiunea 1.1.0)
Traducerile sunt făcute de dezvoltator și sunt marcate „de verificat”. Panoul principal arată câte au rămas.
- [ ] Prima pagină în engleză citită și bifată *Traducerea a fost verificată* (*Conținut → Prima pagină → English*)
- [ ] Fiecare pagină cu „EN de verificat” citită și bifată (*Conținut*, filtrul *Stare → Engleza de verificat*)
- [ ] Radarul în engleză: întrebările, observațiile și acțiunile citite (*Radarul → versiunea publicată → English*), apoi bifat
- [ ] Etichetele în engleză din meniuri (*Conținut → Meniuri*)
- [ ] Titlul și descrierea SEO în engleză, textul „Despre” în engleză (*Setări*)
- [ ] Textul de consimțământ în engleză (*Setări → Confidențialitate*)
- [ ] Paginile juridice în engleză: dacă nu au o traducere validată juridic, lasă-le fără variantă în engleză (*Șterge versiunea în engleză*); varianta în română rămâne cea valabilă
- [ ] Comutatorul RO / EN încercat pe telefon pe câteva pagini; `https://domeniu/en/` răspunde
- [ ] Un Radar complet la `/en/radar`, cu raportul cerut pe e-mail: e-mailul ajunge în engleză
- [ ] Modul de mentenanță este **oprit** (*Sistem → Mod de mentenanță*)

## Business Lab (versiunea 1.2.0)
- [ ] Cele patru carduri din prima pagină și din `/business-lab` trimit la instrumente, în română și în engleză
- [ ] Maturity Assessment (`/business-lab/maturitate`): o evaluare completă; rezultatul are indicele, profilul și primul pas
- [ ] Business Simulators (`/business-lab/simulatoare`): fiecare dintre cele trei simulatoare, cu cifre cunoscute, pe telefon
- [ ] Business Benchmark (`/business-lab/benchmark`): comparația pentru codul CAEN al unei firme cunoscute; sursa Eurostat apare sub formular
- [ ] Textele în engleză ale celor trei instrumente citite (`/en/business-lab/…`); corecturile trimise dezvoltatorului

## Funcțional (5 minute, pe telefon și pe calculator)
- [ ] Radarul: parcurgere completă, rezultatul apare fără e-mail
- [ ] Radarul: „Trimite-mi raportul” → e-mailul ajunge; contactul apare în CRM
- [ ] Formularul de contact → notificarea ajunge la echipă; solicitarea apare în *Solicitări*
- [ ] Cererea de ofertă → la fel
- [ ] Abonarea la materiale → e-mail de confirmare → link → statut „abonat” în CRM
- [ ] Linkul de dezabonare dintr-un e-mail de marketing funcționează
- [ ] Resetarea parolei din administrare trimite e-mailul

## SEO și vizibilitate
- [ ] `https://domeniu/sitemap.xml` și `https://domeniu/robots.txt` răspund
- [ ] Site-ul adăugat în Google Search Console; sitemap trimis
- [ ] Profilul Google Business (opțional) are adresa site-ului
- [ ] Imaginea de partajare apare corect (testează un link în LinkedIn / Facebook)
