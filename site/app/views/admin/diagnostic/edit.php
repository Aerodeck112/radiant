<?php defined('RADIANT') || exit;
use Radiant\Controllers\Admin\DiagnosticAdminController as D;

$plainField = static function (string $name, string $label, string $value, int $rows = 0, ?string $hint = null, int $max = 1200): string {
    $id = 'f-' . trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($name)) ?? '', '-');
    $h = '<div class="field"><label for="' . $id . '">' . e($label) . '</label>';
    $d = $hint ? ' aria-describedby="' . $id . '-hint"' : '';
    $h .= $rows ? '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . $rows . '" maxlength="' . $max . '"' . $d . '>' . e($value) . '</textarea>'
        : '<input id="' . $id . '" name="' . e($name) . '" type="text" maxlength="' . $max . '" value="' . e($value) . '"' . $d . '>';
    return $h . ($hint ? '<p class="hint" id="' . $id . '-hint">' . e($hint) . '</p>' : '') . '</div>';
};
/** Text cu variante: textul de bază + variante opționale pentru firme fără angajați și pentru departamente. */
$vt = static function (string $name, string $label, mixed $value, int $rows = 2) use ($plainField, $variants): string {
    $hasVar = D::part($value, 'solo') !== '' || D::part($value, 'department') !== '';
    $h = $plainField($name . '[default]', $label, D::part($value, 'default'), $rows, null, 2000);
    $h .= '<details class="dx-variants"' . ($hasVar ? ' open' : '') . '><summary>Formulări diferite' . ($hasVar ? ' <span class="chip chip--gold">completate</span>' : '') . '</summary>';
    foreach (['solo', 'department'] as $k) {
        $h .= $plainField($name . '[' . $k . ']', $variants[$k], D::part($value, $k), $rows, null, 2000);
    }
    return $h . '<p class="hint">Lasă gol ca să se folosească textul de bază.</p></details>';
};
$op = static fn(string $op, string $label, string $cls = 'adm-btn--ghost', string $extra = ''): string =>
    '<button class="adm-btn ' . $cls . ' adm-btn--small" type="submit" name="op" value="' . e($op) . '" formnovalidate' . $extra . '>' . $label . '</button>';
$areas = $def['areas'] ?? [];
$questions = array_values($def['questions'] ?? []);
$chip = ['draft' => '', 'published' => 'chip--ok', 'archived' => 'chip--plain'];
?>
<div class="adm-head">
  <div>
    <p class="crumbs"><a href="<?= e(url('/admin/diagnostic')) ?>">Radarul: versiuni</a></p>
    <h1>Versiunea <?= (int) $v['version'] ?> <span class="chip <?= $chip[$v['status']] ?? '' ?>"><?= e($statuses[$v['status']] ?? $v['status']) ?></span></h1>
    <p><?= count($questions) ?> întrebări · <?= count($areas) ?> zone · <?= (int) ($stats['results'] ?? 0) ?> rezultate salvate<?= $v['notes'] ? ' · ' . e($v['notes']) : '' ?></p>
  </div>
  <div class="actions">
    <?php if ($draft): ?>
      <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/diagnostic/' . $v['id'] . '/previzualizare')) ?>" target="_blank" rel="noopener">Testează ciorna în Radar</a>
      <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/diagnostic/' . $v['id'] . ($advanced ? '' : '?avansat=1'))) ?>"><?= $advanced ? 'Editor structurat' : 'Mod avansat (JSON)' ?></a>
    <?php else: ?>
      <form method="post"><?= csrf_field() ?><button class="adm-btn adm-btn--gold" type="submit" name="do" value="clone">Creează ciornă nouă din această versiune</button></form>
    <?php endif; ?>
  </div>
</div>

<?php $miss = D::missingEn($def); $enRev = !empty($def['en']['review']); ?>
<nav class="lang-tabs" aria-label="Limba textelor">
  <a href="<?= e(url('/admin/diagnostic/' . $v['id'])) ?>" aria-current="page">Română</a>
  <a href="<?= e(url('/admin/diagnostic/' . $v['id'] . '?limba=en')) ?>">English
    <?php if ($miss > 0): ?><span class="chip chip--warn"><?= (int) $miss ?> netraduse</span><?php elseif ($enRev): ?><span class="chip chip--warn">de verificat</span><?php else: ?><span class="chip chip--ok">verificată</span><?php endif; ?>
  </a>
</nav>

<?php if ($errors): ?>
  <div class="alert alert--err" role="alert" tabindex="-1" data-focus><strong>Versiunea nu a fost publicată. Rezolvă mai întâi:</strong><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
<?php elseif ($problems): ?>
  <div class="adm-flash adm-flash--warn"><strong>Înainte de publicare mai sunt de rezolvat:</strong><ul class="dx-problems"><?php foreach (array_slice($problems, 0, 12) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?= count($problems) > 12 ? '<p>… și încă ' . (count($problems) - 12) . '.</p>' : '' ?></div>
<?php elseif ($draft && !$advanced): ?>
  <div class="adm-flash adm-flash--ok">Ciorna a trecut toate verificările și poate fi publicată.</div>
<?php endif; ?>
<?php if ($draft && $otherDraft): ?><p class="note">Mai există <?= (int) $otherDraft ?> altă ciornă. La publicare, doar versiunea publicată contează; ciornele rămân separate.</p><?php endif; ?>

<?php if (!$draft): ?>
  <div class="note">Versiunile <?= $v['status'] === 'published' ? 'publicate' : 'arhivate' ?> nu se modifică, pentru ca rezultatele obținute cu ele să rămână explicabile. Pentru schimbări, creează o ciornă nouă.</div>
  <br>
  <section class="adm-card">
    <h2>Niveluri și zone</h2>
    <ol start="0" class="small"><?php foreach ($def['level_labels'] ?? [] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ol>
    <p class="small"><?php foreach ($areas as $k => $a): ?><span class="chip chip--plain"><?= e($a['label'] ?? $k) ?></span> <?php endforeach; ?></p>
  </section>
  <?php foreach ($questions as $i => $q): ?>
  <details class="adm-card dx-q" id="q-<?= $i ?>">
    <summary><span class="dx-qnum"><?= $i + 1 ?></span> <span><?= e(D::plain($q['text'] ?? '')) ?></span> <span class="chip chip--plain"><?= e($areas[$q['area'] ?? '']['label'] ?? ($q['area'] ?? '')) ?></span></summary>
    <div class="adm-table-wrap"><table class="adm-table adm-table--stack">
      <thead><tr><th>Nivel</th><th>Răspuns</th><th>Observație și acțiune</th></tr></thead>
      <tbody><?php foreach ($q['options'] ?? [] as $o): ?>
        <tr><td data-label="Nivel"><span class="dx-level dx-level--<?= (int) $o['level'] ?>"><?= (int) $o['level'] ?></span></td>
        <td data-label="Răspuns"><?= e(D::plain($o['label'] ?? '')) ?></td>
        <td data-label="Observație" class="small"><?= e(D::plain($o['observation'] ?? '')) ?><?php if (D::plain($o['action'] ?? '') !== ''): ?><br><strong>Acțiune:</strong> <?= e(D::plain($o['action'])) ?><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </details>
  <?php endforeach; ?>

<?php elseif ($advanced): ?>
  <section class="adm-card">
    <h2>Definiția completă (JSON)</h2>
    <p class="muted small">Pentru modificări în bloc sau pentru câmpuri care nu apar în editorul structurat. JSON-ul trebuie să fie valid; după salvare, verificările apar în partea de sus.</p>
    <form method="post" action="<?= e(url('/admin/diagnostic/' . $v['id'] . '?avansat=1')) ?>" data-dirty>
      <?= csrf_field() ?><input type="hidden" name="do" value="json">
      <div class="field"><label for="f-definition">Definiție</label>
        <textarea id="f-definition" name="definition" class="code dx-json" rows="30" spellcheck="false"<?= $errors ? ' aria-invalid="true"' : '' ?>><?= e($json) ?></textarea></div>
      <?= $plainField('notes', 'Note despre această versiune', (string) $v['notes'], 0, 'Ex.: reformulat întrebarea despre ședințe.', 255) ?>
      <button class="adm-btn adm-btn--gold" type="submit">Salvează ciorna</button>
    </form>
  </section>

<?php else: ?>
<form id="dx-form" method="post" action="<?= e(url('/admin/diagnostic/' . $v['id'])) ?>" data-dirty data-multi>
  <?= csrf_field() ?>
  <button class="sr-only" type="submit" name="do" value="save" tabindex="-1" aria-hidden="true">Salvează ciorna</button>
  <details class="adm-card dx-sec" open>
    <summary><h2>Texte generale</h2></summary>
    <div class="form-grid">
      <div class="span-2"><?= $plainField('d[title]', 'Numele diagnosticului', (string) ($def['title'] ?? ''), 0, null, 120) ?></div>
      <?= $plainField('d[intro][title]', 'Titlul primului pas', (string) ($def['intro']['title'] ?? '')) ?>
      <?= $plainField('d[intro][privacy]', 'Nota despre confidențialitate', (string) ($def['intro']['privacy'] ?? ''), 2) ?>
      <div class="span-2"><?= $plainField('d[intro][text]', 'Textul introductiv', (string) ($def['intro']['text'] ?? ''), 3) ?></div>
      <div class="span-2"><?= $plainField('d[finance_intro]', 'Explicația pentru cifrele financiare', (string) ($def['finance_intro'] ?? ''), 3, null, 1500) ?></div>
    </div>
    <fieldset><legend>Denumirile nivelurilor (0–3)</legend>
      <p class="hint">Nivelurile descriu cât de organizată și verificabilă este o practică, nu performanța firmei.</p>
      <div class="form-grid"><?php for ($l = 0; $l < 4; $l++): ?><?= $plainField('d[level_labels][' . $l . ']', 'Nivelul ' . $l, (string) ($def['level_labels'][$l] ?? ''), 0, null, 160) ?><?php endfor; ?></div>
    </fieldset>
    <fieldset><legend>Zone</legend>
      <p class="hint">Identificatorii zonelor sunt legați de alegerile din primul ecran și nu se schimbă din editor. Pentru zone noi folosește modul avansat.</p>
      <div class="form-grid"><?php foreach ($areas as $k => $a): ?><?= $plainField('d[areas][' . $k . '][label]', 'Zona „' . $k . '”', (string) ($a['label'] ?? ''), 0, null, 80) ?><?php endforeach; ?></div>
    </fieldset>
    <fieldset><legend>Când toate răspunsurile sunt la nivelul 3</legend>
      <?= $vt('d[fallback][observation]', 'Observație', $def['fallback']['observation'] ?? '') ?>
      <?= $vt('d[fallback][check]', 'Ce merită verificat', $def['fallback']['check'] ?? '') ?>
      <?= $vt('d[fallback][action]', 'Acțiune pentru următoarele 7 zile', $def['fallback']['action'] ?? '') ?>
    </fieldset>
    <?= $vt('d[unknown_note]', 'Nota pentru multe răspunsuri „Nu știu” (3 sau mai multe)', $def['unknown_note'] ?? '') ?>
  </details>

  <section id="intrebari">
    <div class="cnt-blocks-head"><h2>Întrebări</h2><span class="muted small">Ordinea de aici este ordinea din Radar. La egalitate de nivel, contează zona aleasă în primul ecran și apoi această ordine.</span></div>
    <?php foreach ($questions as $i => $q): $p = 'd[questions][' . $i . ']'; $qid = 'q-' . $i; ?>
    <details class="adm-card dx-q" id="<?= $qid ?>"<?= ($q['text'] ?? '') === '' ? ' open' : '' ?>>
      <summary><span class="dx-qnum"><?= $i + 1 ?></span> <span><?= e(D::plain($q['text'] ?? '') ?: 'Întrebare nouă') ?></span> <span class="chip chip--plain"><?= e($areas[$q['area'] ?? '']['label'] ?? '—') ?></span></summary>
      <div class="cnt-block-tools">
        <?= $op('up_q:' . $i, 'Mută sus', 'adm-btn--ghost', $i === 0 ? ' disabled' : '') ?>
        <?= $op('down_q:' . $i, 'Mută jos', 'adm-btn--ghost', $i === count($questions) - 1 ? ' disabled' : '') ?>
        <?= $op('del_q:' . $i, 'Șterge întrebarea', 'adm-btn--danger', ' data-confirm="Întrebarea și toate răspunsurile ei vor fi eliminate din ciornă."') ?>
      </div>
      <div class="form-grid">
        <?= $plainField($p . '[id]', 'Identificator', (string) ($q['id'] ?? ''), 0, 'Litere mici, cifre și _ (ex.: oferte_pas).', 40) ?>
        <div class="field"><label for="f-<?= $qid ?>-area">Zona</label><select id="f-<?= $qid ?>-area" name="<?= e($p) ?>[area]">
          <?php foreach ($areas as $k => $a): ?><option value="<?= e($k) ?>"<?= ($q['area'] ?? '') === $k ? ' selected' : '' ?>><?= e($a['label'] ?? $k) ?></option><?php endforeach; ?></select></div>
        <div class="span-2"><?= $vt($p . '[text]', 'Întrebarea', $q['text'] ?? '', 2) ?></div>
      </div>
      <ol class="dx-opts">
      <?php foreach ($q['options'] ?? [] as $j => $o): $po = $p . '[options][' . $j . ']'; $lvl = (int) ($o['level'] ?? 0); ?>
        <li class="dx-opt dx-opt--<?= $lvl ?>">
          <div class="dx-opt-head">
            <span class="dx-level dx-level--<?= $lvl ?>" aria-hidden="true"><?= $lvl ?></span>
            <div class="field dx-oid"><label for="f-<?= $qid ?>-o<?= $j ?>-id">Cod</label><input id="f-<?= $qid ?>-o<?= $j ?>-id" name="<?= e($po) ?>[id]" value="<?= e((string) ($o['id'] ?? '')) ?>" maxlength="20"></div>
            <div class="field"><label for="f-<?= $qid ?>-o<?= $j ?>-lvl">Nivel</label><select id="f-<?= $qid ?>-o<?= $j ?>-lvl" name="<?= e($po) ?>[level]" data-level>
              <?php for ($l = 0; $l < 4; $l++): ?><option value="<?= $l ?>"<?= $lvl === $l ? ' selected' : '' ?>><?= e(D::levelText($l)) ?></option><?php endfor; ?></select></div>
            <?= $op('del_o:' . $i . ':' . $j, 'Elimină răspunsul', 'adm-btn--danger', ' data-confirm="Răspunsul va fi eliminat din ciornă."') ?>
          </div>
          <?= $vt($po . '[label]', 'Textul răspunsului', $o['label'] ?? '', 2) ?>
          <div class="dx-opt-texts" data-needs-texts<?= $lvl === 3 ? ' data-optional' : '' ?>>
            <p class="hint"><?= $lvl === 3 ? 'La nivelul 3 textele sunt opționale (se folosesc doar dacă toate răspunsurile sunt la nivelul 3, când apare textul de consolidare).' : 'Obligatorii pentru nivelurile 0–2: apar în rezultat dacă acest răspuns devine observația principală.' ?></p>
            <?= $vt($po . '[observation]', 'Observație (ce ai indicat)', $o['observation'] ?? '') ?>
            <?= $vt($po . '[check]', 'Ce merită verificat', $o['check'] ?? '') ?>
            <?= $vt($po . '[action]', 'Acțiune pentru următoarele 7 zile', $o['action'] ?? '') ?>
          </div>
        </li>
      <?php endforeach; ?>
      </ol>
      <?= $op('add_o:' . $i, '+ Adaugă un răspuns') ?>
    </details>
    <?php endforeach; ?>
    <p><?= $op('add_q', '+ Adaugă o întrebare') ?> <span class="hint">Textele publice ale Radarului vorbesc despre „opt întrebări”; dacă schimbi numărul, actualizează-le în pagini.</span></p>
  </section>

  <div class="sticky-actions dx-actions">
    <div class="field dx-notes"><label class="sr-only" for="f-notes">Note despre versiune</label><input id="f-notes" name="notes" type="text" maxlength="255" value="<?= e((string) $v['notes']) ?>" placeholder="Note despre această versiune"></div>
    <button class="adm-btn adm-btn--ghost" type="submit" name="do" value="save">Salvează ciorna</button>
    <button class="adm-btn adm-btn--gold" type="submit" name="do" value="publish" data-confirm="Versiunea <?= (int) $v['version'] ?> devine cea folosită de vizitatori. Versiunea publicată acum va fi arhivată (rezultatele ei rămân neschimbate).">Publică versiunea</button>
  </div>
</form>
<form method="post" class="dx-delete"><?= csrf_field() ?><button class="adm-btn adm-btn--danger adm-btn--small" type="submit" name="do" value="delete" data-confirm="Ciorna versiunii <?= (int) $v['version'] ?> va fi ștearsă definitiv.">Șterge această ciornă</button></form>
<?php endif; ?>
