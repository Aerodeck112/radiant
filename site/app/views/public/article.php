<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\View;
$c = $p['c'];
?>
<article>
<section class="page-hero theme-dark">
  <div class="wrap wrap--narrow">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li><a href="<?= e(url('/perspective')) ?>"><?= e(t('Perspective')) ?></a></li><li aria-current="page"><?= e(str_limit($c['title'], 40)) ?></li></ol></nav>
    <p class="eyebrow"><?= e($c['meta']['category'] ?? t('Resursă')) ?></p>
    <h1><?= e($c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
    <p class="muted small"><?= $p['published_at'] ? 'Publicat pe ' . e(fmt_dt($p['published_at'], 'd.m.Y')) . ' · ' : '' ?><?= Pages::readingMinutes($c) ?> <?= e(t('min de citit')) ?></p>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap wrap--narrow">
    <?php foreach ($c['blocks'] as $b): ?>
      <?php if ($b['type'] === 'section'): ?>
        <div class="prose" data-reveal>
          <?php if (!empty($b['heading'])): ?><h2><?= e($b['heading']) ?></h2><?php endif; ?>
          <?= \Radiant\Security\Sanitizer::html((string) $b['html']) ?>
        </div>
      <?php else: ?>
        <?= View::partial('partials/blocks', ['blocks' => [$b], 'light' => true]) ?>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
</article>
<?php $more = array_values(array_filter($more, static fn($o) => (int) $o['id'] !== (int) $p['id'])); if ($more): ?>
<section class="section section--tight theme-ivory2" aria-labelledby="more-title">
  <div class="wrap wrap--narrow">
    <h2 id="more-title" class="h3"><?= e(t('Citește și')) ?></h2>
    <ul class="articles">
      <?php foreach (array_slice($more, 0, 3) as $a): ?>
      <li class="article-item"><a href="<?= e(url(Pages::path($a))) ?>"><h3><?= e($a['c']['title']) ?></h3></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
