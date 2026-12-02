<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form; ?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/marketing')) ?>">E-mail marketing</a></p><h1>Campanie nouă</h1>
  <p>Se salvează ca ciornă. Apoi verifici previzualizarea, trimiți un test și alegi când pleacă.</p></div>
  <?php if ($templates): ?><form class="actions" method="get"><label class="sr-only" for="f-sablon">Pornește de la un șablon</label>
    <select id="f-sablon" name="sablon"><option value="">Pornește de la un șablon…</option><?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
    <button class="adm-btn adm-btn--ghost" type="submit">Încarcă</button></form><?php endif; ?>
</div>
<?= Form::errorSummary($errors) ?>
<form method="post" action="<?= e(url('/admin/marketing/campanii/nou')) ?>" data-campaign-form data-count-url="<?= e(url('/admin/marketing/campanii/nou?numara=1')) ?>" data-dirty>
  <?= csrf_field() ?>
  <?= View::partial('admin/marketing/_campaign_fields', ['values' => $values, 'errors' => $errors, 'lists' => $lists, 'segments' => $segments, 'count' => $count]) ?>
  <div class="sticky-actions"><a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/marketing')) ?>">Renunță</a><button class="adm-btn adm-btn--gold" type="submit">Salvează ciorna</button></div>
</form>
