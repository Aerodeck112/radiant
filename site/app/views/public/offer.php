<?php
defined('RADIANT') || exit;
use Radiant\View;
$c = $p['c'] ?? ['title' => t('Solicită o ofertă'), 'lead' => '', 'blocks' => []];
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <h1><?= e($c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap split">
    <div>
      <?= View::partial('partials/blocks', ['blocks' => $c['blocks']]) ?>
    </div>
    <?= View::partial('public/forms/offer', ['values' => $values, 'errors' => $errors, 'global' => $global, 'sent' => $sent]) ?>
  </div>
</section>
