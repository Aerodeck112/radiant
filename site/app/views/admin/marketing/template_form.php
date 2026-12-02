<?php defined('RADIANT') || exit; use Radiant\Form; ?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/marketing/sabloane')) ?>">Șabloane</a></p><h1><?= !empty($values['id']) ? e($values['name']) : 'Șablon nou' ?></h1></div>
  <?php if (!empty($values['id'])): ?><div class="actions">
    <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/marketing/sabloane?previzualizare=' . $values['id'])) ?>" target="_blank" rel="noopener">Previzualizare</a>
    <a class="adm-btn" href="<?= e(url('/admin/marketing/campanii/nou?sablon=' . $values['id'])) ?>">Folosește în campanie</a></div><?php endif; ?>
</div>
<?= Form::errorSummary($errors) ?>
<form method="post" action="<?= e(url('/admin/marketing/sabloane')) ?>" data-dirty>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="template_id" value="<?= (int) ($values['id'] ?? 0) ?>">
  <section class="adm-card">
    <div class="form-grid">
      <?= Form::input('name', 'Nume intern', $values, $errors, ['required' => true, 'maxlength' => 120]) ?>
      <?= Form::input('subject', 'Subiect', $values, $errors, ['required' => true, 'maxlength' => 190]) ?>
      <div class="span-2"><?= Form::input('preheader', 'Text de previzualizare', $values, $errors, ['maxlength' => 190, 'hint' => 'Apare lângă subiect în lista de mesaje a destinatarului.']) ?></div>
    </div>
    <?= str_replace('<textarea ', '<textarea class="code" ', Form::textarea('body_html', 'Conținut (HTML simplu)', $values, $errors, ['required' => true, 'rows' => 16, 'maxlength' => 100000,
        'hint' => 'Paragrafe, titluri, liste, linkuri. Stilurile și scripturile sunt eliminate automat. Variabile: {{prenume}}, {{companie}}.'])) ?>
  </section>
  <div class="sticky-actions"><button class="adm-btn adm-btn--gold" type="submit">Salvează șablonul</button></div>
</form>
<?php if (!empty($values['id'])): ?>
<section class="adm-card"><h2>Ștergere</h2>
  <form method="post" action="<?= e(url('/admin/marketing/sabloane')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="template_id" value="<?= (int) $values['id'] ?>">
  <button class="adm-btn adm-btn--danger" type="submit" data-confirm="Șablonul va fi șters. Campaniile existente rămân neschimbate.">Șterge șablonul</button></form>
</section>
<?php endif; ?>
