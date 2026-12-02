<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form; use Radiant\Marketing\Campaigns;
$rules = $values['rules'];
$checks = static function (string $key, array $options) use ($rules): string {
    if (!$options) { return '<p class="small muted">Nu există încă valori.</p>'; }
    $cur = array_map('strval', (array) ($rules[$key] ?? []));
    $h = '<div class="check-grid">';
    foreach ($options as $v => $l) {
        $id = 'r-' . $key . '-' . preg_replace('~[^a-z0-9]~i', '', (string) $v);
        $h .= '<label class="check" for="' . e($id) . '"><input type="checkbox" id="' . e($id) . '" name="' . e($key) . '[]" value="' . e((string) $v) . '"' . (in_array((string) $v, $cur, true) ? ' checked' : '') . '><span>' . e($l) . '</span></label>';
    }
    return $h . '</div>';
};
?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/marketing/segmente')) ?>">Segmente</a></p><h1><?= $values['id'] ? e($values['name']) : 'Segment nou' ?></h1>
  <p>Un contact intră în segment dacă îndeplinește toate grupurile de reguli bifate (în cadrul unui grup ajunge o singură valoare).</p></div>
</div>
<?= Form::errorSummary($errors) ?>
<form method="post" action="<?= e(url('/admin/marketing/segmente')) ?>" data-segment-form data-count-url="<?= e(url('/admin/marketing/segmente?numara=1')) ?>">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="segment_id" value="<?= (int) $values['id'] ?>">
  <div class="adm-grid adm-grid--side">
    <div>
      <section class="adm-card"><?= Form::input('name', 'Nume segment', $values, $errors, ['required' => true, 'maxlength' => 120]) ?></section>
      <section class="adm-card"><h2>Reguli</h2><?php if (!empty($errors['rules'])): ?><p class="err" id="f-rules"><?= e($errors['rules']) ?></p><?php endif; ?>
        <fieldset><legend><?= e(Campaigns::RULES['interests']) ?></legend><?= $checks('interests', $opts['interests']) ?></fieldset>
        <fieldset><legend><?= e(Campaigns::RULES['company_sizes']) ?></legend><?= $checks('company_sizes', $opts['company_sizes']) ?></fieldset>
        <fieldset><legend><?= e(Campaigns::RULES['industries']) ?></legend>
          <?= Form::input('industries', 'Domeniul conține', ['industries' => implode(', ', (array) ($rules['industries'] ?? []))], [], ['maxlength' => 500, 'hint' => 'Mai multe valori separate prin virgulă, de exemplu: construcții, distribuție.']) ?></fieldset>
        <fieldset><legend><?= e(Campaigns::RULES['stages']) ?></legend><?= $checks('stages', $opts['stages']) ?></fieldset>
        <fieldset><legend><?= e(Campaigns::RULES['request_types']) ?></legend><?= $checks('request_types', $opts['request_types']) ?></fieldset>
        <fieldset><legend><?= e(Campaigns::RULES['sources']) ?></legend><?= $checks('sources', $opts['sources']) ?></fieldset>
        <fieldset><legend><?= e(Campaigns::RULES['lists']) ?></legend><?= $checks('lists', $opts['lists']) ?></fieldset>
      </section>
    </div>
    <aside>
      <section class="adm-card adm-card--dark count-card" aria-live="polite">
        <p class="small">Pot primi campanii acum</p>
        <p class="big-count" data-seg-count><?= $count === null ? '—' : (int) $count ?></p>
        <p class="small" data-seg-note><?= $count === null ? 'Bifează cel puțin o regulă.' : (int) $matching . ' contacte corespund regulilor; doar abonații confirmați sunt numărați.' ?></p>
      </section>
      <div class="btn-row"><button class="adm-btn adm-btn--gold" type="submit">Salvează segmentul</button>
        <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/marketing/segmente')) ?>">Renunță</a></div>
    </aside>
  </div>
</form>
<?php if ($values['id']): ?>
<section class="adm-card"><h2>Ștergere</h2>
  <form method="post" action="<?= e(url('/admin/marketing/segmente')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="segment_id" value="<?= (int) $values['id'] ?>">
    <button class="adm-btn adm-btn--danger" type="submit" data-confirm="Segmentul va fi șters. Contactele nu sunt afectate.">Șterge segmentul</button></form>
</section>
<?php endif; ?>
