<?php
/**
 * Conținutul de lansare (română). Folosit doar la instalare; după aceea totul se editează din administrare.
 * Nu conține experiență, certificări, rezultate, prețuri, testimoniale sau date de contact inventate.
 */
defined('RADIANT') || exit;

$S = static fn(string $kicker, string $heading, string $html): array => ['type' => 'section', 'kicker' => $kicker, 'heading' => $heading, 'html' => $html];
$CTA = static fn(string $heading, string $text, string $label, string $url): array => ['type' => 'cta', 'heading' => $heading, 'text' => $text, 'label' => $label, 'url' => $url];

// Textele detaliate ale serviciilor din prima versiune. Sunt reluate mai jos, fiecare sub domeniul de consultanță potrivit.
$legacy = [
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

// Cele 8 domenii de consultanță (conceptul Homepage V2 al clientului). Prima frază din „lead” este textul clientului.
// Domeniile marcate cu meta.todo au doar descrierea scurtă: textul detaliat se completează din administrare.
$L = array_column($legacy, null, 'slug');
$keep = static fn(string $slug): array => array_values(array_filter($L[$slug]['blocks'], static fn(array $b): bool => $b['type'] !== 'cta'));
$method = $S('Cum lucrăm', 'De la diagnostic la transformare', '<p>Fiecare intervenție urmează metodologia Radiant: înțelegem contextul, diagnosticăm, proiectăm, implementăm, măsurăm și consolidăm schimbarea. Lucrăm în firmă, cu oamenii care vor folosi sistemele.</p><p><a href="/metodologie">Vezi metodologia Radiant</a></p>');
$todo = 'Domeniul are doar descrierea scurtă din conceptul primei pagini. De completat: situațiile în care ajută, ce analizăm, ce se implementează. Ștergeți nota după completare.';
$offer = static fn(string $slug, string $heading, string $text): array => $CTA($heading, $text, 'Solicită o ofertă', '/solicita-oferta?serviciu=' . $slug);

$services = [
    [
        'slug' => 'management-strategic',
        'title' => 'Management strategic',
        'title_lines' => 'Management strategic:|direcția firmei,|decisă la timp',
        'excerpt' => 'Strategie, obiective, modele de business și planuri de dezvoltare.',
        'lead' => 'Strategie, obiective, modele de business și planuri de dezvoltare. Lucrul începe cu proprietarul sau directorul general: deciziile pe care le amână, ce poate delega și felul în care își împarte săptămâna între urgențe și direcție.',
        'meta' => ['en' => 'Strategic Management'],
        'blocks' => array_merge($keep('business-coaching'), [$offer('management-strategic', 'Vrei să discutăm despre direcția firmei?', 'Îți răspundem în cel mult două zile lucrătoare și stabilim o discuție.')]),
    ],
    [
        'slug' => 'design-organizational',
        'title' => 'Design organizațional',
        'title_lines' => 'Design organizațional:|cine răspunde de ce',
        'excerpt' => 'Sistematizare, reorganizare, structuri, responsabilități și mecanisme de coordonare.',
        'lead' => 'Sistematizare, reorganizare, structuri, responsabilități și mecanisme de coordonare. Clarificăm rolurile și felul în care se urmăresc rezultatele, astfel încât managerii să conducă echipe, nu doar să rezolve probleme în locul lor.',
        'meta' => ['en' => 'Organizational Design'],
        'blocks' => array_merge($keep('managementul-echipei'), [$offer('design-organizational', 'Spune-ne unde se suprapun responsabilitățile', 'Revenim cu întrebări și cu o propunere de intervenție.')]),
    ],
    [
        'slug' => 'managementul-proceselor',
        'title' => 'Managementul proceselor',
        'title_lines' => 'Managementul proceselor:|procese pe care echipa|chiar le folosește',
        'excerpt' => 'Proiectarea, standardizarea și optimizarea proceselor operaționale.',
        'lead' => 'Proiectarea, standardizarea și optimizarea proceselor operaționale. Construim împreună cu echipa instrumentele de lucru de zi cu zi: fișe, registre, liste de verificare și momente de control, testate pe activitatea reală.',
        'meta' => ['en' => 'Process Management'],
        'blocks' => array_merge($keep('sisteme-si-procese'), [$offer('managementul-proceselor', 'Vrei să vedem un proces din firma ta?', 'Descrie pe scurt unde se pierd lucrurile și revenim cu întrebări.')]),
    ],
    [
        'slug' => 'managementul-performantei',
        'title' => 'Managementul performanței',
        'title_lines' => 'Managementul|performanței',
        'excerpt' => 'KPI, obiective, evaluare, raportare și sisteme de remunerare variabilă.',
        'lead' => 'KPI, obiective, evaluare, raportare și sisteme de remunerare variabilă.',
        'meta' => ['en' => 'Performance Management', 'todo' => $todo],
        'blocks' => [
            $S('Ce acoperă', 'Domeniul pe scurt', '<ul><li>indicatori de performanță (KPI) și obiective;</li><li>evaluarea rezultatelor;</li><li>raportarea;</li><li>sisteme de remunerare variabilă.</li></ul><p>Un punct de pornire pentru firmele mici și mijlocii: <a href="/perspective/trei-indicatori-saptamanali">trei indicatori săptămânali</a>.</p>'),
            $method,
            $offer('managementul-performantei', 'Vrei să discutăm despre indicatorii firmei?', 'Spune-ne ce urmăriți acum și ce decizii ar trebui să susțină.'),
        ],
    ],
    [
        'slug' => 'managementul-calitatii',
        'title' => 'Sisteme de management al calității',
        'title_lines' => 'Sisteme de management|al calității',
        'excerpt' => 'Sisteme integrate de management al calității, standardizare și conformitate.',
        'lead' => 'Sisteme integrate de management al calității, standardizare și conformitate.',
        'meta' => ['en' => 'Quality Management Systems', 'todo' => $todo],
        'blocks' => [
            $S('Ce acoperă', 'Domeniul pe scurt', '<ul><li>sisteme integrate de management al calității;</li><li>standardizare;</li><li>conformitate.</li></ul>'),
            $method,
            $offer('managementul-calitatii', 'Vrei să discutăm despre calitate și standardizare?', 'Spune-ne ce sistem aveți acum și ce vreți să obțineți.'),
        ],
    ],
    [
        'slug' => 'vanzari-si-marketing',
        'title' => 'Vânzări și marketing',
        'title_lines' => 'Vânzări și marketing:|de la ofertă la decizie',
        'excerpt' => 'Strategie comercială, sisteme de vânzări, poziționare și dezvoltare de brand.',
        'lead' => 'Strategie comercială, sisteme de vânzări, poziționare și dezvoltare de brand. Punem ordine în felul în care se generează, se urmăresc și se închid ofertele, iar echipa exersează discuțiile reale cu clienții.',
        'meta' => ['en' => 'Sales & Marketing', 'todo' => 'Partea de marketing (poziționare, dezvoltare de brand) nu are încă text detaliat. Organizarea vânzărilor și trainingul comercial sunt descrise complet.'],
        'blocks' => array_merge($keep('organizarea-vanzarilor'), [
            $S('Training comercial', 'Echipa exersează situațiile ei reale', '<p>' . $L['training-comercial']['lead'] . '</p>'),
        ], array_slice($keep('training-comercial'), 0, 3), [
            $CTA('Programe de vânzări pentru echipe', 'Urmărirea ofertelor, discuția de descoperire, ședința săptămânală a managerului de vânzări.', 'Vezi programele', '/programe'),
            $offer('vanzari-si-marketing', 'Vrei să vedem unde se pierd ofertele?', 'Spune-ne câte oferte trimiteți lunar și cum le urmăriți acum.'),
        ]),
    ],
    [
        'slug' => 'transformare-digitala',
        'title' => 'Transformare digitală și IT',
        'title_lines' => 'Transformare digitală|și IT',
        'excerpt' => 'Digitalizarea proceselor, automatizare și integrarea soluțiilor informatice.',
        'lead' => 'Digitalizarea proceselor, automatizare și integrarea soluțiilor informatice.',
        'meta' => ['en' => 'Digital Transformation & IT', 'todo' => $todo],
        'blocks' => [
            $S('Ce acoperă', 'Domeniul pe scurt', '<ul><li>digitalizarea proceselor;</li><li>automatizare;</li><li>integrarea soluțiilor informatice.</li></ul>'),
            $method,
            $offer('transformare-digitala', 'Vrei să discutăm despre digitalizare?', 'Spune-ne ce procese vreți să digitalizați și ce programe folosiți acum.'),
        ],
    ],
    [
        'slug' => 'resurse-umane',
        'title' => 'Managementul resurselor umane',
        'title_lines' => 'Managementul|resurselor umane',
        'excerpt' => 'Sisteme de management al resurselor umane, roluri, competențe și responsabilități.',
        'lead' => 'Sisteme de management al resurselor umane, roluri, competențe și responsabilități.',
        'meta' => ['en' => 'Human Resources Management', 'todo' => $todo],
        'blocks' => [
            $S('Ce acoperă', 'Domeniul pe scurt', '<ul><li>sisteme de management al resurselor umane;</li><li>roluri și responsabilități;</li><li>competențe.</li></ul><p>Rolurile și responsabilitățile sunt lucrate în detaliu în <a href="/consultanta/design-organizational">Design organizațional</a>.</p>'),
            $method,
            $offer('resurse-umane', 'Vrei să discutăm despre echipă?', 'Spune-ne câți oameni aveți și ce vreți să clarificați.'),
        ],
    ],
];

// Adresele din prima versiune trimit permanent (301) spre domeniul în care a fost mutat conținutul.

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

// Titlurile propuse de client pentru „Perspective”. Se instalează ca ciorne (nepublicate): textul lor urmează să fie scris.
$insightDrafts = array_map(static fn(array $d): array => $d + [
    'excerpt' => 'Ciornă: titlu propus în conceptul primei pagini. De scris înainte de publicare.',
    'meta' => ['todo' => 'Articol nescris: titlul vine din conceptul primei pagini. Scrieți textul, apoi publicați.'],
    'blocks' => [],
], [
    ['slug' => 'crestere-economica-sau-dezvoltare-organizationala', 'title' => 'Creștere economică sau dezvoltare organizațională?'],
    ['slug' => 'costul-invizibil-al-lipsei-de-sistematizare', 'title' => 'Costul invizibil al lipsei de sistematizare'],
    ['slug' => 'de-la-compania-dependenta-de-antreprenor-la-organizatia-autonoma', 'title' => 'De la compania dependentă de antreprenor la organizația autonomă'],
]);

$how = [
    'title' => 'Metodologia Radiant',
    'title_lines' => 'De la diagnostic|la transformare',
    'lead' => 'O abordare structurată, integrată și orientată către rezultate măsurabile. Fiecare etapă se încheie cu ceva scris, pe care îl poți folosi chiar dacă decizi să nu continuăm.',
    'blocks' => [
        ['type' => 'steps', 'heading' => 'Șase etape', 'items' => [
            ['en' => 'Understand', 'title' => 'Înțelegem', 'text' => 'Analizăm contextul, oamenii, principiile și realitatea companiei. Începem cu o discuție de 30–45 de minute despre situația concretă: ce s-a blocat, ce ai încercat, ce ar trebui să fie diferit peste trei luni.', 'deliverable' => 'Un rezumat scris: ce am înțeles și ce propunem să verificăm.'],
            ['en' => 'Diagnose', 'title' => 'Diagnosticăm', 'text' => 'Identificăm cauzele structurale ale disfuncționalităților și oportunitățile de dezvoltare. Ne uităm la oferte, ședințe, rapoarte și instrumentele existente și vorbim cu oamenii care fac munca, nu doar cu conducerea.', 'deliverable' => 'Harta blocajelor: unde se oprește munca și de ce.'],
            ['en' => 'Design', 'title' => 'Proiectăm', 'text' => 'Construim arhitectura sistemelor și proceselor necesare. Alegem împreună intervențiile cu cel mai mare impact, pe care echipa le poate implementa acum.', 'deliverable' => 'Plan de implementare cu responsabili, termene și moduri de verificare.'],
            ['en' => 'Implement', 'title' => 'Implementăm', 'text' => 'Transpunem soluțiile în mecanisme funcționale de management. Construim instrumentele împreună cu oamenii care le vor folosi și le testăm pe activitatea reală.', 'deliverable' => 'Instrumente folosite efectiv, nu doar prezentate.'],
            ['en' => 'Measure', 'title' => 'Măsurăm', 'text' => 'Evaluăm rezultatele, monitorizăm performanța și ajustăm sistemele. Verificăm ce se folosește, ce nu și de ce.', 'deliverable' => 'Raport de verificare: ce funcționează, ce ajustăm, ce urmează.'],
            ['en' => 'Transform', 'title' => 'Transformăm', 'text' => 'Consolidăm schimbarea și capacitatea organizației de a evolua autonom.', 'deliverable' => ''],
        ]],
        $S('Beyond Recommendations. Into Implementation.', 'Dincolo de recomandări. În realitatea implementării.', '<ul><li>Nu livrăm manuale de proceduri pe care nu le citește nimeni.</li><li>Nu promitem creșteri procentuale ale vânzărilor sau profitului.</li><li>Nu lucrăm doar cu conducerea, fără oamenii care fac munca.</li></ul>'),
        $S('Cum colaborăm', 'Ritmul de lucru', '<p>Colaborarea poate fi o intervenție punctuală (de exemplu organizarea urmăririi ofertelor) sau un program pe mai multe luni. Ritmul întâlnirilor, durata și formatul (la sediul firmei, online sau mixt) se stabilesc în plan, după diagnostic.</p>'),
        $CTA('Începe cu o discuție strategică', 'Spune-ne ce s-a blocat ultima dată în firmă.', 'Programează o discuție', '/contact'),
    ],
];

$about = [
    'title' => 'Despre noi',
    'title_lines' => 'Despre Radiant|Advanced Consulting',
    'lead' => 'Radiant Advanced Consulting SRL este un cabinet de consultanță. Lucrăm cu antreprenori și echipe de management din firme mici, medii și mari.',
    'blocks' => [
        $S('Ce facem', 'Consultanță strategică, sistematizare și transformare organizațională', '<p>Proiectăm și implementăm soluții integrate de management, adaptate realității și obiectivelor fiecărei organizații: strategie, organizare, procese, performanță, calitate, vânzări, digitalizare și resurse umane. Domeniile sunt descrise în pagina <a href="/consultanta">Consultanță</a>.</p><p>Nu pornim de la un pachet standard, ci de la o problemă pe care o aduci la masă: oferte care se pierd, decizii care ajung toate la proprietar, echipe care lucrează fiecare în alt fel.</p>'),
        $S('Cum lucrăm', 'În firmă, cu oamenii care fac munca', '<p>Fiecare intervenție se încheie cu instrumente pe care echipa le folosește efectiv: o fișă de urmărire, reguli de decizie scrise, un ritm de ședințe. Verificăm după câteva săptămâni dacă sunt folosite și le ajustăm.</p><p>Etapele sunt descrise în pagina <a href="/metodologie">Metodologia Radiant</a>.</p>'),
        $S('Cu cine lucrăm', 'Trei situații frecvente', '<ul><li>Antreprenorul implicat în fiecare decizie, care vrea să conducă firma, nu doar să o țină în funcțiune.</li><li>Firma în creștere care are nevoie de responsabilități clare.</li><li>Organizația cu mai multe echipe care vrea să standardizeze execuția.</li></ul>'),
        $CTA('Vrei să ne cunoaștem?', 'O discuție de 30–45 de minute este suficientă ca să vedem dacă putem ajuta.', 'Discută cu un reprezentant Radiant Consulting', '/contact'),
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

$seed = [
    'settings' => [
        'company' => ['name' => 'Radiant Advanced Consulting SRL', 'representative' => '',
            'cui' => '', 'reg_com' => '', 'address' => '', 'capital' => ''],
        'contact' => ['email' => '', 'phone' => '', 'hours' => '', 'linkedin' => ''],
        'site' => ['brand_name' => 'Radiant Advanced Consulting', 'working_name' => 'radiant consulting.ro', 'logo_dark' => 0, 'logo_light' => 0, 'og_image' => 0],
        'seo' => [
            'title_suffix' => ' | Radiant Advanced Consulting',
            'home_title' => 'Consultanță strategică și transformare organizațională',
            'home_description' => 'Consultanță strategică, sistematizare și transformare organizațională pentru companiile care își propun să evolueze: strategie, organizare, procese, performanță, calitate, vânzări, digitalizare și resurse umane.',
        ],
        'about' => ['bio_enabled' => false, 'bio_title' => '', 'bio' => '', 'bio_en' => '', 'photo_enabled' => false, 'photo_media_id' => 0],
        'notify' => ['emails' => []],
        'mail' => ['from_email' => '', 'from_name' => 'Radiant Advanced Consulting', 'reply_to' => '', 'batch_limit' => 40, 'webhook_token' => ''],
        'smtp' => ['transport' => 'smtp', 'host' => '', 'port' => 587, 'encryption' => 'tls', 'user' => '', 'pass_enc' => '', 'verify_peer' => true],
        'security' => ['hsts' => false],
        'retention' => [],
        'menu_main' => [
            ['label' => 'Filosofie', 'url' => '/filosofie'],
            ['label' => 'Consultanță', 'url' => '/consultanta'],
            ['label' => 'Metodologie', 'url' => '/metodologie'],
            ['label' => 'Business Lab', 'url' => '/business-lab'],
            ['label' => 'Perspective', 'url' => '/perspective'],
            ['label' => 'Despre noi', 'url' => '/despre'],
            ['label' => 'Contact', 'url' => '/contact'],
        ],
        'menu_footer' => [
            ['label' => 'Solicită o ofertă', 'url' => '/solicita-oferta'],
            ['label' => 'Radarul Radiant', 'url' => '/radar'],
            ['label' => 'Programe de vânzări', 'url' => '/programe'],
            ['label' => 'Fișa de urmărire a ofertelor', 'url' => '/instrumente/fisa-urmarire-oferte'],
            ['label' => 'Confidențialitate', 'url' => '/confidentialitate'],
            ['label' => 'Cookie-uri', 'url' => '/cookie-uri'],
            ['label' => 'Date societate', 'url' => '/date-societate'],
        ],
        // Prima pagină: structura din conceptul Homepage V2 al clientului (secțiunile 01–09), cu instrumentele site-ului.
        // Textele în engleză (manifestul, motto-ul metodologiei, numele secțiunilor) sunt sloganuri ale mărcii.
        'home' => [
            'hero' => [
                'eyebrow' => 'Strategy. Systems. Transformation.',
                'manifesto' => 'We Shape Systems.|Systems Shape Organizations.|Organizations Shape People.',
                'vision' => 'People Shape the Future.',
                'text' => 'Consultanță strategică, sistematizare și transformare organizațională pentru companiile care își propun să evolueze.',
                'primary_label' => 'Descoperă potențialul companiei tale',
                'secondary_label' => 'Descoperă abordarea Radiant',
                'visual_caption' => 'Două forțe radiază în întreaga companie: oamenii și principiile.',
            ],
            'philosophy' => ['enabled' => true, 'eyebrow' => 'Radiant Philosophy',
                'title' => 'La originea oricărei organizații|se află două forțe radiante.',
                'people_title' => 'People.', 'people_text' => 'Personalitate, mindset, competențe, cunoștințe, experiență și viziune.',
                'principles_title' => 'Principles.', 'principles_text' => 'Reperele fundamentale care guvernează deciziile, acțiunile și comportamentele.',
                'text' => 'Orice organizație este expresia oamenilor care o construiesc și a principiilor după care aceștia acționează. Aceste două forțe radiază în întreaga companie, influențând cultura, structura, procesele, sistemele și, în final, performanța acesteia.',
                'rings' => 'Cultură|Structură|Procese|Sisteme|Performanță',
                'closing' => 'Aceasta este esența Radiant.',
                'pillars' => [
                    ['label' => 'Our Philosophy', 'text' => 'People & Principles.'],
                    ['label' => 'Our Intervention', 'text' => 'Strategy & Systems.'],
                    ['label' => 'Our Effect', 'text' => 'Organizational Transformation.'],
                    ['label' => 'Our Objective', 'text' => 'Sustainable Performance.'],
                    ['label' => 'Our Vision', 'text' => 'People Shape the Future.'],
                ]],
            'effect' => ['enabled' => true, 'eyebrow' => 'The Radiant Effect',
                'title' => 'Sistemele nu doar organizează.|Sistemele transformă.',
                'text' => 'Prin proiectarea și implementarea unor sisteme performante de management, intervenim asupra mecanismelor care definesc funcționarea organizației.',
                'cycle' => 'Oameni și principii|Sisteme și procese|Organizație și cultură|Oameni transformați',
                'after' => 'Instrumentele implementate generează noi comportamente, noi responsabilități și noi mecanisme decizionale. Oamenii interiorizează aceste principii și le transmit mai departe.',
                'closing' => 'Sistemele radiază. Oamenii radiază. Organizațiile evoluează.'],
            'reflection' => ['enabled' => true, 'eyebrow' => 'Business Reflection',
                'title' => 'Privește-ți compania|dintr-o altă perspectivă.',
                'questions' => [
                    ['text' => 'Ai construit o companie sau propriul tău loc de muncă?'],
                    ['text' => 'Compania ta se dezvoltă sau doar devine mai mare?'],
                    ['text' => 'Organizația ta funcționează prin sisteme sau prin eforturi individuale?'],
                    ['text' => 'Poate compania ta susține o dublare a cifrei de afaceri?'],
                    ['text' => 'Principiile tale se regăsesc în modul de funcționare al organizației?'],
                    ['text' => 'Performanța companiei este predictibilă sau conjuncturală?'],
                ],
                'closing' => 'Întrebările potrivite reprezintă începutul oricărei transformări.',
                'ask_title' => 'Dacă mâine ai lipsi o săptămână, ce s-ar bloca prima dată în firmă?',
                'ask_text' => 'Alege zona care depinde cel mai mult de tine. Îți arătăm ce merită verificat prima dată.',
                'answer_label' => 'Ce merită verificat prima dată',
                'choices' => [
                    ['key' => 'vanzari', 'label' => 'Vânzările', 'answer' => 'Ia ultimele cinci oferte trimise. Pentru câte dintre ele există o persoană responsabilă și o dată stabilită pentru următoarea discuție?'],
                    ['key' => 'decizii', 'label' => 'Deciziile', 'answer' => 'Numără deciziile care au ajuns la tine săptămâna trecută. Câte dintre ele putea să le ia altcineva, dacă ar fi existat o limită scrisă până la care decide singur?'],
                    ['key' => 'livrare', 'label' => 'Livrarea', 'answer' => 'Gândește-te la ultima livrare întârziată. Cine a aflat primul: echipa sau clientul? Și unde era scris termenul pe care trebuia să-l respectați?'],
                    ['key' => 'nimic', 'label' => 'Nimic important', 'answer' => 'Ce indicator i-ar arăta echipei că lucrurile încep să deraieze înainte să se întoarcă problema la tine?'],
                ],
                'continue_label' => 'Continuă diagnosticul',
                'note' => 'Fără cont și fără adresă de e-mail. Răspunsul apare imediat.'],
            'lab' => ['enabled' => true, 'eyebrow' => 'Radiant Business Lab',
                'title' => 'Descoperă ce fel|de companie ai.',
                'text' => 'Explorează performanța, maturitatea organizațională și potențialul de dezvoltare al companiei tale prin instrumentele interactive Radiant.',
                'tools' => [
                    ['name' => 'Business Diagnostic', 'text' => 'Analizează profilul companiei tale: vânzări, livrare, decizii și măsurarea rezultatelor. Opt întrebări, aproximativ două minute.', 'url' => '/radar'],
                    ['name' => 'Maturity Assessment', 'text' => 'Evaluează maturitatea sistemelor de management.', 'url' => '/business-lab/maturitate'],
                    ['name' => 'Business Simulators', 'text' => 'Simulează impactul deciziilor de business.', 'url' => '/business-lab/simulatoare'],
                    ['name' => 'Business Benchmark', 'text' => 'Compară performanța cu sectorul de activitate.', 'url' => '/business-lab/benchmark'],
                ],
                'cta' => 'Explorează Radiant Business Lab',
                'note' => 'Toate cele patru instrumente sunt disponibile. Rezultatul apare pe ecran, fără cont și fără adresă de e-mail.'],
            'consulting' => ['enabled' => true, 'eyebrow' => 'Radiant Consulting',
                'title' => 'Instrumentele transformării.',
                'text' => 'Proiectăm și implementăm soluții integrate de management, adaptate realității și obiectivelor fiecărei organizații.',
                'cta' => 'Descoperă serviciile noastre'],
            'method' => ['enabled' => true, 'eyebrow' => 'Radiant Methodology',
                'title' => 'De la diagnostic|la transformare.',
                'text' => 'O abordare structurată, integrată și orientată către rezultate măsurabile.',
                'motto' => 'Beyond Recommendations. Into Implementation.',
                'motto_ro' => 'Dincolo de recomandări. În realitatea implementării.'],
            'difference' => ['enabled' => true, 'eyebrow' => 'The Radiant Difference',
                'title' => 'Nu intervenim doar asupra simptomelor.|Intervenim asupra mecanismelor|care le generează.',
                'items' => [
                    ['label' => 'Holistic Approach', 'text' => 'Privim compania ca pe un sistem integrat, nu ca pe o sumă de departamente.'],
                    ['label' => 'Integrated Expertise', 'text' => 'Corelăm strategia, managementul, procesele, calitatea, vânzările și tehnologia.'],
                    ['label' => 'Implementation Driven', 'text' => 'Ne orientăm către implementarea efectivă a soluțiilor, nu doar către elaborarea lor.'],
                    ['label' => 'Measurable Performance', 'text' => 'Urmărim rezultate concrete, cuantificabile și sustenabile.'],
                    ['label' => 'Organizational Autonomy', 'text' => 'Construim sisteme care susțin funcționarea autonomă a organizației.'],
                ],
                'diagram_title' => 'Simptomul și mecanismul',
                'diagram_text' => 'Aceeași firmă, în două feluri. Apasă pe „După” ca să vezi ce se schimbă când fiecare zonă are un responsabil, un loc unde se notează și un moment de verificare.',
                'hub_label' => 'Acum: totul trece prin tine', 'flow_label' => 'După: responsabilități clare',
                'hub_caption' => 'Fiecare ofertă, excepție și problemă de livrare ajunge la tine. Echipa așteaptă, iar tu devii punctul în care se adună întârzierile.',
                'flow_caption' => 'Zonele comunică direct, fiecare cu un responsabil. Tu rămâi la direcție și la excepțiile care depășesc limitele stabilite.'],
            'proof' => ['enabled' => false, 'title' => 'Ce spun clienții', 'items' => []],
            'insights' => ['enabled' => true, 'eyebrow' => 'Radiant Insights',
                'title' => 'Perspective asupra businessului.',
                'text' => 'Analize și perspective manageriale asupra provocărilor reale ale organizațiilor.',
                'cta' => 'Descoperă perspectiva Radiant'],
            'final' => ['eyebrow' => 'Let’s Talk Business',
                'title' => 'Este organizația ta pregătită|pentru următorul nivel?',
                'text' => 'Fiecare companie are o realitate proprie, provocări specifice și un potențial distinct de dezvoltare. Primul pas este să le înțelegem împreună.',
                'primary_label' => 'Programează o discuție strategică', 'secondary_label' => 'Începe diagnoza companiei tale'],
        ],
    ],
    'system_pages' => [
        'home' => ['slug' => 'acasa', 'type' => 'page', 'c' => ['title' => 'Acasă', 'lead' => '', 'blocks' => []]],
        'services' => ['slug' => 'consultanta', 'type' => 'page', 'c' => ['title' => 'Consultanță', 'title_lines' => 'Instrumentele|transformării',
            'lead' => 'Proiectăm și implementăm soluții integrate de management, adaptate realității și obiectivelor fiecărei organizații.',
            'seo_description' => 'Opt domenii de consultanță: management strategic, design organizațional, procese, performanță, calitate, vânzări și marketing, transformare digitală, resurse umane.',
            'blocks' => [
                $S('Când ne cheamă firmele', 'Trei situații frecvente', '<h3>Antreprenorul implicat în fiecare decizie</h3><p><em>Telefonul sună și în concediu?</em> Firma a crescut pe energia ta, iar acum fiecare ofertă, reducere sau problemă de livrare ajunge la tine. Lucrăm pe deciziile care pot fi delegate după reguli scrise și pe locurile în care se notează ce s-a promis.</p><h3>Firma în creștere care are nevoie de responsabilități clare</h3><p><em>Cine răspunde, de fapt, de rezultat?</em> Ați angajat oameni buni, dar sarcinile se suprapun, iar unele rămân neacoperite. Clarificăm cine decide, cine execută și cine verifică, în vânzări, livrare și încasări.</p><h3>Organizația cu mai multe echipe</h3><p><em>De ce aceeași activitate arată diferit în fiecare echipă?</em> Fiecare departament și-a construit propriul mod de lucru. Stabilim standarde minime comune pentru urmărirea ofertelor, predarea proiectelor și raportarea săptămânală, fără să sufocăm echipele.</p>'),
                $CTA('Nu știi de unde să începi?', 'Business Diagnostic (Radarul Radiant) îți arată în două minute ce merită verificat prima dată.', 'Începe diagnoza companiei', '/radar'),
            ]]],
        'courses' => ['slug' => 'programe', 'type' => 'page', 'c' => ['title' => 'Programe și cursuri de vânzări', 'title_lines' => 'Programe de vânzări|pe situațiile echipei tale',
            'lead' => 'Programe practice pentru agenți, echipe comerciale și manageri de vânzări. Fiecare se adaptează la produsul, clienții și nivelul echipei.',
            'seo_description' => 'Cursuri de vânzări pentru echipe: urmărirea ofertelor, discuția de descoperire, conducerea ședinței de vânzări. Format la sediu, online sau mixt.',
            'blocks' => [$CTA('Vrei un program adaptat?', 'Spune-ne câți oameni participă și ce situații vrei să exersați.', 'Cere o ofertă pentru echipă', '/solicita-oferta?serviciu=vanzari-si-marketing')]]],
        'resources' => ['slug' => 'perspective', 'type' => 'page', 'c' => ['title' => 'Perspective', 'title_lines' => 'Perspective|asupra businessului',
            'lead' => 'Analize și perspective manageriale asupra provocărilor reale ale organizațiilor. Fiecare text se termină cu un pas pe care îl poți face săptămâna aceasta.',
            'seo_description' => 'Articole despre organizare, vânzări, delegare și indicatori pentru firme: perspective manageriale aplicabile.', 'blocks' => []]],
        'how' => ['slug' => 'metodologie', 'type' => 'page', 'c' => $how + ['seo_description' => 'Metodologia Radiant în șase etape: înțelegem, diagnosticăm, proiectăm, implementăm, măsurăm și transformăm.']],
        'philosophy' => ['slug' => 'filosofie', 'type' => 'page', 'c' => ['title' => 'Filosofia Radiant', 'title_lines' => 'People & Principles.|Strategy & Systems.',
            'lead' => 'Orice organizație este expresia oamenilor care o construiesc și a principiilor după care aceștia acționează.',
            'seo_description' => 'Filosofia Radiant: oamenii și principiile radiază în întreaga companie. Sistemele transformă organizația, iar organizația transformă oamenii.',
            'blocks' => [$CTA('Privește-ți compania dintr-o altă perspectivă', 'Business Diagnostic îți arată în două minute ce merită verificat prima dată.', 'Începe diagnoza companiei', '/radar')]]],
        'lab' => ['slug' => 'business-lab', 'type' => 'page', 'c' => ['title' => 'Radiant Business Lab', 'title_lines' => 'Descoperă ce fel|de companie ai',
            'lead' => 'Explorează performanța, maturitatea organizațională și potențialul de dezvoltare al companiei tale prin instrumentele interactive Radiant.',
            'seo_description' => 'Radiant Business Lab: Business Diagnostic (Radarul Radiant), Maturity Assessment, Business Simulators și Business Benchmark. Instrumente interactive pentru companii, fără cont.', 'blocks' => []]],
        'about' => ['slug' => 'despre', 'type' => 'page', 'c' => $about + ['seo_description' => 'Radiant Advanced Consulting SRL: consultanță strategică, sistematizare și transformare organizațională.']],
        'contact' => ['slug' => 'contact', 'type' => 'page', 'c' => ['title' => 'Discută cu un reprezentant Radiant Consulting', 'lead' => 'Spune-ne pe scurt ce se întâmplă în firmă. Îți răspundem în cel mult două zile lucrătoare.',
            'seo_description' => 'Scrie-ne despre situația din firma ta. Stabilim o discuție de 30–45 de minute cu un reprezentant Radiant Consulting.', 'blocks' => []]],
        'offer' => ['slug' => 'solicita-oferta', 'type' => 'page', 'c' => ['title' => 'Solicită o ofertă', 'lead' => 'Pentru un serviciu, un program pentru echipă sau o combinație. Cu cât descrii mai concret situația, cu atât propunerea va fi mai precisă.',
            'seo_description' => 'Cere o ofertă pentru consultanță strategică, organizare, procese, performanță, vânzări și marketing sau programe de vânzări.',
            'blocks' => [$S('Ce urmează', 'După ce trimiți cererea', '<ol><li>Îți răspundem în cel mult două zile lucrătoare, de obicei cu câteva întrebări.</li><li>Stabilim o discuție de 30–45 de minute.</li><li>Primești o propunere scrisă: ce facem, în ce etape, cu ce rezultat verificabil la final.</li></ol><p>Prețul depinde de durata și formatul colaborării și apare doar în propunerea scrisă.</p>')]]],
        'radar' => ['slug' => 'radar', 'type' => 'page', 'c' => ['title' => 'Business Diagnostic: Radarul Radiant', 'lead' => 'Un diagnostic de aproximativ două minute despre vânzări, livrare, decizii și măsurarea rezultatelor. Rezultatul apare pe ecran, fără să lași adresa de e-mail.',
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
    'article_drafts' => $insightDrafts,
    'legal' => [
        ['slug' => 'confidentialitate', 'c' => $privacy],
        ['slug' => 'cookie-uri', 'c' => $cookies],
        ['slug' => 'date-societate', 'c' => $company],
    ],
    'stages' => [
        ['Nou', 'open'], ['Contactat', 'open'], ['Discuție programată', 'open'], ['Ofertă trimisă', 'open'], ['Câștigat', 'won'], ['Închis', 'closed'],
    ],
];

// Versiunea în engleză (seed/content_en.php): se atașează fiecărei pagini sub cheia „en”, marcată „de verificat”.
$en = require __DIR__ . '/content_en.php';
$attach = static function (array $c, string $key) use ($en): array {
    if (isset($en['pages'][$key])) {
        $c['en'] = $en['pages'][$key] + ['review' => true];
    }
    return $c;
};
foreach ($seed['system_pages'] as $k => &$sp) {
    $sp['c'] = $attach($sp['c'], 'system:' . $k);
}
unset($sp);
foreach (['services' => 'service', 'courses' => 'course', 'articles' => 'article', 'article_drafts' => 'article'] as $list => $type) {
    foreach ($seed[$list] as &$item) {
        $item = $attach($item, $type . ':' . $item['slug']);
    }
    unset($item);
}
foreach ($seed['legal'] as &$l) {
    $l['c'] = $attach($l['c'], 'legal:' . $l['slug']);
}
unset($l);
$seed['settings']['seo'] += $en['settings']['seo'];
foreach (['menu_main', 'menu_footer'] as $m) {
    foreach ($seed['settings'][$m] as &$it) {
        if (isset($en['settings']['menu_labels'][$it['url']])) {
            $it['label_en'] = $en['settings']['menu_labels'][$it['url']];
        }
    }
    unset($it);
}
$seed['settings']['home_en'] = $en['settings']['home_en'] + ['review' => true];
$seed['menu_labels_en'] = $en['settings']['menu_labels'];

return $seed;
