<?php
/**
 * Conținutul de lansare (română). Folosit doar la instalare; după aceea totul se editează din administrare.
 * Nu conține experiență, certificări, rezultate, prețuri, testimoniale sau date de contact inventate.
 */
defined('RADIANT') || exit;

$S = static fn(string $kicker, string $heading, string $html): array => ['type' => 'section', 'kicker' => $kicker, 'heading' => $heading, 'html' => $html];
$CTA = static fn(string $heading, string $text, string $label, string $url): array => ['type' => 'cta', 'heading' => $heading, 'text' => $text, 'label' => $label, 'url' => $url];

$services = [
    [
        'slug' => 'business-coaching',
        'title' => 'Business coaching pentru antreprenori',
        'title_lines' => 'Business coaching|pentru antreprenori',
        'excerpt' => 'Pentru proprietarul la care ajung toate deciziile și care vrea să conducă firma, nu doar să o țină în funcțiune.',
        'lead' => 'Lucrăm cu proprietarul sau directorul general pe deciziile pe care le amână, pe ce poate delega și pe felul în care își împarte săptămâna între urgențe și direcție.',
        'blocks' => [
            $S('Situația în care te regăsești', 'Firma merge, dar merge prin tine', '<ul><li>Ziua începe cu planuri și se termină cu telefoane, aprobări și probleme ale altora.</li><li>Știi ce ar trebui schimbat, dar nu găsești o după-amiază liberă în care să te ocupi de asta.</li><li>Oamenii buni te întreabă lucruri pe care le-ar putea decide singuri, pentru că nu știu până unde pot merge.</li><li>Într-o firmă mai mare, ești director peste o divizie și simți aceeași presiune la scara echipei tale.</li></ul>'),
            $S('Ce analizăm împreună', 'O săptămână reală, nu una ideală', '<p>Pornim de la calendarul și mesajele din ultimele două săptămâni. Ne uităm la:</p><ul><li>ce decizii au ajuns la tine și câte dintre ele aveau deja un răspuns evident;</li><li>ce subiecte importante au fost amânate și de câte ori;</li><li>cum arată ședințele: cine vorbește, ce se decide, ce se verifică data următoare;</li><li>ce informații îți lipsesc ca să decizi fără să întrebi pe toată lumea.</li></ul>'),
            $S('Ce se poate implementa', 'Reguli simple care îți eliberează timp', '<ul><li><strong>Harta deciziilor:</strong> ce decide echipa singură, ce decide cu informarea ta și ce rămâne la tine, cu limite scrise (de exemplu reducerea maximă sau valoarea unei achiziții).</li><li><strong>Ritmul săptămânal:</strong> o întâlnire scurtă cu fiecare responsabil, pe aceeași structură: rezultat, blocaje, decizii necesare.</li><li><strong>Lista deciziilor amânate:</strong> fiecare are un termen și un pas următor, ca să nu revină în fiecare săptămână.</li><li><strong>Sesiuni de coaching</strong> pe situații concrete, între care testezi o schimbare și revii cu ce s-a întâmplat.</li></ul>'),
            $S('Următorul pas', 'Începe cu o discuție de 45 de minute', '<p>Spune-ne ce decizie te-a costat cel mai mult timp luna trecută. Din discuție reiese dacă are sens un program de coaching, o intervenție pe organizare sau amândouă.</p>'),
            $CTA('Vrei să discutăm despre săptămâna ta?', 'Îți răspundem în cel mult două zile lucrătoare și stabilim o discuție.', 'Solicită o discuție', '/contact'),
        ],
    ],
    [
        'slug' => 'sisteme-si-procese',
        'title' => 'Sisteme și procese de lucru',
        'title_lines' => 'Sisteme și procese|pe care echipa chiar le folosește',
        'excerpt' => 'Pentru firmele în care aceeași activitate se face diferit de fiecare dată și informația se pierde între oameni.',
        'lead' => 'Construim împreună cu echipa instrumentele de lucru de zi cu zi: fișe, registre, liste de verificare și momente de control. Le testăm pe activitatea reală și le ajustăm până când sunt folosite.',
        'blocks' => [
            $S('Situația în care te regăsești', 'Fiecare face cum știe', '<ul><li>Aceeași cerere de la client e tratată diferit, în funcție de cine o preia.</li><li>Un om lipsește o săptămână și nimeni nu știe unde a rămas cu lucrurile lui.</li><li>Ai cumpărat un program sau un CRM, dar datele din el nu sunt la zi.</li><li>În firmele cu mai multe echipe, fiecare departament are propriile tabele și nimeni nu are imaginea completă.</li></ul>'),
            $S('Ce analizăm împreună', 'Drumul unei cereri prin firmă', '<p>Alegem un flux important, de obicei de la cererea clientului până la încasare, și îl urmărim pe cazuri reale:</p><ul><li>unde se notează informația și unde se pierde;</li><li>cine predă cui și ce lipsește la predare;</li><li>unde se așteaptă după o aprobare sau după o persoană;</li><li>ce instrumente există deja și de ce nu sunt folosite.</li></ul>'),
            $S('Ce se poate implementa', 'Instrumente mici, folosite zilnic', '<ul><li><strong>Fișa de urmărire a ofertelor</strong>, cu responsabil, următoarea acțiune și termen.</li><li><strong>Fișa de predare</strong> de la vânzări la livrare: ce s-a vândut, ce s-a promis, cine răspunde.</li><li><strong>Liste de verificare</strong> pentru activitățile care se repetă și unde greșelile costă.</li><li><strong>Reguli de folosire</strong> pentru instrumentele existente (CRM, tabele comune), ca să nu mai fie completate „când are cineva timp”.</li></ul><p>Preferăm să pornim de la ce aveți deja. Un instrument nou apare doar când cel existent nu poate fi adaptat.</p>'),
            $S('Următorul pas', 'Alege fluxul care te costă cel mai mult', '<p>La prima discuție ne spui unde se pierd cele mai multe lucruri: oferte, comenzi, proiecte sau încasări. De acolo începem.</p>'),
            ['type' => 'tool_sheet', 'heading' => 'Exemplu: fișa de urmărire a ofertelor'],
            $CTA('Vrei să vedem un flux din firma ta?', 'Descrie pe scurt unde se pierd lucrurile și revenim cu întrebări.', 'Solicită o ofertă', '/solicita-oferta?serviciu=sisteme-si-procese'),
        ],
    ],
    [
        'slug' => 'managementul-echipei',
        'title' => 'Managementul echipei',
        'title_lines' => 'Managementul echipei:|cine răspunde de ce',
        'excerpt' => 'Pentru firmele în creștere în care sarcinile se suprapun, iar unele rezultate nu au un responsabil clar.',
        'lead' => 'Clarificăm rolurile, responsabilitățile și felul în care se urmăresc rezultatele, astfel încât managerii să conducă echipe, nu doar să rezolve probleme în locul lor.',
        'blocks' => [
            $S('Situația în care te regăsești', 'Oameni buni, rezultate care cad între scaune', '<ul><li>Doi oameni cred că un lucru e responsabilitatea celuilalt.</li><li>Managerii de echipă au fost promovați pentru că erau buni la execuție și acum fac tot ei.</li><li>Ședințele sunt lungi, dar la final nu e clar cine ce face până când.</li><li>Feedbackul apare doar când ceva a mers prost.</li></ul>'),
            $S('Ce analizăm împreună', 'Rolurile reale, nu organigrama', '<ul><li>ce face efectiv fiecare rol într-o săptămână obișnuită;</li><li>ce rezultate au un responsabil unic și care sunt „ale tuturor”;</li><li>cum își petrec managerii timpul: execuție, coordonare sau dezvoltarea oamenilor;</li><li>ce se întâmplă cu deciziile din ședințe.</li></ul>'),
            $S('Ce se poate implementa', 'Claritate scrisă și un ritm de urmărire', '<ul><li><strong>Fișe de rol</strong> scurte, cu rezultatele de care răspunde fiecare și limitele de decizie.</li><li><strong>Matricea responsabilităților</strong> pentru activitățile cheie: cine decide, cine execută, cine e informat.</li><li><strong>Ședința săptămânală</strong> cu structură fixă și registru de decizii verificat data următoare.</li><li><strong>Discuții individuale</strong> lunare între manager și fiecare om, pe rezultate și dezvoltare.</li></ul>'),
            $S('Următorul pas', 'Pornim de la o echipă', '<p>Alegem împreună echipa în care lipsa de claritate costă cel mai mult și lucrăm întâi acolo. Ce funcționează se extinde apoi la celelalte echipe.</p>'),
            $CTA('Spune-ne unde se suprapun responsabilitățile', 'Revenim cu întrebări și cu o propunere de intervenție.', 'Solicită o ofertă', '/solicita-oferta?serviciu=managementul-echipei'),
        ],
    ],
    [
        'slug' => 'organizarea-vanzarilor',
        'title' => 'Organizarea vânzărilor',
        'title_lines' => 'Organizarea vânzărilor:|de la ofertă la decizie',
        'excerpt' => 'Pentru firmele în care vânzările depind de câțiva oameni și nimeni nu știe exact ce oferte sunt deschise.',
        'lead' => 'Punem ordine în felul în care se generează, se urmăresc și se închid ofertele: etape clare, responsabili, termene și o revizie săptămânală care chiar schimbă ceva.',
        'blocks' => [
            $S('Situația în care te regăsești', 'Vânzările merg, dar nu știi de ce', '<ul><li>Ofertele se trimit, apoi se așteaptă răspunsul clientului.</li><li>Cel mai bun agent vinde mult, dar nimeni altcineva nu știe cum.</li><li>Nu poți spune rapid câte oferte sunt deschise, ce valoare au și care sunt blocate.</li><li>Reducerile se dau ca să se închidă luna, fără o regulă.</li></ul>'),
            $S('Ce analizăm împreună', 'Ultimele oferte, una câte una', '<ul><li>ultimele 20–30 de oferte trimise: cine le-a urmărit, cât au durat, de ce s-au pierdut;</li><li>etapele reale prin care trece o vânzare la voi;</li><li>ce informații se cer clientului înainte de ofertă;</li><li>cum se acordă reducerile și cine le aprobă.</li></ul>'),
            $S('Ce se poate implementa', 'Un sistem de vânzări pe care îl poate urma oricine', '<ul><li><strong>Etapele vânzării</strong> definite prin ce trebuie să fie adevărat ca o ofertă să treacă mai departe.</li><li><strong>Registrul ofertelor</strong>, în CRM-ul existent sau într-o fișă comună, cu următoarea acțiune și termen pentru fiecare.</li><li><strong>Revizia săptămânală</strong> a ofertelor, condusă de managerul de vânzări, pe cazuri concrete.</li><li><strong>Reguli pentru reduceri</strong> și contrapartide: ce primește firma în schimbul fiecărei concesii.</li></ul>'),
            $S('Următorul pas', 'Adu ultimele oferte la discuție', '<p>La prima întâlnire ne uităm împreună pe câteva oferte reale. Este cel mai rapid mod de a vedea unde se pierd vânzările.</p>'),
            ['type' => 'tool_sheet', 'heading' => 'Instrumentul de bază: fișa de urmărire a ofertelor'],
            $CTA('Vrei să vedem unde se pierd ofertele?', 'Spune-ne câte oferte trimiteți lunar și cum le urmăriți acum.', 'Solicită o ofertă', '/solicita-oferta?serviciu=organizarea-vanzarilor'),
        ],
    ],
    [
        'slug' => 'training-comercial',
        'title' => 'Training comercial pentru echipe',
        'title_lines' => 'Training comercial|pe situațiile echipei tale',
        'excerpt' => 'Pentru echipele de vânzări care trebuie să exerseze discuții reale cu clienții, nu să asculte teorie.',
        'lead' => 'Sesiunile pornesc de la clienții, ofertele și obiecțiile echipei. Fiecare participant exersează, primește feedback și pleacă cu un lucru de aplicat a doua zi.',
        'blocks' => [
            $S('Situația în care te regăsești', 'Echipa știe teoria, dar discuțiile nu se schimbă', '<ul><li>Agenții trimit oferta înainte să înțeleagă problema clientului.</li><li>La obiecția „e prea scump” urmează imediat o reducere.</li><li>După ofertă, urmărirea se oprește la un e-mail sau două.</li><li>Oamenii noi învață doar urmărindu-i pe cei vechi, fiecare în alt fel.</li></ul>'),
            $S('Ce analizăm împreună', 'Înainte de training', '<ul><li>o discuție cu managerul de vânzări despre obiective și situațiile dificile;</li><li>câteva oferte și conversații reale (anonimizate dacă e nevoie);</li><li>nivelul și experiența participanților.</li></ul>'),
            $S('Ce se poate implementa', 'Exercițiu, feedback, aplicare', '<ul><li>Sesiuni practice pe situațiile echipei: discuția de descoperire, prezentarea ofertei, obiecțiile, urmărirea, negocierea.</li><li>Scenarii scrise pe baza clienților voștri, folosite apoi de manager în ședințe.</li><li>Un plan de aplicare pentru fiecare participant și o verificare după câteva săptămâni.</li></ul><p>Formatul (la sediul vostru, online sau mixt), durata și numărul de sesiuni se stabilesc după discuția inițială.</p>'),
            $S('Următorul pas', 'Vezi programele sau cere o variantă adaptată', '<p>Programele de pe site sunt puncte de plecare. Le adaptăm la produsul, clienții și nivelul echipei.</p>'),
            $CTA('Vrei un program pentru echipa ta?', 'Spune-ne câți oameni participă și ce vând.', 'Vezi programele', '/programe'),
        ],
    ],
];

$courses = [
    [
        'slug' => 'urmarirea-ofertelor-pana-la-decizie',
        'title' => 'Urmărirea ofertelor până la decizie',
        'excerpt' => 'Ce face agentul după ce a trimis oferta, ca să ajungă la un „da” sau la un „nu” clar, nu la tăcere.',
        'lead' => 'Un program practic pentru agenții care trimit oferte și apoi așteaptă. Exersăm pașii de după ofertă, pe ofertele reale ale echipei.',
        'meta' => [
            'audience_short' => 'Agenți de vânzări B2B',
            'audience' => 'Agenți de vânzări și key account manageri care trimit oferte către alte firme.',
            'format' => 'La sediul vostru, online sau mixt. Durata se stabilește după discuția inițială.',
            'group' => 'Recomandăm grupuri mici, ca fiecare participant să exerseze.',
            'situations' => [
                'Stabilirea următorului pas chiar în discuția în care prezinți oferta.',
                'Clientul care nu mai răspunde după ofertă.',
                'Obiecția „e prea scump” fără reducere automată.',
                'Discuția cu mai mulți decidenți ai aceluiași client.',
                'Închiderea politicoasă a unei oferte care nu mai are șanse.',
            ],
        ],
        'blocks' => [
            $S('Ce se schimbă după program', 'Fiecare ofertă are un pas următor', '<p>Participanții pleacă cu un mod comun de a nota și urmări ofertele, cu formulări testate pentru momentele dificile și cu o listă a ofertelor proprii pe care le reiau în săptămâna următoare.</p>'),
            ['type' => 'tool_sheet', 'heading' => 'Instrumentul folosit în program'],
        ],
    ],
    [
        'slug' => 'discutia-de-descoperire',
        'title' => 'Discuția de descoperire: întrebări înainte de ofertă',
        'excerpt' => 'Pentru echipele care trimit oferte prea repede și pierd timp cu clienți care nu erau pregătiți să cumpere.',
        'lead' => 'Exersăm prima discuție cu clientul: ce afli înainte să faci o ofertă și cum îți dai seama dacă merită să o faci.',
        'meta' => [
            'audience_short' => 'Echipe comerciale',
            'audience' => 'Agenți de vânzări, consultanți tehnico-comerciali și antreprenori care vând direct.',
            'format' => 'La sediul vostru, online sau mixt. Durata se stabilește după discuția inițială.',
            'group' => 'Grupuri mici, cu exerciții în perechi și pe scenarii.',
            'situations' => [
                'Clientul cere „doar o ofertă de preț”.',
                'Afli cine decide, cu ce buget și până când.',
                'Clientul descrie soluția, nu problema.',
                'Întrebările care arată că nu e momentul pentru ofertă.',
                'Rezumatul discuției, trimis clientului în aceeași zi.',
            ],
        ],
        'blocks' => [
            $S('Ce se schimbă după program', 'Mai puține oferte, mai bine pregătite', '<p>Echipa folosește un set comun de întrebări înainte de ofertă și un rezumat scris al discuției. Managerul de vânzări primește informațiile de care are nevoie ca să ajute la ofertele importante.</p>'),
        ],
    ],
    [
        'slug' => 'managerul-de-vanzari-in-sedinta-saptamanala',
        'title' => 'Managerul de vânzări în ședința săptămânală',
        'excerpt' => 'Pentru șefii de echipă care vor ca revizia ofertelor să producă decizii, nu doar rapoarte.',
        'lead' => 'Un program pentru managerii de vânzări: cum conduci revizia săptămânală a ofertelor și cum faci coaching pe cazuri reale.',
        'meta' => [
            'audience_short' => 'Manageri de vânzări',
            'audience' => 'Manageri și coordonatori de echipe de vânzări, directori comerciali.',
            'format' => 'La sediul vostru, online sau mixt, cu aplicare în ședințele reale ale echipei.',
            'group' => 'Grupuri mici sau lucru individual cu fiecare manager.',
            'situations' => [
                'Revizia ofertelor într-o oră, cu decizii pentru cele blocate.',
                'Agentul care raportează „merge bine” la fiecare ofertă.',
                'Coaching pe o ofertă pierdută, fără căutarea vinovaților.',
                'Stabilirea priorităților săptămânii pentru fiecare agent.',
                'Discuția despre reduceri și contrapartide.',
            ],
        ],
        'blocks' => [
            $S('Ce se schimbă după program', 'Ședința de vânzări are o structură', '<p>Managerii pleacă cu o agendă fixă pentru revizia săptămânală, cu întrebări de coaching pentru ofertele importante și cu un registru al deciziilor verificat săptămâna următoare.</p>'),
        ],
    ],
];

$articles = [
    [
        'slug' => 'cinci-intrebari-oferte-proprietar',
        'title' => 'Cinci întrebări care arată dacă ofertele tale au un proprietar',
        'excerpt' => 'Un test de zece minute pe care îl poți face mâine dimineață, cu lista ofertelor deschise.',
        'lead' => 'Multe firme nu pierd vânzări la prezentare sau la preț, ci în zilele de după trimiterea ofertei. Cele cinci întrebări de mai jos arată unde se întâmplă asta la voi.',
        'meta' => ['category' => 'Vânzări'],
        'blocks' => [
            $S('', '1. Cine răspunde de oferta aceasta?', '<p>Nu cine a trimis-o, ci cine răspunde de pasul următor. Dacă răspunsul este „echipa” sau „depinde”, oferta nu are proprietar. O ofertă are un singur responsabil, chiar dacă la ea lucrează mai mulți oameni.</p>'),
            $S('', '2. Care este următoarea acțiune și când are loc?', '<p>„Revenim” nu este o acțiune. „Sunăm joi la 10 să confirmăm bugetul” este. Verifică ofertele deschise și numără câte au o acțiune cu verb și o dată. De obicei, aici apare cea mai mare diferență între ce credem că se întâmplă și ce se întâmplă de fapt.</p>'),
            $S('', '3. Ce știm despre decizia clientului?', '<p>Cine decide, până când și după ce criterii. Dacă nu știi aceste trei lucruri, următoarea acțiune ar trebui să fie aflarea lor, nu un nou e-mail cu oferta atașată.</p>'),
            $S('', '4. De când nu s-a mișcat nimic?', '<p>Adaugă în listă data ultimului contact real cu clientul. Ofertele fără mișcare de peste două sau trei săptămâni merită o decizie: le reluăm cu un motiv clar sau le închidem. O listă plină de oferte moarte ascunde ofertele care încă pot fi câștigate.</p>'),
            $S('', '5. Unde vede managerul toate acestea?', '<p>Dacă situația ofertelor trebuie adunată din e-mailuri și telefoane, managerul nu poate ajuta la timp. Un singur loc, actualizat înainte de revizia săptămânală, este suficient pentru început. Poate fi CRM-ul existent sau o fișă comună.</p><p>Poți folosi ca punct de plecare <a href="/instrumente/fisa-urmarire-oferte">fișa de urmărire a ofertelor</a>.</p>'),
        ],
    ],
    [
        'slug' => 'delegarea-fara-limite-scrise',
        'title' => 'Delegarea fără limite scrise se întoarce la tine',
        'excerpt' => 'De ce „te las pe tine să decizi” nu funcționează și cum arată o limită de decizie care chiar descarcă proprietarul.',
        'lead' => 'Mulți antreprenori deleagă sarcini, dar păstrează deciziile. Rezultatul: oamenii fac munca, apoi vin să întrebe. Problema nu este, de obicei, lipsa de încredere, ci lipsa unor limite clare.',
        'meta' => ['category' => 'Organizare'],
        'blocks' => [
            $S('', 'Ce se întâmplă când limitele nu sunt scrise', '<p>Un agent primește o cerere de reducere de 7%. Nu știe dacă are voie să o acorde, așa că întreabă. Data viitoare întreabă din nou, chiar dacă răspunsul a fost „da”. Fără o regulă, fiecare excepție devine o decizie nouă, iar deciziile ajung la cel care le-a luat ultima dată.</p>'),
            $S('', 'Cum arată o limită utilă', '<p>O limită utilă are trei părți:</p><ul><li><strong>Ce</strong> se decide: reducere de preț, termen de plată, achiziție, angajament de livrare.</li><li><strong>Până unde</strong> decide persoana singură: o valoare, un procent, un număr de zile.</li><li><strong>Ce se întâmplă peste limită</strong>: cui se cere aprobarea și ce informații trebuie aduse.</li></ul><p>Exemplu: „Agentul acordă singur până la 5% reducere, dacă plata e în avans. Între 5% și 10%, decide directorul de vânzări. Peste 10%, decide proprietarul, pe baza marjei calculate.”</p>'),
            $S('', 'Cum începi', '<ol><li>Notează timp de o săptămână fiecare decizie care ajunge la tine.</li><li>Grupează-le pe tipuri: preț, plată, livrare, personal, achiziții.</li><li>Pentru fiecare tip, scrie limita pe care o aplici deja în minte.</li><li>Comunică limitele echipei și testează-le o lună.</li><li>La final, revizuiește excepțiile: limita era greșită sau nu a fost respectată?</li></ol><p>Scopul nu este să nu mai decizi nimic, ci să decizi doar acolo unde contribuția ta schimbă rezultatul.</p>'),
        ],
    ],
    [
        'slug' => 'trei-indicatori-saptamanali',
        'title' => 'Trei indicatori săptămânali pentru o firmă sub 50 de oameni',
        'excerpt' => 'Cum afli dacă luna merge bine înainte să se termine, fără un sistem complicat de raportare.',
        'lead' => 'Rapoartele contabile arată ce s-a întâmplat. Indicatorii săptămânali arată ce urmează să se întâmple, cât mai poți corecta. Pentru o firmă mică sau medie, trei sunt suficienți pentru început.',
        'meta' => ['category' => 'Măsurare'],
        'blocks' => [
            $S('', 'De ce săptămânal', '<p>Dacă afli rezultatul lunii la jumătatea lunii următoare, ai pierdut șase săptămâni în care puteai reacționa. Un indicator urmărit săptămânal îți dă patru ocazii pe lună să corectezi.</p>'),
            $S('', 'Trei indicatori de pornire', '<ul><li><strong>Ofertele noi trimise</strong> (număr și valoare). Arată ce vânzări vor veni peste câteva săptămâni.</li><li><strong>Vânzările încheiate</strong> (contracte sau comenzi confirmate). Arată ritmul real al vânzărilor.</li><li><strong>Încasările</strong> săptămânii. Arată dacă banii intră în ritmul în care se vinde.</li></ul><p>Pentru firmele de producție sau servicii cu livrări lungi, al patrulea indicator util este volumul de lucru întârziat.</p>'),
            $S('', 'Cum îi folosești', '<ol><li>Alege o zi fixă (de exemplu vinerea) și o persoană care îi completează.</li><li>Folosește un tabel simplu: o coloană pe săptămână, un rând pe indicator.</li><li>După patru săptămâni, vei vedea un ritm. Abia atunci stabilește praguri: sub ce valoare se discută în ședință.</li><li>Pentru fiecare prag, decide dinainte ce faci când este atins.</li></ol><p>Indicatorii nu sunt pentru raportare, ci pentru decizii. Dacă un indicator nu a schimbat nicio decizie în trei luni, înlocuiește-l.</p>'),
        ],
    ],
];

$how = [
    'title' => 'Cum lucrăm',
    'title_lines' => 'Cum lucrăm:|de la discuția inițială|la verificarea implementării',
    'lead' => 'Fiecare etapă se încheie cu ceva scris, pe care îl poți folosi chiar dacă decizi să nu continuăm. Duratele de mai jos sunt orientative și se stabilesc după prima discuție.',
    'blocks' => [
        ['type' => 'steps', 'heading' => 'Metoda propusă', 'items' => [
            ['title' => 'Discuția inițială', 'text' => 'O discuție de 30–45 de minute despre situația concretă: ce s-a blocat, ce ai încercat, ce ar trebui să fie diferit peste trei luni.', 'deliverable' => 'Primești un rezumat scris: ce am înțeles și ce propunem să verificăm.'],
            ['title' => 'Analiza pe documente și conversații', 'text' => 'Ne uităm la oferte, ședințe, rapoarte și instrumentele existente. Vorbim cu oamenii care fac munca, nu doar cu conducerea.', 'deliverable' => 'Harta blocajelor: unde se oprește munca și de ce.'],
            ['title' => 'Prioritizarea', 'text' => 'Alegem împreună una până la trei intervenții. Criteriul este impactul asupra firmei și capacitatea echipei de a le implementa acum.', 'deliverable' => 'Plan de implementare cu responsabili, termene și moduri de verificare.'],
            ['title' => 'Implementarea alături de echipă', 'text' => 'Construim instrumentele împreună cu oamenii care le vor folosi: fișe, reguli de decizie, ritmul ședințelor. Le testăm pe activitatea reală și le ajustăm.', 'deliverable' => 'Instrumente folosite efectiv, nu doar prezentate.'],
            ['title' => 'Verificarea implementării', 'text' => 'După câteva săptămâni verificăm ce se folosește, ce nu și de ce. Ajustăm sau renunțăm la ce nu aduce rezultate.', 'deliverable' => 'Raport de verificare: ce funcționează, ce ajustăm, ce urmează.'],
        ]],
        $S('Ce nu facem', 'Fără prezentări care rămân în sertar', '<ul><li>Nu livrăm manuale de proceduri pe care nu le citește nimeni.</li><li>Nu promitem creșteri procentuale ale vânzărilor sau profitului.</li><li>Nu lucrăm doar cu conducerea, fără oamenii care fac munca.</li></ul>'),
        $S('Cum colaborăm', 'Ritmul de lucru', '<p>Colaborarea poate fi o intervenție punctuală (de exemplu organizarea urmăririi ofertelor) sau un program pe mai multe luni. Ritmul întâlnirilor, durata și formatul (la sediul firmei, online sau mixt) se stabilesc în plan, după analiza inițială.</p>'),
        $CTA('Începe cu o discuție', 'Spune-ne ce s-a blocat ultima dată în firmă.', 'Discută cu Angelo', '/contact'),
    ],
];

$about = [
    'title' => 'Despre Radiant Advanced Consulting',
    'title_lines' => 'Despre Radiant|Advanced Consulting',
    'lead' => 'Radiant Advanced Consulting SRL este un cabinet de consultanță condus de Angelo Daniel Mitache. Lucrăm cu antreprenori și echipe de management din firme mici, medii și mari.',
    'blocks' => [
        $S('Ce facem', 'Intervenții concrete în felul în care lucrează firma', '<p>Oferta noastră reunește business coaching, organizarea activității, implementarea unor sisteme de lucru, dezvoltarea echipelor comerciale și cursuri de vânzări.</p><p>Nu pornim de la un pachet standard, ci de la o problemă pe care o aduci la masă: oferte care se pierd, decizii care ajung toate la proprietar, echipe care lucrează fiecare în alt fel.</p>'),
        $S('Cum lucrăm', 'În firmă, cu oamenii care fac munca', '<p>Fiecare intervenție se încheie cu instrumente pe care echipa le folosește efectiv: o fișă de urmărire, reguli de decizie scrise, un ritm de ședințe. Verificăm după câteva săptămâni dacă sunt folosite și le ajustăm.</p><p>Detalii despre etape găsești în pagina <a href="/cum-lucram">Cum lucrăm</a>.</p>'),
        $S('Cu cine lucrăm', 'Trei situații frecvente', '<ul><li>Antreprenorul implicat în fiecare decizie, care vrea să conducă firma, nu doar să o țină în funcțiune.</li><li>Firma în creștere care are nevoie de responsabilități clare.</li><li>Organizația cu mai multe echipe care vrea să standardizeze execuția.</li></ul>'),
        $CTA('Vrei să ne cunoaștem?', 'O discuție de 30–45 de minute este suficientă ca să vedem dacă putem ajuta.', 'Discută cu Angelo', '/contact'),
    ],
];

$legalNote = '<p><mark>[DE COMPLETAT ȘI VALIDAT JURIDIC ÎNAINTE DE LANSARE]</mark></p>';

$privacy = [
    'title' => 'Politica de confidențialitate',
    'lead' => 'Cum folosim datele pe care ni le transmiți prin acest site.',
    'blocks' => [
        $S('', 'Cine este operatorul datelor', $legalNote . '<p>Operatorul datelor este Radiant Advanced Consulting SRL. Datele de identificare (CUI, număr de înregistrare, sediu) și datele de contact sunt afișate în pagina <a href="/date-societate">Date societate</a>.</p>'),
        $S('', 'Ce date colectăm', '<ul><li><strong>Formularul de contact și cererea de ofertă:</strong> nume, e-mail, telefon (opțional), firmă, funcție, mesajul tău și detaliile despre cerere.</li><li><strong>Radarul Radiant:</strong> răspunsurile tale rămân în browser și se calculează fără a fi salvate. Le salvăm doar dacă alegi „Trimite-mi raportul pe e-mail” sau „Vreau să discut rezultatul”, împreună cu datele de contact pe care le completezi atunci. Cifrele financiare se salvează doar dacă lași bifată opțiunea corespunzătoare.</li><li><strong>Abonarea la materiale:</strong> adresa de e-mail, numele (opțional), interesele alese și dovada acordului (data, textul acceptat, adresa IP și browserul de la momentul confirmării).</li><li><strong>Statistici anonime:</strong> numărăm câte diagnostice au fost începute și finalizate, fără răspunsuri și fără date care să te identifice.</li></ul>'),
        $S('', 'De ce folosim datele și pe ce temei', '<ul><li>Pentru a-ți răspunde și a pregăti o ofertă la cererea ta (demersuri înainte de încheierea unui contract).</li><li>Pentru a-ți trimite raportul Radarului cerut de tine.</li><li>Pentru comunicări de marketing, doar pe baza acordului tău, confirmat prin e-mail. Îl poți retrage oricând din linkul din fiecare mesaj.</li><li>Pentru securitatea site-ului (jurnale de acces cu adresă IP parțial mascată), pe baza interesului legitim.</li></ul>'),
        $S('', 'Cât timp păstrăm datele', '<p>Rezultatele diagnosticului se păstrează implicit 24 de luni. Cererile de abonare neconfirmate se anulează după 30 de zile. Jurnalul mesajelor trimise se păstrează 12 luni. Datele legate de o colaborare se păstrează pe durata acesteia și cât impune legea. ' . '<mark>[Confirmă perioadele finale.]</mark></p>'),
        $S('', 'Cui transmitem datele', '<p>Nu vindem și nu închiriem datele. Ele sunt procesate de furnizorul de găzduire și de furnizorul serviciului de e-mail, în calitate de persoane împuternicite. <mark>[Completează denumirea furnizorilor.]</mark></p>'),
        $S('', 'Drepturile tale', '<p>Ai dreptul de acces, rectificare, ștergere, restricționare, portabilitate și opoziție, precum și dreptul de a retrage oricând consimțământul. Pentru exercitarea lor, scrie-ne la adresa din pagina <a href="/date-societate">Date societate</a>. Ai și dreptul de a depune o plângere la Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (ANSPDCP).</p>'),
    ],
];

$cookies = [
    'title' => 'Politica privind cookie-urile',
    'lead' => 'Site-ul public nu folosește cookie-uri de urmărire, de analiză sau de publicitate.',
    'blocks' => [
        $S('', 'Ce cookie-uri folosim', $legalNote . '<p>Paginile publice, formularele și Radarul Radiant nu setează cookie-uri. Protecția formularelor împotriva spamului folosește un cod temporar inclus în pagină, nu un cookie.</p><p>Radarul păstrează răspunsurile în memoria de sesiune a browserului tău (sessionStorage), ca să nu le pierzi dacă reîncarci pagina. Aceste date nu sunt trimise nicăieri până nu alegi o acțiune și dispar când închizi fila.</p>'),
        $S('', 'Zona de administrare', '<p>Zona de administrare, folosită doar de echipa Radiant, setează un cookie de sesiune strict necesar pentru autentificare. Acesta expiră la închiderea browserului sau după o perioadă de inactivitate.</p>'),
        $S('', 'Modificări', '<p>Dacă vom adăuga instrumente de analiză sau alte servicii care folosesc cookie-uri, vom actualiza această pagină și vom cere acordul acolo unde legea o impune.</p>'),
    ],
];

$company = [
    'title' => 'Date societate',
    'lead' => 'Informații de identificare a societății.',
    'blocks' => [
        $S('', 'Contact pentru protecția datelor', '<p>Pentru întrebări despre datele tale personale sau pentru exercitarea drepturilor, folosește adresa de e-mail de mai sus sau <a href="/contact">formularul de contact</a>.</p>'),
    ],
];

return [
    'settings' => [
        'company' => ['name' => 'Radiant Advanced Consulting SRL', 'representative' => 'Angelo Daniel Mitache', 'cta_name' => 'Angelo',
            'cui' => '', 'reg_com' => '', 'address' => '', 'capital' => ''],
        'contact' => ['email' => '', 'phone' => '', 'hours' => ''],
        'site' => ['brand_name' => 'Radiant Advanced Consulting', 'working_name' => 'radiant consulting.ro', 'logo_dark' => 0, 'logo_light' => 0, 'og_image' => 0],
        'seo' => [
            'title_suffix' => ' | Radiant Advanced Consulting',
            'home_title' => 'Business coaching, organizare și vânzări pentru firme',
            'home_description' => 'Radiant Advanced Consulting lucrează cu antreprenori și echipe de management: business coaching, sisteme de lucru, managementul echipei, organizarea vânzărilor și cursuri de vânzări.',
        ],
        'about' => ['bio_enabled' => false, 'bio_title' => 'Angelo Daniel Mitache', 'bio' => '', 'photo_enabled' => false, 'photo_media_id' => 0],
        'notify' => ['emails' => []],
        'mail' => ['from_email' => '', 'from_name' => 'Radiant Advanced Consulting', 'reply_to' => '', 'batch_limit' => 40, 'webhook_token' => ''],
        'smtp' => ['transport' => 'smtp', 'host' => '', 'port' => 587, 'encryption' => 'tls', 'user' => '', 'pass_enc' => '', 'verify_peer' => true],
        'security' => ['hsts' => false],
        'retention' => [],
        'menu_main' => [
            ['label' => 'Servicii', 'url' => '/servicii'],
            ['label' => 'Cum lucrăm', 'url' => '/cum-lucram'],
            ['label' => 'Programe', 'url' => '/programe'],
            ['label' => 'Radarul', 'url' => '/radar', 'note' => '2 min'],
            ['label' => 'Resurse', 'url' => '/resurse'],
            ['label' => 'Despre', 'url' => '/despre'],
            ['label' => 'Contact', 'url' => '/contact'],
        ],
        'menu_footer' => [
            ['label' => 'Solicită o ofertă', 'url' => '/solicita-oferta'],
            ['label' => 'Fișa de urmărire a ofertelor', 'url' => '/instrumente/fisa-urmarire-oferte'],
            ['label' => 'Confidențialitate', 'url' => '/confidentialitate'],
            ['label' => 'Cookie-uri', 'url' => '/cookie-uri'],
            ['label' => 'Date societate', 'url' => '/date-societate'],
        ],
        'home' => [
            'hero' => [
                'eyebrow' => 'Radiant Advanced Consulting',
                'title' => 'Dacă mâine ai lipsi o săptămână,|ce s-ar bloca prima dată|în firmă?',
                'text' => 'Alege zona care depinde cel mai mult de tine. Îți arătăm ce merită verificat prima dată.',
                'answer_label' => 'Ce merită verificat prima dată',
                'choices' => [
                    ['key' => 'vanzari', 'label' => 'Vânzările', 'answer' => 'Ia ultimele cinci oferte trimise. Pentru câte dintre ele există o persoană responsabilă și o dată stabilită pentru următoarea discuție?'],
                    ['key' => 'decizii', 'label' => 'Deciziile', 'answer' => 'Numără deciziile care au ajuns la tine săptămâna trecută. Câte dintre ele putea să le ia altcineva, dacă ar fi existat o limită scrisă până la care decide singur?'],
                    ['key' => 'livrare', 'label' => 'Livrarea', 'answer' => 'Gândește-te la ultima livrare întârziată. Cine a aflat primul: echipa sau clientul? Și unde era scris termenul pe care trebuia să-l respectați?'],
                    ['key' => 'nimic', 'label' => 'Nimic important', 'answer' => 'Ce indicator i-ar arăta echipei că lucrurile încep să deraieze înainte să se întoarcă problema la tine?'],
                ],
                'continue_label' => 'Continuă diagnosticul',
                'talk_label' => 'Discută cu Angelo',
                'note' => 'Fără cont și fără adresă de e-mail. Răspunsul apare imediat.',
                'visual_caption' => 'Fiecare rază este o zonă a firmei. Alege una și vezi ce merită verificat.',
            ],
            'situations' => ['enabled' => true, 'eyebrow' => 'Cu cine lucrăm', 'title' => 'Trei situații|în care ne cheamă firmele',
                'text' => 'Problemele seamănă de la o firmă la alta, dar intervenția diferă în funcție de mărimea firmei și de cine conduce.',
                'items' => [
                    ['title' => 'Antreprenorul implicat în fiecare decizie', 'question' => 'Telefonul sună și în concediu?', 'text' => 'Firma a crescut pe energia ta, iar acum fiecare ofertă, reducere sau problemă de livrare ajunge la tine. Lucrăm pe deciziile care pot fi delegate după reguli scrise și pe locurile în care se notează ce s-a promis.'],
                    ['title' => 'Firma în creștere care are nevoie de responsabilități clare', 'question' => 'Cine răspunde, de fapt, de rezultat?', 'text' => 'Ați angajat oameni buni, dar sarcinile se suprapun, iar unele rămân neacoperite. Clarificăm cine decide, cine execută și cine verifică, în vânzări, livrare și încasări.'],
                    ['title' => 'Organizația cu mai multe echipe', 'question' => 'De ce aceeași activitate arată diferit în fiecare echipă?', 'text' => 'Fiecare departament și-a construit propriul mod de lucru. Stabilim standarde minime comune pentru urmărirea ofertelor, predarea proiectelor și raportarea săptămânală, fără să sufocăm echipele.'],
                ]],
            'diagram' => ['enabled' => true, 'eyebrow' => 'Unde se blochează firma', 'title' => 'Când totul trece prin tine,|firma merge cât timp ești de față',
                'text' => 'Diagrama arată aceeași firmă în două feluri. Apasă pe „După” ca să vezi ce se schimbă când fiecare zonă are un responsabil, un loc unde se notează și un moment de verificare.',
                'hub_label' => 'Acum: totul trece prin tine', 'flow_label' => 'După: responsabilități clare',
                'hub_caption' => 'Fiecare ofertă, excepție și problemă de livrare ajunge la tine. Echipa așteaptă, iar tu devii punctul în care se adună întârzierile.',
                'flow_caption' => 'Zonele comunică direct, fiecare cu un responsabil. Tu rămâi la direcție și la excepțiile care depășesc limitele stabilite.'],
            'services' => ['enabled' => true, 'eyebrow' => 'Servicii', 'title' => 'Cinci tipuri de intervenție|în viața firmei',
                'text' => 'Nu vindem pachete standard. Pornim de la o problemă concretă pe care o aduci la masă și alegem intervenția potrivită.'],
            'method' => ['enabled' => true, 'eyebrow' => 'Cum lucrăm', 'title' => 'De la prima discuție|la verificarea implementării',
                'text' => 'Fiecare etapă se încheie cu ceva scris, pe care îl poți folosi chiar dacă decizi să nu continuăm.'],
            'tool' => ['enabled' => true, 'eyebrow' => 'Instrument de lucru', 'title' => 'Așa arată un sistem real:|o fișă folosită, nu o prezentare',
                'text' => 'Fișa de urmărire a ofertelor este unul dintre instrumentele pe care le implementăm. Fiecare ofertă are un responsabil, o acțiune următoare și un termen. Deschide exemplul completat ca să vezi cum arată după o săptămână de folosire.'],
            'radar' => ['enabled' => true, 'eyebrow' => 'Radarul Radiant', 'title' => 'Două minute,|o observație concretă',
                'text' => 'Opt întrebări despre ce se întâmplă efectiv în vânzări, livrare, decizii și măsurarea rezultatelor. Primești pe ecran o observație legată de răspunsurile tale și o acțiune pentru următoarele șapte zile, fără să lași adresa de e-mail.',
                'cta' => 'Pornește diagnosticul'],
            'courses' => ['enabled' => true, 'eyebrow' => 'Programe de vânzări', 'title' => 'Cursuri în care echipa|exersează situațiile ei reale',
                'text' => 'Lucrăm pe ofertele, obiecțiile și clienții echipei, nu pe exemple generice. Formatul și durata se stabilesc după o discuție cu managerul de vânzări.'],
            'proof' => ['enabled' => false, 'title' => 'Ce spun clienții', 'items' => []],
            'about' => ['enabled' => true, 'eyebrow' => 'Despre Radiant', 'title' => 'Consultanță care lucrează|în firmă, nu doar pe hârtie',
                'text' => 'Radiant Advanced Consulting SRL este condusă de Angelo Daniel Mitache. Lucrăm cu antreprenori și echipe de management din firme mici, medii și mari, pe vânzări, organizare și echipe.'],
            'resources' => ['enabled' => true, 'eyebrow' => 'Resurse', 'title' => 'Articole scurte,|de aplicat săptămâna aceasta'],
            'final' => ['eyebrow' => 'Următorul pas', 'title' => 'Spune-ne ce s-a blocat|ultima dată în firmă',
                'text' => 'O discuție de 30–45 de minute este suficientă ca să vedem dacă și cum putem ajuta. Dacă nu are sens să lucrăm împreună, îți spunem direct.',
                'primary_label' => 'Solicită o ofertă', 'secondary_label' => 'Discută cu Angelo'],
        ],
    ],
    'system_pages' => [
        'home' => ['slug' => 'acasa', 'type' => 'page', 'c' => ['title' => 'Acasă', 'lead' => '', 'blocks' => []]],
        'services' => ['slug' => 'servicii', 'type' => 'page', 'c' => ['title' => 'Servicii', 'title_lines' => 'Intervenții concrete|în felul în care lucrează firma',
            'lead' => 'Fiecare serviciu pornește de la o situație pe care o recunoști din ziua de lucru și se încheie cu instrumente pe care echipa le folosește.',
            'seo_description' => 'Business coaching, sisteme și procese, managementul echipei, organizarea vânzărilor și training comercial pentru firme mici, medii și mari.',
            'blocks' => [$CTA('Nu știi de unde să începi?', 'Radarul Radiant îți arată în două minute ce merită verificat prima dată.', 'Pornește Radarul', '/radar')]]],
        'courses' => ['slug' => 'programe', 'type' => 'page', 'c' => ['title' => 'Programe și cursuri de vânzări', 'title_lines' => 'Programe de vânzări|pe situațiile echipei tale',
            'lead' => 'Programe practice pentru agenți, echipe comerciale și manageri de vânzări. Fiecare se adaptează la produsul, clienții și nivelul echipei.',
            'seo_description' => 'Cursuri de vânzări pentru echipe: urmărirea ofertelor, discuția de descoperire, conducerea ședinței de vânzări. Format la sediu, online sau mixt.',
            'blocks' => [$CTA('Vrei un program adaptat?', 'Spune-ne câți oameni participă și ce situații vrei să exersați.', 'Cere o ofertă pentru echipă', '/solicita-oferta?serviciu=training-comercial')]]],
        'resources' => ['slug' => 'resurse', 'type' => 'page', 'c' => ['title' => 'Resurse și articole', 'title_lines' => 'Resurse și articole|de aplicat în firmă',
            'lead' => 'Texte scurte despre vânzări, organizare și echipe. Fiecare se termină cu un pas pe care îl poți face săptămâna aceasta.',
            'seo_description' => 'Articole practice despre urmărirea ofertelor, delegare, decizii și indicatori săptămânali pentru firme.', 'blocks' => []]],
        'how' => ['slug' => 'cum-lucram', 'type' => 'page', 'c' => $how + ['seo_description' => 'Metoda Radiant: discuția inițială, analiza, prioritizarea, implementarea alături de echipă și verificarea implementării.']],
        'about' => ['slug' => 'despre', 'type' => 'page', 'c' => $about + ['seo_description' => 'Radiant Advanced Consulting SRL, condusă de Angelo Daniel Mitache: business coaching, organizare, sisteme de lucru și vânzări pentru firme.']],
        'contact' => ['slug' => 'contact', 'type' => 'page', 'c' => ['title' => 'Discută cu Angelo', 'lead' => 'Spune-ne pe scurt ce se întâmplă în firmă. Îți răspundem în cel mult două zile lucrătoare.',
            'seo_description' => 'Scrie-ne despre situația din firma ta. Stabilim o discuție de 30–45 de minute cu Angelo Daniel Mitache.', 'blocks' => []]],
        'offer' => ['slug' => 'solicita-oferta', 'type' => 'page', 'c' => ['title' => 'Solicită o ofertă', 'lead' => 'Pentru un serviciu, un program pentru echipă sau o combinație. Cu cât descrii mai concret situația, cu atât propunerea va fi mai precisă.',
            'seo_description' => 'Cere o ofertă pentru business coaching, organizarea vânzărilor, sisteme de lucru, managementul echipei sau cursuri de vânzări.',
            'blocks' => [$S('Ce urmează', 'După ce trimiți cererea', '<ol><li>Îți răspundem în cel mult două zile lucrătoare, de obicei cu câteva întrebări.</li><li>Stabilim o discuție de 30–45 de minute.</li><li>Primești o propunere scrisă: ce facem, în ce etape, cu ce rezultat verificabil la final.</li></ol><p>Prețul depinde de durata și formatul colaborării și apare doar în propunerea scrisă.</p>')]]],
        'radar' => ['slug' => 'radar', 'type' => 'page', 'c' => ['title' => 'Radarul Radiant', 'lead' => 'Un diagnostic de aproximativ două minute despre vânzări, livrare, decizii și măsurarea rezultatelor. Rezultatul apare pe ecran, fără să lași adresa de e-mail.',
            'seo_description' => 'Radarul Radiant: opt întrebări despre cum funcționează firma ta și o acțiune concretă pentru următoarele 7 zile. Gratuit, fără cont.', 'blocks' => []]],
        'tool' => ['slug' => 'fisa-urmarire-oferte', 'type' => 'page', 'c' => ['title' => 'Fișa de urmărire a ofertelor', 'title_lines' => 'Fișa de urmărire|a ofertelor',
            'lead' => 'Un instrument simplu pe care îl implementăm des: fiecare ofertă are un responsabil, o acțiune următoare și un termen. Exemplul completat folosește date demonstrative.',
            'seo_description' => 'Exemplu de fișă de urmărire a ofertelor, cu responsabil, următoarea acțiune și termen. Date demonstrative, cu reguli de folosire.',
            'blocks' => [
                ['type' => 'tool_sheet', 'heading' => ''],
                $S('Reguli de folosire', 'Cum se folosește în fiecare săptămână', '<ol><li>Oferta intră în fișă în ziua în care este trimisă.</li><li>Fiecare rând are un singur responsabil, o acțiune scrisă cu verb și un termen cu dată.</li><li>Vineri, managerul de vânzări parcurge rândurile întârziate și cele fără responsabil.</li><li>Ofertele fără mișcare de trei săptămâni se reiau cu un motiv clar sau se închid.</li></ol>'),
                $S('Unde o ții', 'Într-un CRM sau într-un tabel comun', '<p>Fișa poate fi un tabel comun sau o vizualizare în CRM-ul pe care îl aveți. Contează mai puțin instrumentul și mai mult regula: nicio ofertă fără responsabil, acțiune și termen.</p>'),
                ['type' => 'radar_cta', 'heading' => 'Vrei să vezi unde se pierd ofertele la voi?'],
            ]]],
        'newsletter' => ['slug' => 'abonare', 'type' => 'page', 'c' => ['title' => 'Materiale prin e-mail', 'lead' => 'Articole, instrumente de lucru și invitații. Doar dacă vrei, cu dublă confirmare și dezabonare din fiecare mesaj.', 'blocks' => []]],
    ],
    'services' => $services,
    'courses' => $courses,
    'articles' => $articles,
    'legal' => [
        ['slug' => 'confidentialitate', 'c' => $privacy],
        ['slug' => 'cookie-uri', 'c' => $cookies],
        ['slug' => 'date-societate', 'c' => $company],
    ],
    'stages' => [
        ['Nou', 'open'], ['Contactat', 'open'], ['Discuție programată', 'open'], ['Ofertă trimisă', 'open'], ['Câștigat', 'won'], ['Închis', 'closed'],
    ],
];
