# Radarul Radiant — regulile de calcul

Documentul descrie exact cum produce Radarul rezultatul. Motorul este determinist: aceleași răspunsuri dau întotdeauna același rezultat. Nu folosește inteligență artificială, comparații cu alte firme sau scoruri ascunse.

Codul este în `site/app/src/Diagnostic/Engine.php` și `Finance.php`. Definiția v1 (întrebări, răspunsuri, texte) este în `site/app/seed/diagnostic.php`. Definiția se poate modifica din administrare → *Radarul (întrebări)*, ca versiune nouă.

## 1. Ce se completează

1. **Alegerea din primul ecran** (opțional): ce s-ar bloca primul dacă proprietarul ar lipsi o săptămână. Variantele sunt vânzări, decizii, livrare sau „nimic important”.
2. **Context**: domeniul de activitate, rolul persoanei și dacă răspunde pentru întreaga firmă sau pentru un departament.
3. **Cifre financiare** (toate opționale): anul, moneda (RON sau EUR), cifra de afaceri, profitul net și numărul de angajați. Pentru fiecare se poate da:
   - o valoare exactă;
   - un interval predefinit;
   - „prefer să omit”.
4. **Opt întrebări**, câte două pe fiecare zonă: vânzări, livrare și responsabilități, decizii, măsurarea rezultatelor. Fiecare are patru variante și opțiunea „Nu știu / nu se aplică”.

## 2. Niveluri

Fiecare variantă de răspuns are un **nivel de organizare** de la 0 la 3:

| Nivel | Sens |
|---|---|
| 0 | Informal: depinde de memorie și de reacția clienților |
| 1 | Depinde de anumite persoane |
| 2 | Parțial organizat, fără verificare regulată |
| 3 | Organizat și verificat regulat |

Nivelul **nu este un scor de performanță**. Descrie cât de verificabilă este o practică. Nu se combină cu cifrele financiare.

**Nivelul unei zone** este media nivelurilor răspunsurilor din zona respectivă, rotunjită la 2 zecimale.

- Răspunsurile „Nu știu” nu intră în medie.
- Dacă o zonă are doar „Nu știu”, nivelul ei rămâne **necalculat**. Nu se completează cu o valoare presupusă.

## 3. Observația principală („Ce merită verificat prima dată”)

1. Se iau toate răspunsurile date (fără „Nu știu”).
2. Se alege răspunsul cu **nivelul cel mai mic**.
3. La egalitate, câștigă întrebarea din **zona aleasă în primul ecran**. Corespondența este:

   | Alegere în primul ecran | Zonă |
   |---|---|
   | vânzări | vânzări |
   | decizii | decizii |
   | livrare | livrare |
   | nimic | măsurare |

4. Dacă egalitatea persistă, câștigă întrebarea care apare **prima** în chestionar.
5. Dacă nivelul cel mai mic este 3 (totul organizat), se afișează **observația generală** din definiție, în loc de o problemă inventată.
6. Dacă nu există niciun răspuns valid, se afișează nota pentru „prea multe răspunsuri «Nu știu»”.

Observația principală are trei texte, scrise în definiție pentru fiecare variantă de răspuns:

- **ce ai indicat** (reformularea răspunsului, fără interpretare);
- **ce merită verificat** (o întrebare concretă);
- **ce poți face săptămâna aceasta** (o acțiune mică, verificabilă).

**A doua zonă de urmărit** este zona cu nivelul cel mai mic dintre celelalte, dacă are nivel sub 3.

## 4. Variante de text după context

Orice text din definiție poate avea trei variante:

- `default`;
- `solo`: firmă fără angajați, adică numărul de angajați este exact 0 sau intervalul are maximul 0;
- `department`: persoana a ales „Departamentul sau divizia mea”.

Dacă o variantă lipsește, se folosește `default`.

## 5. Calcule financiare

**Citirea sumelor.** Sunt acceptate formatele românești uzuale: `1.250.000`, `1 250 000`, `1250000,50`, `-50.000`, cu sau fără „lei”/„RON”/„EUR”. Sunt respinse textul, notația științifică și valorile peste 10¹³.

**Marja netă** = profit net ÷ cifra de afaceri × 100.

- Se calculează **exact**, cu o zecimală, doar dacă ambele valori sunt exacte.
- Se calculează ca **interval**, de exemplu „între 8% și 12%”, dacă cel puțin una este interval și intervalul rezultat are cel mult 10 puncte procentuale lățime.
- Dacă intervalele sunt prea largi, se spune doar dacă firma a fost **pe profit sau pe pierdere**, fără procent.
- **Nu** se calculează în aceste cazuri, și se explică de ce:
  - una dintre valori lipsește;
  - cifra de afaceri este zero sau nu are un minim pozitiv;
  - profitul exact este mai mare decât cifra de afaceri exactă (probabil ani diferiți).

**Cifra de afaceri pe angajat** = cifra de afaceri ÷ numărul de angajați.

- Se calculează exact sau ca interval, după aceleași principii.
- Nu se calculează dacă numărul de angajați lipsește sau este 0.
- Valorile sunt rotunjite la mie peste 10.000 și la sută sub această valoare (de exemplu 128.000, nu 127.843,21), ca să nu sugereze o precizie pe care datele nu o au.

Cifrele financiare **nu** sunt comparate cu alte firme și **nu** influențează observația principală.

## 6. Ce se salvează și când

- La pornire și la finalizare se înregistrează un **eveniment anonim**: tipul, data, versiunea și alegerea din primul ecran. Fără răspunsuri și fără date personale.
- Răspunsurile rămân în browser (`sessionStorage`) până când persoana alege să primească raportul pe e-mail sau să discute rezultatul. Abia atunci se salvează, cu acordul ei explicit:
  - răspunsurile și rezultatul;
  - datele de contact;
  - contactul în CRM.
- Fiecare rezultat salvat păstrează **versiunea definiției** folosite. Modificarea întrebărilor nu schimbă rezultatele vechi.
- În administrare, cifrele financiare dintr-un rezultat sunt vizibile doar utilizatorilor cu permisiunea financiară: administrator și consultant comercial.

## 7. Verificare

`php tests/run.php` rulează testele motorului:

- determinismul;
- regula de egalitate;
- răspunsurile „Nu știu”;
- variantele de text;
- respingerea valorilor invalide;
- toate cazurile de calcul financiar.
