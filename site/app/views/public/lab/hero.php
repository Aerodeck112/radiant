<?php
/** Antetul paginilor instrumentelor Business Lab. Primește: name (denumirea în engleză), title (rânduri separate cu |), lead, facts [[valoare, etichetă]]. */
defined('RADIANT') || exit;
?>
<section class="page-hero theme-dark lab-hero" aria-labelledby="lab-title">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li><a href="<?= e(url('/business-lab')) ?>">Business Lab</a></li><li aria-current="page" lang="en"><?= e($name) ?></li></ol></nav>
    <p class="eyebrow" lang="en">Radiant Business Lab · <?= e($name) ?></p>
    <h1 id="lab-title"><?= title_lines($title) ?></h1>
    <p class="lead"><?= e($lead) ?></p>
    <?php if (!empty($facts)): ?>
    <ul class="dx-facts" role="list">
      <?php foreach ($facts as [$n, $l]): ?><li><strong><?= e((string) $n) ?></strong><span><?= e($l) ?></span></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>
