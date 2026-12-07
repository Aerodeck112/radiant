<?php
defined('RADIANT') || exit;
use Radiant\Crm\Contacts;
use Radiant\Form;
use Radiant\Security\FormGuard;
$c = $p['c'] ?? ['title' => 'Materiale prin e-mail', 'lead' => ''];
$interests = array_intersect_key(Contacts::INTERESTS, array_flip(['coaching', 'echipa', 'sisteme', 'performanta', 'vanzari_org', 'curs_vanzari']));
$sel = (array) ($values['interests'] ?? []);
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <h1><?= e($c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap wrap--narrow">
    <div class="form-panel">
      <?php if ($done): ?>
        <div class="alert alert--ok" role="status" tabindex="-1" data-focus><strong><?= e(t('Mai ai un singur pas.')) ?></strong> <?= e(t('Ți-am trimis un e-mail de confirmare. Abonarea devine activă doar după ce apeși butonul din mesaj.')) ?></div>
      <?php else: ?>
      <?php if ($global !== ''): ?><div class="alert alert--err" role="alert"><?= e(t($global)) ?></div><?php endif; ?>
      <?= Form::errorSummary($errors) ?>
      <form class="form" method="post" action="<?= e(url('/abonare')) ?>" novalidate data-validate>
        <?= FormGuard::fields('newsletter') ?>
        <?= Form::input('name', 'Prenumele tău', $values, $errors, ['autocomplete' => 'given-name', 'maxlength' => 160]) ?>
        <?= Form::input('email', 'E-mail', $values, $errors, ['required' => true, 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 190]) ?>
        <fieldset class="plain field">
          <legend><?= e(t('Ce te interesează?')) ?> <span class="muted"><?= e(t('(opțional)')) ?></span></legend>
          <?php foreach ($interests as $k => $l): ?>
            <label class="check" for="i-<?= e($k) ?>"><input type="checkbox" id="i-<?= e($k) ?>" name="interests[]" value="<?= e($k) ?>"<?= in_array($k, $sel, true) ? ' checked' : '' ?>><span><?= e(t($l)) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?= Form::check('consent', $consentText, false, $errors) ?>
        <p class="form-note"><?= e(t('Îți trimitem un e-mail de confirmare. Păstrăm dovada acordului (data, textul acceptat). Detalii în')) ?> <a href="<?= e(url('/confidentialitate')) ?>"><?= e(t('politica de confidențialitate')) ?></a>.</p>
        <div><button class="btn btn--gold" type="submit"><?= e(t('Abonează-mă')) ?></button></div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>
