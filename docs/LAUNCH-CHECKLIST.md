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
- [ ] Pagina *Despre*: biografia lui Angelo completată cu date reale sau lăsată dezactivată
- [ ] Fotografia lui Angelo (opțional) încărcată cu text alternativ
- [ ] Secțiunea „Ce spun clienții” rămâne dezactivată până există testimoniale reale, cu acordul scris al clienților
- [ ] Logoul oficial (inclus în site) verificat în antet, subsol, e-mailuri și pe iconița din fila browserului; numele afișat în logo este „Radiant Consulting”, denumirea juridică „Radiant Advanced Consulting SRL” apare în subsol și în paginile legale
- [ ] Prețurile nu sunt afișate decât dacă au fost aprobate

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
