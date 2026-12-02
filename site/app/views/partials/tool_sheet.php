<?php
defined('RADIANT') || exit;
// Fișa de urmărire a ofertelor. Exemplul completat conține EXCLUSIV date demonstrative (firme fictive).
$demo = [
    ['Client demo 1 · producător de mobilier', 'Linie de ambalare', '86.000 RON', 'Agent A', 'Apel: confirmă bugetul și termenul de montaj', 'Mâine, 10:00', 'ok', 'Programat'],
    ['Client demo 2 · distribuitor', 'Contract de service anual', '24.500 RON', 'Agent B', 'Trimite varianta cu plata în trei tranșe', 'Joi', 'ok', 'În termen'],
    ['Client demo 3 · clinică privată', 'Pachet de consumabile', '12.300 RON', '—', '—', '—', 'warn', 'Fără responsabil'],
    ['Client demo 4 · firmă de construcții', 'Închiriere utilaje, trim. III', '61.000 RON', 'Agent A', 'Întâlnire cu directorul tehnic', 'Depășit cu 3 zile', 'warn', 'Întârziat'],
    ['Client demo 5 · rețea de magazine', 'Extindere în 4 locații', '140.000 RON', 'Director vânzări', 'Decizie: acceptăm 5% discount pentru plata în avans?', 'Vineri', 'ok', 'Decizie programată'],
];
$cols = ['Client', 'Ofertă', 'Valoare', 'Responsabil', 'Următoarea acțiune', 'Termen', 'Stare'];
?>
<div class="sheet" data-reveal>
  <div class="sheet-head">
    <p class="sheet-title">Fișa de urmărire a ofertelor</p>
    <span class="muted small">O ofertă = un rând. Fără responsabil, acțiune și termen, rândul e incomplet.</span>
  </div>
  <div class="sheet-scroll" tabindex="0" role="region" aria-label="Șablon gol al fișei de urmărire a ofertelor">
    <table>
      <caption class="sr-only">Șablonul fișei, necompletat</caption>
      <thead><tr><?php foreach ($cols as $c): ?><th scope="col"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <tr class="is-empty"><td>Numele clientului</td><td>Ce s-a ofertat</td><td>Valoarea fără TVA</td><td>O singură persoană</td><td>Verb + rezultat așteptat</td><td>Dată și oră</td><td>În termen / Întârziat</td></tr>
      </tbody>
    </table>
  </div>
  <details class="sheet-demo" data-sheet-demo>
    <summary class="sheet-foot"><span class="btn btn--small">Deschide exemplul completat</span><span class="demo-badge">Date demonstrative · firme fictive</span></summary>
    <div class="sheet-scroll" tabindex="0" role="region" aria-label="Exemplu completat cu date demonstrative">
      <table>
        <caption class="sr-only">Exemplu completat cu date demonstrative. Firmele și valorile sunt fictive.</caption>
        <thead><tr><?php foreach ($cols as $c): ?><th scope="col"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($demo as $r): ?>
          <tr>
            <td><?= e($r[0]) ?></td><td><?= e($r[1]) ?></td><td><?= e($r[2]) ?></td><td><?= e($r[3]) ?></td><td><?= e($r[4]) ?></td>
            <td<?= str_starts_with($r[5], 'Depășit') ? ' class="due-late"' : '' ?>><?= e($r[5]) ?></td>
            <td><span class="chip chip--<?= e($r[6]) ?>"><?= e($r[7]) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="sheet-foot">
      <ul class="sheet-rules">
        <li>Rândurile marcate cu roșu se discută primele în ședința de vineri.</li>
        <li>O ofertă fără responsabil primește unul în aceeași zi.</li>
        <li>Termenul depășit nu se mută fără un motiv notat.</li>
      </ul>
    </div>
  </details>
</div>
