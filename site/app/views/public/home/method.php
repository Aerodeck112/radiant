<?php
defined('RADIANT') || exit;
use Radiant\View;
?>
<section class="section theme-dark method" aria-labelledby="met-title">
  <div class="wrap split">
    <div class="split-sticky" data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Radiant Methodology']) ?>
      <h2 id="met-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <?php if (!empty($s['motto'])): ?>
      <p class="motto"><span lang="en"><?= e($s['motto']) ?></span><?php if (!empty($s['motto_ro'])): ?><span class="motto-ro"><?= e($s['motto_ro']) ?></span><?php endif; ?></p>
      <?php endif; ?>
      <a class="btn btn--ghost" href="<?= e(url('/metodologie')) ?>"><?= e(t('Vezi metodologia')) ?> <span class="arr" aria-hidden="true"></span></a>
    </div>
    <?= View::partial('partials/steps', ['items' => $steps, 'light' => false, 'compact' => true]) ?>
  </div>
</section>
