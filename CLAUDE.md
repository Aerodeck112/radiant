# Reguli permanente ale proiectului (de la client)

Se aplică oricărei modificări a site-ului, administrării, e-mailurilor, conținutului inițial, traducerilor și documentației livrate clientului.

## Fără numele unei persoane pe site

- **Pe site nu apare nicăieri numele reprezentantului** (nici numele complet, nici prenumele), în nicio limbă: butoane, titluri, texte, SEO, e-mailuri trimise vizitatorilor, Radar, pagina de mentenanță, date societate.
- În locul lui: **„Discută cu un reprezentant Radiant Consulting”** / **„Talk to a Radiant Consulting representative”**. Textele despre firmă vorbesc despre firmă și echipă („Radiant Advanced Consulting SRL este un cabinet de consultanță…”).
- Câmpul *Reprezentant legal* din Setări este doar intern și nu se afișează pe site.
- Verificări automate: testul unitar „Regula clientului” din `tests/run.php` (sursa site-ului) și `pagesWithPersonName` din `tests/e2e/lib.js` (paginile publice RO/EN, traseele 10–13). Site-urile deja instalate sunt curățate de `Radiant\Upgrade::removePersonName()`.

## Alte reguli

- Fără informații inventate: experiență, testimoniale, prețuri, date de contact, fotografii, adresa LinkedIn. Pagina „Termeni și condiții” nu se scrie fără text juridic validat.
- Administrarea rămâne în română; site-ul public este în română și engleză (`/en/…`). Traducerile noi se marchează „de verificat de client”.
- Datele personale din documentele primite de la client (de exemplu antetul cu CNP) nu se copiază în depozit și nu se folosesc.
- Cheia privată de semnare (`keys/update-signing.key`) nu intră niciodată în git sau în arhive.
