# Manual de administrare

Ghid pentru lucrul zilnic în panoul de administrare: `https://domeniul-tau.ro/admin`.

## 1. Conturi și roluri

| Rol | Ce poate face |
|---|---|
| **Administrator** | Tot: setări, utilizatori, actualizări, etapele CRM, jurnalul de audit, plus tot ce pot celelalte roluri. Verificarea în doi pași este obligatorie. |
| **Consultant comercial** | Solicitări, contacte (CRM), cifrele financiare din rezultatele Radarului, export CSV, e-mail marketing, jurnalul de e-mailuri. |
| **Editor** | Prima pagină, pagini și articole, meniuri, imagini, redirecționări, întrebările Radarului. **Nu** vede contacte, solicitări sau date financiare. |

Permisiunile se verifică pe server. Un link deschis direct, fără drept, răspunde „Nu ai acces la această secțiune” și încercarea apare în jurnalul de audit.

**Utilizatori noi** (*Sistem → Utilizatori*, doar administratorul):

1. Completează numele, e-mailul și rolul.
2. Alege cum primește persoana accesul:
   - **invitație pe e-mail**, cu un link de setare a parolei valabil 72 de ore;
   - **parolă temporară**, afișată o singură dată, pe care persoana trebuie să o schimbe la prima autentificare.
3. Din aceeași pagină poți retrimite invitația, debloca un cont, reseta verificarea în doi pași sau dezactiva un cont. Un cont dezactivat nu se șterge: istoricul și notițele rămân.
4. Ultimul administrator activ nu poate fi retrogradat sau dezactivat, iar nimeni nu își poate schimba propriul rol.

**Verificarea în doi pași** (*Profilul meu*):

- La prima autentificare, administratorul scanează codul QR cu o aplicație de autentificare și primește **10 coduri de recuperare**.
- Fiecare cod de recuperare funcționează o singură dată. Din profil se pot genera coduri noi; cele vechi devin invalide.
- Dacă un administrator pierde telefonul și codurile, alt administrator îi poate reseta verificarea din *Utilizatori*.

**Parola uitată**: pe ecranul de autentificare, *Am uitat parola*. Linkul primit pe e-mail este valabil 60 de minute și se poate folosi o singură dată.

**Blocare**: după 5 parole greșite, contul se blochează 15 minute.

## 2. Panoul principal

- Activitatea pe 7, 30, 90 sau 365 de zile: solicitări pe tipuri, contacte noi, abonați.
- **Radarul**: câte persoane au pornit, câte au terminat, câte au cerut raportul sau o discuție. Fiecare procent își arată numitorul, de exemplu „12 din 40 care au terminat”.
- **De făcut**: următorii pași din CRM cu termen în următoarele 7 zile. Apar întâi cei atribuiți ție, apoi cei nealocați. Termenele depășite sunt marcate.
- Ultimele solicitări, starea e-mailurilor și avertismentele de sistem (cron oprit, SMTP neconfigurat).

## 3. Solicitări și contacte (CRM)

**Solicitări** (*Activitate → Solicitări*) conține toate cererile venite de pe site:

- contact;
- cerere de ofertă;
- program de vânzări;
- raportul Radarului;
- discuție despre rezultat;
- abonare.

Fiecare solicitare are o stare: *Nouă*, *În lucru*, *Rezolvată* sau *Spam*. Starea se schimbă din listă sau din fișa contactului.

**Contacte** reunește toate solicitările aceleiași persoane, după adresa de e-mail, într-o singură fișă.

- **Etapă, responsabil, următorul pas și termen**: în partea de sus a fișei. Schimbarea etapei sau a responsabilului se notează automat în cronologie.
- **Notițe**: notă, apel, întâlnire sau e-mail. Rămân în cronologie, cu autorul și data.
- **Rezultatele Radarului**: răspunsurile și observația principală. Cifrele financiare sunt vizibile doar administratorului și consultantului comercial.
- **Marketing**:
  - statutul (*abonat*, *în așteptarea confirmării*, *dezabonat*) și istoricul acordurilor (data, sursa, textul acceptat);
  - **Retrage acordul** oprește imediat orice mesaj de marketing;
  - **Abonează** se folosește doar dacă persoana a cerut explicit. Bifa de confirmare este obligatorie și trimite un e-mail de confirmare, deci nu abonează direct.
- **Drepturile persoanei (GDPR)**:
  - **Exportă datele** descarcă tot ce există despre persoană;
  - **Șterge definitiv** cere tastarea cuvântului `ȘTERGE`. Adresa rămâne doar în lista de suprimare, ca să nu mai primească mesaje.

**Etapele** procesului de vânzare se configurează din *Contacte → Etape*: denumire, ordine, tip (*În lucru*, *Câștigat*, *Închis / pierdut*). Doar administratorul poate adăuga, redenumi sau reordona etape; consultantul comercial mută contactele între ele.

**Filtre**: căutare după nume, firmă sau e-mail; etapă; responsabil; tipul solicitării; sursă; statut de marketing; următorul pas (întârziat, în următoarele 7 zile, fără pas stabilit). Lista se poate ordona după activitate, dată, nume sau termen.

**Export CSV** (*Contacte → Export*):

- se aleg coloanele;
- cifrele financiare apar doar pentru rolurile cu permisiune;
- fișierul este protejat împotriva formulelor (o celulă care începe cu `=`, `+`, `-` sau `@` nu se execută în Excel);
- fiecare export apare în jurnalul de audit.

## 4. Conținut

**Regula numelui**: pe site nu apare numele unei persoane. Butoanele și titlurile spun „Discută cu un reprezentant Radiant Consulting” (în engleză „Talk to a Radiant Consulting representative”), iar textele vorbesc despre firmă. Câmpul *Reprezentant legal* din *Setări → Firma* este doar intern. Când scrii texte noi, păstrează regula.

**Prima pagină** (*Conținut → Prima pagină*):

- Structura urmează conceptul „Homepage V2”: primul ecran cu manifestul, apoi secțiunile Filosofie, Efectul Radiant, Reflecție (întrebările și întrebarea interactivă cu patru alegeri), Business Lab, Consultanță, Metodologie, Diferența, Perspective și Discuție.
- Numerele secțiunilor („01 / Radiant Philosophy”) se pun automat: o secțiune ascunsă nu consumă un număr.
- În câmpurile marcate „Titlu” sau „Manifest”, semnul `|` începe un rând nou. Inelele din Filosofie și etapele ciclului din Efect se scriu tot separate cu `|`.
- Textele de la Filosofie, Efect și Diferență apar și pe pagina */filosofie*; instrumentele din Business Lab apar și pe */business-lab*. Le editezi o singură dată, aici.
- Un instrument Business Lab fără adresă apare „În dezvoltare” și nu are link. Când un instrument nou devine disponibil, completează-i adresa.
- Cele patru alegeri din Reflecție sunt legate de razele mărcii și de primul pas din Radar: le poți schimba textul, nu și numărul.
- Fiecare secțiune se editează separat și se poate ascunde.
- **Salvează ciorna** păstrează modificările fără să le publice; **Previzualizează** le arată exact ca pe site.
- **Publică prima pagină** le face vizibile.
- Ultimele 10 versiuni publicate rămân în istoric și se pot încărca înapoi în ciornă.
- Secțiunea de citate rămâne ascunsă până există cel puțin un citat real, cu acordul scris al persoanei.

**Pagini și articole**: pagini simple, domenii de consultanță, programe, articole (Perspective), pagini juridice.

- **Domeniile de consultanță** au o denumire în engleză (apare deasupra titlului) și o **notă internă „de completat”**. Cât timp nota există, domeniul apare cu eticheta „De completat” în listă, iar panoul principal amintește câte texte sunt neterminate. Nota nu apare pe site; ștergeți-o după ce textul este complet. Filtrul *Stare → De completat* arată toată lista.
- Cele trei titluri de articole propuse de client sunt **ciorne nepublicate**, cu aceeași notă. Se scriu și se publică din editor.
- Pașii numerotați (de exemplu cele șase etape ale metodologiei) au un câmp opțional pentru denumirea în engleză („Understand”).

- Conținutul se compune din blocuri: secțiune de text, pași numerotați, îndemn la acțiune, trimitere către Radar și fișa de urmărire a ofertelor.
- Textul acceptă doar formatare sigură. Scripturile și stilurile sunt eliminate automat.
- Fiecare publicare păstrează o revizie, care se poate restaura.
- Schimbarea adresei unei pagini publicate creează automat o redirecționare 301 de la adresa veche.
- Câmpurile SEO (titlu, descriere, imagine de partajare) sunt opționale. Dacă lipsesc, se folosesc titlul și primul paragraf.

**Varianta în engleză** (din versiunea 1.1.0):

- Site-ul are aceleași pagini și în engleză, la adresele `/en/…`: `/en/philosophy`, `/en/consulting`, `/en/methodology`, `/en/request-a-proposal` etc. Comutatorul **RO / EN** din meniu deschide aceeași pagină în cealaltă limbă.
- Administrarea rămâne în română. Fiecare pagină, articol și prima pagină au două file: **Română** și **English**.
- În fila English editezi textele, titlul SEO și adresa în engleză (*Adresă în engleză*, de exemplu `strategic-management`). Paginile fixe (Filosofie, Contact…) au adresa deja tradusă.
- **Traducerile au fost făcute de dezvoltator și trebuie verificate de tine.** Până atunci, lista de conținut arată „EN de verificat”, iar panoul principal amintește câte pagini mai sunt. După ce citești și corectezi o pagină, bifează **Traducerea a fost verificată** și publică.
- O pagină fără text în engleză („EN lipsă”) nu apare pe varianta în engleză: nu are link în comutator, iar adresa ei sub `/en/` dă 404.
- *Șterge versiunea în engleză* scoate pagina de pe varianta în engleză, fără să atingă textul în română.
- Prima pagină în engleză se publică separat de cea în română și are propriul istoric.
- În **Meniuri**, coloana *Etichetă în engleză* dă textul afișat pe paginile `/en/`. Un element fără etichetă în engleză folosește eticheta în română.
- În **Setări → Firma / SEO / Despre** sunt câmpuri separate pentru engleză (titlul și descrierea primei pagini, textul de prezentare din pagina Despre).

**Meniuri**: meniul principal și cel din subsol; ordinea se stabilește prin numărul din coloana „Ordine”. Adresele din prima versiune a site-ului (`/servicii`, `/cum-lucram`, `/resurse` și paginile lor) trimit automat, permanent (301), la cele noi (`/consultanta`, `/metodologie`, `/perspective`); nu trebuie create redirecționări pentru ele.

**Imagini și logo**:

- formate JPEG, PNG, WebP sau SVG; fișierele SVG sunt curățate de scripturi;
- textul alternativ este obligatoriu;
- logoul oficial Radiant Consulting este deja inclus în site (antet, subsol, administrare, e-mailuri, iconițe, imaginea de distribuire);
- un logo încărcat aici și ales la „Logo pentru fundal închis” îl înlocuiește în antetul și subsolul site-ului; e-mailurile și iconițele rămân cu logoul inclus (se schimbă prin regenerarea fișierelor, vezi README).

**Redirecționări**: adresă veche → adresă nouă (301), cu numărul de accesări.

## 5. Radarul (întrebări)

Regulile de calcul sunt descrise în [REGULI-DIAGNOSTIC.md](REGULI-DIAGNOSTIC.md).

- Întrebările se modifică doar prin **versiuni**:
  1. *Creează ciornă din versiunea publicată*;
  2. modifici;
  3. *Salvează ciorna*: sistemul semnalează pe loc problemele (întrebări fără variante, niveluri lipsă, texte goale);
  4. *Publică versiunea*, după ce lista de probleme este goală.
- Rezultatele vechi rămân legate de versiunea cu care au fost obținute.
- Pentru fiecare versiune se vede câte rezultate au fost obținute cu ea.

**Radarul în engleză** (din versiunea 1.1.0):

- Radarul funcționează și la `/en/radar`: întrebările, rezultatul și raportul trimis pe e-mail sunt în engleză. Contactul primește e-mailurile în limba în care a completat formularul (vezi coloana *Limbă* din fișa contactului).
- Textele în engleză fac parte din aceeași versiune a Radarului. În editorul unei versiuni, fila **English** arată deasupra fiecărui câmp textul în română și numără textele netraduse.
- Regulile de calcul (zone, niveluri, ordinea priorităților) sunt comune celor două limbi: le schimbi doar în fila Română.
- Textele în engleză ale versiunii publicate se pot corecta direct (fără versiune nouă), pentru că nu schimbă rezultatele. Rezultatele deja obținute își păstrează textul de atunci.
- Și aici, după verificare, bifează **Traducerea a fost verificată**.
- Sumele se pot scrie în ambele formate: `1.250.000` sau `1,250,000`.

## 5b. Instrumentele Business Lab (din versiunea 1.2.0)

Pe lângă Radar, Business Lab are trei instrumente publice, în română și în engleză. Nu cer cont, nu salvează nimic și nu creează contacte: rezultatul se calculează pe server și apare doar pe ecranul vizitatorului. Nu apar în CRM sau în statistici.

| Instrument | Adresa în română | Adresa în engleză | Ce face |
|---|---|---|---|
| Maturity Assessment | `/business-lab/maturitate` | `/en/business-lab/maturity` | 18 practici în 6 dimensiuni (strategie, procese, indicatori, calitate, oameni, digital), scara cu 4 niveluri + „Nu știu”. Rezultat: indice 0–100, profilul pe dimensiuni, dimensiunea cea mai slabă cu primul pas. |
| Business Simulators | `/business-lab/simulatoare` | `/en/business-lab/simulators` | Preț și volum, prag de rentabilitate, încasări și numerar. |
| Business Benchmark | `/business-lab/benchmark` | `/en/business-lab/benchmark` | Compară cifra de afaceri, valoarea adăugată și costul cu personalul pe persoană și rata excedentului brut din exploatare cu media sectorului din România (date Eurostat). |

- **Cardurile** din prima pagină și din pagina Business Lab se editează în *Conținut → Prima pagină*, secțiunea Business Lab: denumire, text, adresă. Un card fără adresă apare „În dezvoltare”.
- **Textele instrumentelor** (întrebări, explicații, formule) sunt fixe, în cod, ca regulile Radarului: nu se editează din administrare. O schimbare se face de dezvoltator și ajunge printr-o actualizare. Traducerile în engleză sunt făcute de dezvoltator și trebuie verificate de client; corecturile se trimit dezvoltatorului.
- **Datele Business Benchmark** sunt cele publicate de Eurostat pentru România (anul 2024, actualizate de Eurostat la 30.09.2026). Sursa, anul și cursul EUR/RON folosit apar pe pagină. Când Eurostat publică un an nou, dezvoltatorul reîmprospătează datele și livrează o actualizare (vezi *UPDATES-DEVELOPER*).
- Media sectorului este un raport între totaluri, nu o mediană. Unde Eurostat nu publică o valoare (din motive de confidențialitate), comparația folosește nivelul mai larg și spune asta lângă rezultat.
- Rezultatele sunt orientative și nu înlocuiesc analiza unui consultant sau a contabilului; fiecare pagină o spune.
- Un vizitator poate face cel mult 120 de calcule pe oră, ca protecție împotriva abuzului.

## 6. E-mail marketing

**Principiu**: mesajele de marketing pleacă doar către persoanele care și-au confirmat abonarea prin e-mail (dublă confirmare). Cererea raportului sau a unei oferte **nu** abonează pe nimeni.

- **Liste**: grupuri alcătuite manual sau prin import CSV.
  - Importul **nu** abonează pe nimeni. Persoanele noi primesc un e-mail de confirmare numai dacă bifezi că au cerut explicit materialele și indici sursa acordului.
- **Segmente**: reguli după interes (serviciu), mărimea firmei, domeniu, sursa contactului, etapa CRM, tipul solicitării, listă.
- **Șabloane**: antet și subsol comune; corpul mesajului se scrie în HTML simplu.
- **Campanii**:
  1. Alege publicul: liste, segmente sau „toți abonații”. Numărul de destinatari eligibili se calculează pe loc.
  2. Scrie subiectul, textul de previzualizare și corpul.
  3. **Previzualizează** și **Trimite un test** la propria adresă.
  4. **Trimite acum** sau **Programează** (ora României).
- **La trimitere**: cron trimite în tranșe. Fiecare destinatar este verificat din nou chiar înainte de trimitere; cine s-a dezabonat între timp este sărit.
- **Pauză / reluare** se pot folosi oricând în timpul trimiterii.
- **Dezabonare**: fiecare mesaj de marketing are linkul de dezabonare și antetul `List-Unsubscribe` (dezabonare într-un clic din Gmail, Outlook etc.). Dezabonarea este imediată.
- **Statistici**: trimise, eșuate, dezabonări. Deschiderile nu se măsoară: nu folosim pixeli de urmărire.

**Jurnal e-mailuri**: fiecare mesaj trimis de site, cu starea lui (în coadă, trimis, eșuat cu motivul, sărit). Un mesaj eșuat se poate retrimite.

## 7. Setări (administrator)

- **Firma**: denumire, reprezentant, CUI, nr. Registrul Comerțului, sediu, e-mail și telefon de contact.
- **E-mail (SMTP)**: server, port, criptare, utilizator, parolă (păstrată criptat), expeditor. **Trimite e-mail de test** arată eroarea exactă dacă nu merge.
- **Notificări**: cine primește e-mail la o solicitare nouă.
- **Confidențialitate**:
  - textul de consimțământ pentru marketing, în română și în engleză (pentru formularele de pe `/en/`); fiecare modificare creează o versiune nouă, separat pe limbă, iar acordurile vechi păstrează textul acceptat atunci;
  - perioadele de păstrare a datelor (de exemplu rezultatele Radarului 24 de luni, jurnalul de e-mailuri 12 luni). Curățarea rulează zilnic prin cron.
- **Stare sistem**:
  - PHP, baza de date, spațiu liber, ultima rulare cron (cu comanda de copiat);
  - verificarea fișierelor protejate;
  - **Lista de verificare pentru lansare**;
  - butonul *Rulează cron acum*.
- **Jurnal de audit**: autentificări, schimbări de setări, exporturi, ștergeri, publicări, accese refuzate.

## 8. Actualizări (administrator)

1. Primești de la dezvoltator un fișier `radiant-consulting-update-vX.Y.Z.zip`.
2. *Sistem → Actualizări* → alege fișierul → **Încarcă și verifică**.
3. Sistemul verifică semnătura digitală, integritatea fiecărui fișier și compatibilitatea versiunii. Un pachet modificat sau nesemnat este respins înainte de orice schimbare.
4. Citește noutățile, bifează că ai înțeles că se face o copie de siguranță, apoi **Aplică actualizarea**.
5. Site-ul intră câteva secunde în mentenanță. Se face copia de siguranță (fișiere și bază de date), se copiază fișierele, rulează migrațiile și se verifică funcționarea.
6. Dacă un pas eșuează, sistemul revine **automat** la versiunea anterioară și îți arată motivul.

**Restaurare manuală**:

- Din lista copiilor de siguranță se poate reveni la starea dinaintea unei actualizări.
- **Atenție**: restaurarea bazei de date pierde ce s-a adăugat după copie (contacte, solicitări). Folosește-o doar dacă actualizarea a stricat ceva.

**Dacă administrarea nu se mai deschide** după o actualizare întreruptă:

1. Deschide `https://domeniul-tau.ro/recover/`.
2. Codul de recuperare este în fișierul `recovery-code.php` din folderul privat `radiant_data_...`, citit din cPanel → File Manager.
3. Alege copia de siguranță cea mai recentă → **Restaurează**.

## 9. Cron

Comanda din *Stare sistem* trebuie să ruleze la 5 minute. La fiecare rulare, cron:

- trimite e-mailurile din coadă (notificări, rapoarte, confirmări, campanii programate);
- reîncearcă mesajele eșuate temporar;
- o dată pe zi, șterge datele expirate conform perioadelor de păstrare.

Dacă cron nu a rulat de peste 30 de minute, panoul principal afișează un avertisment.

## 10. Mod de mentenanță (administrator)

*Sistem → Mod de mentenanță* închide temporar site-ul public, de exemplu cât timp schimbi mai multe texte sau verifici traducerile.

- **Pornește mentenanța** (cu confirmare): vizitatorii văd pagina „Lucrăm la site”, în română sau în engleză după adresa deschisă. Titlul și mesajul se scriu în același ecran; **Salvează textele** le păstrează fără să schimbe starea.
- Tu și ceilalți utilizatori autentificați vedeți site-ul normal, cu o bandă care amintește că mentenanța e pornită. Pentru a vedea ce văd vizitatorii, deschide site-ul într-o fereastră privată.
- Pagina de mentenanță răspunde cu codul 503 („indisponibil temporar”) și cu durata estimată, așa că motoarele de căutare nu scot paginile din index la o oprire scurtă. Pentru opriri de mai multe zile, alege o durată realistă.
- Rămân disponibile: administrarea și autentificarea, cron, linkurile de dezabonare, `robots.txt`.
- **Oprește mentenanța și redeschide site-ul** îl face din nou public. Pornirea și oprirea apar în *Jurnal de audit*.
- În timpul unei actualizări, site-ul intră singur, câteva secunde, în mentenanță; asta nu depinde de această setare.
