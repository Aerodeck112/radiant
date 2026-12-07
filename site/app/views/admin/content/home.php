<?php defined('RADIANT') || exit;
use Radiant\Form;
$err = static fn(string $k): ?string => $errors[$k] ?? null;
$field = static function (string $name, string $label, string $value, string $def, string $id): string {
    $area = str_contains($def, '|area');
    $lines = str_contains($def, '|lines');
    $hint = $lines ? 'Folosește | pentru a începe un rând nou în titlu.' : null;
    $h = '<div class="field"><label for="' . $id . '">' . e($label) . '</label>';
    $h .= $area
        ? '<textarea id="' . $id . '" name="' . e($name) . '" rows="3" maxlength="1200"' . ($hint ? ' aria-describedby="' . $id . '-hint"' : '') . '>' . e($value) . '</textarea>'
        : '<input id="' . $id . '" name="' . e($name) . '" type="text" maxlength="240" value="' . e($value) . '"' . ($hint ? ' aria-describedby="' . $id . '-hint"' : '') . '>';
    return $h . ($hint ? '<p class="hint" id="' . $id . '-hint">' . $hint . '</p>' : '') . '</div>';
};
$labelOf = static fn(string $def): string => explode('|', $def)[0];
$isEn = ($lang ?? 'ro') === 'en';
$q = $isEn ? '?limba=en' : '';
?>
<div class="adm-head">
  <div><h1>Prima pagină</h1>
  <p>Fiecare secțiune poate fi editată sau ascunsă. Modificările rămân în ciornă până apeși „Publică”.</p></div>
  <div class="actions">
    <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/acasa/previzualizare' . $q)) ?>" target="_blank" rel="noopener">Previzualizează <?= $hasDraft ? 'ciorna' : '' ?></a>
  </div>
</div>
<nav class="lang-tabs" aria-label="Limba conținutului">
  <a href="<?= e(url('/admin/acasa')) ?>"<?= $isEn ? '' : ' aria-current="page"' ?>>Română</a>
  <a href="<?= e(url('/admin/acasa?limba=en')) ?>"<?= $isEn ? ' aria-current="page"' : '' ?>>English
    <?php if (!$hasEn): ?><span class="chip">netradusă</span><?php elseif ($enReview && $isEn): ?><span class="chip chip--warn">de verificat</span><?php endif; ?>
  </a>
</nav>
<?php if ($isEn): ?><div class="alert alert--warn"><?= $hasEn ? 'Editezi prima pagină în engleză (adresa /en/). Secțiunile se afișează sau se ascund separat față de varianta în română.' : 'Prima pagină nu are încă text în engleză; câmpurile pornesc de la textul în română. Până la publicare, varianta în engleză a site-ului afișează textul românesc.' ?><?= $enReview ? ' Traducerea trebuie verificată: după ce o citești, bifează „Traducerea a fost verificată” și publică.' : '' ?></div><?php endif; ?>
<?php if ($hasDraft): ?><div class="adm-flash adm-flash--warn">Există o ciornă nepublicată. Vizitatorii văd în continuare versiunea publicată.</div><?php endif; ?>
<?= Form::errorSummary($errors) ?>

<div class="cnt-layout">
<form id="home-form" class="cnt-main" method="post" action="<?= e(url('/admin/acasa' . $q)) ?>" data-dirty>
  <?= csrf_field() ?>
  <button class="sr-only" type="submit" name="do" value="save" tabindex="-1" aria-hidden="true">Salvează ciorna</button>
  <?php foreach ($schema as $key => [$title, $fields, $lists]): $sec = $home[$key] ?? []; $toggle = $key !== 'hero' && $key !== 'final'; ?>
  <details class="adm-card cnt-sec" id="sec-<?= e($key) ?>"<?= $key === 'hero' || isset($errors[$key]) || array_filter(array_keys($errors), static fn($k) => str_starts_with($k, $key . '-')) ? ' open' : '' ?>>
    <summary>
      <span class="cnt-sec-title"><?= e($title) ?></span>
      <?php if ($toggle): ?><span class="chip <?= !empty($sec['enabled']) ? 'chip--ok' : '' ?>"><?= !empty($sec['enabled']) ? 'Afișată' : 'Ascunsă' ?></span><?php endif; ?>
    </summary>
    <div class="cnt-sec-body">
      <?php if ($toggle): ?>
        <?= Form::check('h[' . $key . '][enabled]', 'Afișează secțiunea pe prima pagină', !empty($sec['enabled']), [], ['id' => 'f-' . $key . '-enabled']) ?>
      <?php endif; ?>
      <?php if ($key === 'proof'): ?>
        <div class="note note--warn">Publică doar citate reale, cu acordul scris al persoanei citate. Secțiunea rămâne ascunsă dacă nu există cel puțin un citat complet.</div>
        <?php if ($err('proof')): ?><p class="err" id="f-proof"><?= e($err('proof')) ?></p><?php endif; ?>
      <?php endif; ?>
      <div class="form-grid">
      <?php foreach ($fields as $f => $def): $id = 'f-' . $key . '-' . $f; ?>
        <div class="<?= str_contains($def, '|area') || str_contains($def, '|lines') ? 'span-2' : '' ?>">
          <?= $field('h[' . $key . '][' . $f . ']', $labelOf($def), (string) ($sec[$f] ?? ''), $def, $id) ?>
          <?php if ($err($key . '-' . $f)): ?><p class="err"><?= e($err($key . '-' . $f)) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
      <?php foreach ($lists as $lk => [$llabel, $lfields, $limit]): $items = $sec[$lk] ?? [];
        if ($limit !== 'fixed') { $items[] = array_fill_keys(array_keys($lfields), ''); } ?>
        <h3><?= e($llabel) ?></h3>
        <?php if ($limit === 'fixed'): ?><p class="hint">Cele patru alegeri (secțiunea Reflecție) corespund razelor aurii ale simbolului și primului pas din Radar, de aceea numărul lor este fix.</p><?php endif; ?>
        <ol class="cnt-items">
        <?php foreach ($items as $i => $it): $new = $limit !== 'fixed' && $i === count($items) - 1; ?>
          <li class="cnt-item<?= $new ? ' cnt-item--new' : '' ?>">
            <?php if ($new): ?><p class="lbl">Adaugă <?= $lk === 'choices' ? 'o alegere' : 'un element nou' ?> <span class="muted">(completează și salvează)</span></p><?php endif; ?>
            <?php if ($limit === 'fixed'): ?><p class="small muted">Cheie: <span class="mono"><?= e($it['key'] ?? '') ?></span></p><?php endif; ?>
            <div class="form-grid">
            <?php foreach ($lfields as $f => $def): ?>
              <div class="<?= str_contains($def, '|area') ? 'span-2' : '' ?>"><?= $field('h[' . $key . '][' . $lk . '][' . $i . '][' . $f . ']', $labelOf($def), (string) ($it[$f] ?? ''), $def, 'f-' . $key . '-' . $lk . '-' . $i . '-' . $f) ?></div>
            <?php endforeach; ?>
            </div>
            <?php if ($err($key . '-' . $lk . '-' . $i)): ?><p class="err" id="f-<?= e($key . '-' . $lk . '-' . $i) ?>"><?= e($err($key . '-' . $lk . '-' . $i)) ?></p><?php endif; ?>
            <?php if ($limit !== 'fixed' && !$new): ?>
              <label class="check"><input type="checkbox" name="h[<?= e($key) ?>][<?= e($lk) ?>][<?= $i ?>][_del]" value="1"><span>Elimină la salvare</span></label>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
        </ol>
        <?php if ($limit !== 'fixed'): ?><p class="hint">Maximum <?= (int) $limit ?> elemente. Salvează ciorna ca să apară un rând nou gol.</p><?php endif; ?>
      <?php endforeach; ?>
      <?php if ($key === 'proof'): ?>
        <label class="check"><input type="checkbox" name="proof_consent" value="1"><span>Confirm că testimonialele sunt reale și că am acordul scris al persoanelor citate.</span></label>
      <?php endif; ?>
      <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" name="open" value="<?= e($key) ?>">Salvează ciorna</button>
    </div>
  </details>
  <?php endforeach; ?>
  <?php if ($isEn): ?>
  <section class="adm-card">
    <h2>Verificarea traducerii</h2>
    <?= Form::check('reviewed', 'Traducerea a fost verificată', $hasEn && !$enReview) ?>
  </section>
  <?php endif; ?>
  <div class="sticky-actions">
    <button class="adm-btn adm-btn--ghost" type="submit" name="do" value="save">Salvează ciorna</button>
    <button class="adm-btn adm-btn--gold" type="submit" name="do" value="publish"><?= $isEn ? 'Publică prima pagină în engleză' : 'Publică prima pagină' ?></button>
  </div>
</form>
<aside class="cnt-side">
  <section class="adm-card">
    <h2>Stare</h2>
    <p><?= $hasDraft ? '<span class="chip chip--warn">Ciornă nepublicată</span>' : '<span class="chip chip--ok">Fără modificări nepublicate</span>' ?></p>
    <div class="cnt-side-actions">
      <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/acasa/previzualizare' . $q)) ?>" target="_blank" rel="noopener">Previzualizează</a>
      <?php if ($hasDraft): ?>
      <form method="post"><?= csrf_field() ?><button class="adm-btn adm-btn--danger" type="submit" name="do" value="discard" data-confirm="Ciorna se pierde; prima pagină rămâne cum este publicată acum.">Anulează ciorna</button></form>
      <?php endif; ?>
    </div>
    <p class="hint">Serviciile, programele și articolele afișate pe prima pagină vin automat din paginile publicate.</p>
  </section>
  <section class="adm-card">
    <h2>Versiuni publicate anterior</h2>
    <?php if (!$history): ?><p class="muted small">Istoricul apare după prima publicare din administrare.</p><?php else: ?>
    <ol class="timeline">
      <?php foreach ($history as $i => $h): ?>
        <li><time><?= e(fmt_dt($h['at'])) ?></time>Înlocuită de <?= e($h['by'] ?: '—') ?>
          <form method="post" class="cnt-inline"><?= csrf_field() ?><input type="hidden" name="h" value="<?= (int) $i ?>">
          <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" name="do" value="restore" data-confirm="Versiunea aleasă se încarcă în ciornă. O poți verifica înainte să o publici.">Încarcă în ciornă</button></form></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
</aside>
</div>
