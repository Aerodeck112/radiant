<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
$c = $p['c'];
$lines = static fn(string $t, string $fallback): string => $t !== ''
    ? title_lines($t)
    : e($fallback);
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <h1><?= $lines((string) ($c['title_lines'] ?? ''), $c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap">
    <?php if (!$items): ?>
      <p class="lead"><?= e(t('Conținutul acestei secțiuni este în pregătire.')) ?></p>
    <?php elseif ($kind === 'article'): ?>
      <ul class="articles">
        <?php foreach ($items as $a): ?>
        <li class="article-item" data-reveal>
          <p class="meta"><?= e($a['c']['meta']['category'] ?? t('Perspectivă')) ?> · <?= Pages::readingMinutes($a['c']) ?> <?= e(t('min de citit')) ?></p>
          <a href="<?= e(url(Pages::path($a))) ?>"><h2 class="h3"><?= e($a['c']['title']) ?></h2></a>
          <p class="muted"><?= e($a['c']['excerpt'] ?: $a['c']['lead']) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <ul class="svc-list">
        <?php foreach ($items as $i => $it): ?>
        <li data-reveal>
          <a class="svc-link" href="<?= e(url(Pages::path($it))) ?>">
            <div><?php if ($kind === 'course'): ?><span class="svc-num"><?= e($it['c']['meta']['audience_short'] ?? 'Program') ?></span><?php else: ?><span class="svc-num"><?= sprintf('%02d', $i + 1) ?><?php if (!empty($it['c']['meta']['en'])): ?> · <span lang="en"><?= e($it['c']['meta']['en']) ?></span><?php endif; ?></span><?php endif; ?><h2 class="h3"><?= e($it['c']['title']) ?></h2></div>
            <p><?= e($it['c']['excerpt'] ?: $it['c']['lead']) ?></p>
            <span class="go" aria-hidden="true"></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?= \Radiant\View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?>
  </div>
</section>
