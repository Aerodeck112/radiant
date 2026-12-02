<?php defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\Form;
$prefix = Pages::prefix($type);
$names = ['page' => 'pagină simplă', 'service' => 'serviciu', 'course' => 'program sau curs', 'article' => 'articol', 'legal' => 'pagină juridică'];
?>
<div class="adm-head"><div>
  <p class="crumbs"><a href="<?= e(url('/admin/continut?tip=' . $type)) ?>"><?= e(Pages::TYPES[$type]) ?></a></p>
  <h1>Adaugă <?= e($names[$type]) ?></h1>
  <p>Începi cu titlul și adresa. Restul conținutului îl completezi în pasul următor; nimic nu apare pe site până nu publici.</p>
</div></div>
<section class="adm-card cnt-narrow">
  <?= Form::errorSummary($errors) ?>
  <form method="post" data-slug-form>
    <?= csrf_field() ?>
    <?= Form::input('title', 'Titlu', $values, $errors, ['required' => true, 'maxlength' => 200]) ?>
    <?= Form::input('slug', 'Adresa paginii', $values, $errors, ['maxlength' => 160, 'pattern' => '[a-z0-9]+(-[a-z0-9]+)*',
      'hint' => 'Se completează automat din titlu. Va apărea ca ' . $prefix . 'adresa-aleasa. Litere mici fără diacritice, cifre și cratime.']) ?>
    <div class="btn-row"><button class="adm-btn adm-btn--gold" type="submit">Creează ciorna</button>
      <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/continut?tip=' . $type)) ?>">Renunță</a></div>
  </form>
</section>
