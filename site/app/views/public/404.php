<?php defined('RADIANT') || exit; ?>
<section class="section theme-dark error-page">
  <div class="wrap">
    <p class="eyebrow"><?= e(t('Eroare 404')) ?></p>
    <h1><span class="line"><?= e(t('Pagina aceasta')) ?></span> <span class="line"><?= e(t('nu există sau a fost mutată.')) ?></span></h1>
    <p class="lead"><?= e(t('Poate te ajută unul dintre locurile de mai jos.')) ?></p>
    <div class="btn-row">
      <a class="btn btn--gold" href="<?= e(url('/')) ?>"><?= e(t('Pagina principală')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/consultanta')) ?>"><?= e(t('Consultanță')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/radar')) ?>"><?= e(t('Radarul Radiant')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e(t('Contact')) ?></a>
    </div>
  </div>
</section>
