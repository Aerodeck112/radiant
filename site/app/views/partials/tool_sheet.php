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
if (\Radiant\Lang::isEn()) {
    $demo = [
        ['Demo client 1 · furniture manufacturer', 'Packaging line', 'RON 86,000', 'Salesperson A', 'Call: confirm the budget and the installation date', 'Tomorrow, 10:00', 'ok', 'Scheduled'],
        ['Demo client 2 · distributor', 'Annual service contract', 'RON 24,500', 'Salesperson B', 'Send the option with payment in three instalments', 'Thursday', 'ok', 'On time'],
        ['Demo client 3 · private clinic', 'Consumables package', 'RON 12,300', '—', '—', '—', 'warn', 'No owner'],
        ['Demo client 4 · construction company', 'Equipment rental, Q3', 'RON 61,000', 'Salesperson A', 'Meeting with the technical director', 'Overdue by 3 days', 'warn', 'Late'],
        ['Demo client 5 · retail chain', 'Expansion to 4 locations', 'RON 140,000', 'Sales director', 'Decision: do we accept a 5% discount for payment in advance?', 'Friday', 'ok', 'Decision scheduled'],
    ];
    $cols = ['Client', 'Proposal', 'Value', 'Owner', 'Next action', 'Deadline', 'Status'];
}
?>
<div class="sheet" data-reveal>
  <div class="sheet-head">
    <p class="sheet-title"><?= e(t('Fișa de urmărire a ofertelor')) ?></p>
    <span class="muted small"><?= e(t('O ofertă = un rând. Fără responsabil, acțiune și termen, rândul e incomplet.')) ?></span>
  </div>
  <div class="sheet-scroll" tabindex="0" role="region" aria-label="<?= e(t('Șablon gol al fișei de urmărire a ofertelor')) ?>">
    <table>
      <caption class="sr-only"><?= e(t('Șablonul fișei, necompletat')) ?></caption>
      <thead><tr><?php foreach ($cols as $c): ?><th scope="col"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <tr class="is-empty"><td><?= e(t('Numele clientului')) ?></td><td><?= e(t('Ce s-a ofertat')) ?></td><td><?= e(t('Valoarea fără TVA')) ?></td><td><?= e(t('O singură persoană')) ?></td><td><?= e(t('Verb + rezultat așteptat')) ?></td><td><?= e(t('Dată și oră')) ?></td><td><?= e(t('În termen / Întârziat')) ?></td></tr>
      </tbody>
    </table>
  </div>
  <details class="sheet-demo" data-sheet-demo>
    <summary class="sheet-foot"><span class="btn btn--small"><?= e(t('Deschide exemplul completat')) ?></span><span class="demo-badge"><?= e(t('Date demonstrative · firme fictive')) ?></span></summary>
    <div class="sheet-scroll" tabindex="0" role="region" aria-label="<?= e(t('Exemplu completat cu date demonstrative')) ?>">
      <table>
        <caption class="sr-only"><?= e(t('Exemplu completat cu date demonstrative. Firmele și valorile sunt fictive.')) ?></caption>
        <thead><tr><?php foreach ($cols as $c): ?><th scope="col"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($demo as $r): ?>
          <tr>
            <td><?= e($r[0]) ?></td><td><?= e($r[1]) ?></td><td><?= e($r[2]) ?></td><td><?= e($r[3]) ?></td><td><?= e($r[4]) ?></td>
            <td<?= (str_starts_with($r[5], 'Depășit') || str_starts_with($r[5], 'Overdue')) ? ' class="due-late"' : '' ?>><?= e($r[5]) ?></td>
            <td><span class="chip chip--<?= e($r[6]) ?>"><?= e($r[7]) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="sheet-foot">
      <ul class="sheet-rules">
        <li><?= e(t('Rândurile marcate cu roșu se discută primele în ședința de vineri.')) ?></li>
        <li><?= e(t('O ofertă fără responsabil primește unul în aceeași zi.')) ?></li>
        <li><?= e(t('Termenul depășit nu se mută fără un motiv notat.')) ?></li>
      </ul>
    </div>
  </details>
</div>
