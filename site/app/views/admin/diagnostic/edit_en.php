<?php defined('RADIANT') || exit;
use Radiant\Controllers\Admin\DiagnosticAdminController as D;
use Radiant\Form;

$ro = static fn(string $text): string => $text === '' ? '' : '<p class="dx-ro small"><span class="chip chip--plain">RO</span> ' . e($text) . '</p>';
/** Câmp EN, cu textul în română deasupra, ca referință. */
$fld = static function (string $name, string $label, string $roText, string $value, int $rows = 0, int $max = 1200) use ($ro, $editable): string {
    $id = 'e-' . trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($name)) ?? '', '-');
    $dis = $editable ? '' : ' disabled';
    $miss = $roText !== '' && trim($value) === '' ? ' <span class="chip chip--warn">netradus</span>' : '';
    $h = '<div class="field"><label for="' . $id . '">' . e($label) . $miss . '</label>' . $ro($roText);
    $h .= $rows ? '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . $rows . '" maxlength="' . $max . '" lang="en"' . $dis . '>' . e($value) . '</textarea>'
        : '<input id="' . $id . '" name="' . e($name) . '" type="text" maxlength="' . $max . '" value="' . e($value) . '" lang="en"' . $dis . '>';
    return $h . '</div>';
};
/** Text cu variante: câte un câmp pentru fiecare variantă existentă în română. */
$vt = static function (string $name, string $label, mixed $roVal, mixed $enVal, int $rows = 2) use ($fld, $variants): string {
    $h = '';
    foreach (['default', 'solo', 'department'] as $k) {
        $r = D::part($roVal, $k);
        if ($k !== 'default' && $r === '' && D::part($enVal, $k) === '') {
            continue;
        }
        $h .= $fld($name . '[' . $k . ']', $label . ($k === 'default' ? '' : ' · ' . $variants[$k]), $r, D::part($enVal, $k), $rows, 2000);
    }
    return $h;
};
$areas = $def['areas'] ?? [];
$questions = array_values($def['questions'] ?? []);
$chip = ['draft' => '', 'published' => 'chip--ok', 'archived' => 'chip--plain'];
$review = !empty($en['review']);
?>
<div class="adm-head">
  <div>
    <p class="crumbs"><a href="<?= e(url('/admin/diagnostic')) ?>">Radarul: versiuni</a></p>
    <h1>Versiunea <?= (int) $v['version'] ?> <span class="chip <?= $chip[$v['status']] ?? '' ?>"><?= e($statuses[$v['status']] ?? $v['status']) ?></span></h1>
    <p>Textele în engleză ale Radarului (adresa /en/radar).</p>
  </div>
  <div class="actions">
    <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/diagnostic/' . $v['id'] . '/previzualizare?limba=en')) ?>" target="_blank" rel="noopener"><?= $v['status'] === 'published' ? 'Deschide Radarul în engleză' : 'Testează ciorna în engleză' ?></a>
  </div>
</div>

<nav class="lang-tabs" aria-label="Limba textelor">
  <a href="<?= e(url('/admin/diagnostic/' . $v['id'])) ?>">Română</a>
  <a href="<?= e(url('/admin/diagnostic/' . $v['id'] . '?limba=en')) ?>" aria-current="page">English
    <?php if ($missing > 0): ?><span class="chip chip--warn"><?= (int) $missing ?> netraduse</span><?php elseif ($review): ?><span class="chip chip--warn">de verificat</span><?php else: ?><span class="chip chip--ok">verificată</span><?php endif; ?>
  </a>
</nav>

<?php if (!$editable): ?>
  <div class="note">Versiunile arhivate nu se mai modifică.</div>
<?php else: ?>
  <div class="alert alert--warn">Aici se traduc doar textele. Întrebările, răspunsurile, nivelurile și regulile de calcul sunt cele din fila Română<?= $v['status'] === 'published' ? '. La versiunea publicată, corecturile apar imediat în Radar; rezultatele salvate deja păstrează textul de atunci' : '' ?>. Un text lăsat gol se afișează în română.<?= $review ? ' Traducerea a fost făcută la lansarea variantei bilingve și trebuie verificată.' : '' ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/diagnostic/' . $v['id'] . '?limba=en')) ?>" data-dirty>
  <?= csrf_field() ?>
  <details class="adm-card dx-sec" open>
    <summary><h2>Texte generale</h2></summary>
    <?= $fld('e[title]', 'Numele diagnosticului', (string) ($def['title'] ?? ''), (string) ($en['title'] ?? ''), 0, 120) ?>
    <?= $fld('e[intro][title]', 'Titlul primului pas', (string) ($def['intro']['title'] ?? ''), (string) ($en['intro']['title'] ?? '')) ?>
    <?= $fld('e[intro][text]', 'Textul introductiv', (string) ($def['intro']['text'] ?? ''), (string) ($en['intro']['text'] ?? ''), 3) ?>
    <?= $fld('e[intro][privacy]', 'Nota despre confidențialitate', (string) ($def['intro']['privacy'] ?? ''), (string) ($en['intro']['privacy'] ?? ''), 2) ?>
    <?= $fld('e[finance_intro]', 'Explicația pentru cifrele financiare', (string) ($def['finance_intro'] ?? ''), (string) ($en['finance_intro'] ?? ''), 3, 1500) ?>
    <fieldset><legend>Denumirile nivelurilor (0–3)</legend>
      <?php for ($l = 0; $l < 4; $l++): ?><?= $fld('e[level_labels][' . $l . ']', 'Nivelul ' . $l, (string) ($def['level_labels'][$l] ?? ''), (string) ($en['level_labels'][$l] ?? ''), 0, 160) ?><?php endfor; ?>
    </fieldset>
    <fieldset><legend>Zone</legend>
      <?php foreach ($areas as $k => $a): ?><?= $fld('e[areas][' . $k . '][label]', 'Zona „' . $k . '”', (string) ($a['label'] ?? ''), (string) ($en['areas'][$k]['label'] ?? ''), 0, 80) ?><?php endforeach; ?>
    </fieldset>
    <fieldset><legend>Când toate răspunsurile sunt la nivelul 3</legend>
      <?= $vt('e[fallback][observation]', 'Observație', $def['fallback']['observation'] ?? '', $en['fallback']['observation'] ?? '') ?>
      <?= $vt('e[fallback][check]', 'Ce merită verificat', $def['fallback']['check'] ?? '', $en['fallback']['check'] ?? '') ?>
      <?= $vt('e[fallback][action]', 'Acțiune pentru următoarele 7 zile', $def['fallback']['action'] ?? '', $en['fallback']['action'] ?? '') ?>
    </fieldset>
    <?= $vt('e[unknown_note]', 'Nota pentru multe răspunsuri „Nu știu”', $def['unknown_note'] ?? '', $en['unknown_note'] ?? '') ?>
  </details>

  <section id="intrebari">
    <div class="cnt-blocks-head"><h2>Întrebări</h2></div>
    <?php foreach ($questions as $i => $q): $qe = $en['questions'][$q['id']] ?? []; $p = 'e[questions][' . $q['id'] . ']'; ?>
    <details class="adm-card dx-q" id="q-<?= $i ?>">
      <summary><span class="dx-qnum"><?= $i + 1 ?></span> <span><?= e(D::plain($qe['text'] ?? '') ?: D::plain($q['text'] ?? '')) ?></span> <span class="chip chip--plain"><?= e($areas[$q['area'] ?? '']['label'] ?? '—') ?></span></summary>
      <?= $vt($p . '[text]', 'Întrebarea', $q['text'] ?? '', $qe['text'] ?? '') ?>
      <ol class="dx-opts">
      <?php foreach ($q['options'] ?? [] as $o): $oe = $qe['options'][$o['id']] ?? []; $po = $p . '[options][' . $o['id'] . ']'; $lvl = (int) ($o['level'] ?? 0); ?>
        <li class="dx-opt dx-opt--<?= $lvl ?>">
          <div class="dx-opt-head"><span class="dx-level dx-level--<?= $lvl ?>" aria-hidden="true"><?= $lvl ?></span> <span class="small muted">Răspunsul „<?= e((string) $o['id']) ?>” · <?= e(D::levelText($lvl)) ?></span></div>
          <?= $vt($po . '[label]', 'Textul răspunsului', $o['label'] ?? '', $oe['label'] ?? '') ?>
          <?php foreach (['observation' => 'Observație', 'check' => 'Ce merită verificat', 'action' => 'Acțiune pentru următoarele 7 zile'] as $k => $lab): if (!isset($o[$k])) { continue; } ?>
            <?= $vt($po . '[' . $k . ']', $lab, $o[$k], $oe[$k] ?? '') ?>
          <?php endforeach; ?>
        </li>
      <?php endforeach; ?>
      </ol>
    </details>
    <?php endforeach; ?>
  </section>

  <?php if ($editable): ?>
  <section class="adm-card">
    <h2>Verificarea traducerii</h2>
    <?= Form::check('reviewed', 'Traducerea a fost verificată', !$review && !empty($en)) ?>
  </section>
  <div class="sticky-actions dx-actions">
    <button class="adm-btn adm-btn--gold" type="submit"><?= $v['status'] === 'published' ? 'Salvează textele în engleză' : 'Salvează în ciornă' ?></button>
  </div>
  <?php endif; ?>
</form>
