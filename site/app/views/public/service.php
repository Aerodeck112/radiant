<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\Content\Site;
use Radiant\View;
$c = $p['c'];
$lines = static fn(string $t, string $fallback): string => $t !== ''
    ? title_lines($t)
    : e($fallback);
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li><a href="<?= e(url('/consultanta')) ?>"><?= e(t('Consultanță')) ?></a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <p class="eyebrow"><?php if (!empty($c['meta']['en'])): ?><span lang="en"><?= e($c['meta']['en']) ?></span><?php else: ?><?= e(t('Domeniu de consultanță')) ?><?php endif; ?></p>
    <h1><?= $lines((string) ($c['title_lines'] ?? ''), $c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
    <div class="btn-row">
      <a class="btn btn--gold" href="<?= e(url('/solicita-oferta?serviciu=' . $p['slug'])) ?>"><?= e(t('Solicită o ofertă')) ?> <span class="arr" aria-hidden="true"></span></a>
      <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e(t('Discută cu {nume}', ['{nume}' => Site::firstName()])) ?></a>
    </div>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap">
    <?= View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?>
  </div>
</section>
<?php $others = array_values(array_filter($others, static fn($o) => (int) $o['id'] !== (int) $p['id'])); if ($others): ?>
<section class="section section--tight theme-ivory2" aria-labelledby="alte">
  <div class="wrap">
    <h2 id="alte" class="h3"><?= e(t('Alte domenii de consultanță')) ?></h2>
    <ul class="svc-list">
      <?php foreach ($others as $o): ?>
      <li><a class="svc-link" href="<?= e(url(Pages::path($o))) ?>"><div><?php if (!empty($o['c']['meta']['en'])): ?><span class="svc-num" lang="en"><?= e($o['c']['meta']['en']) ?></span><?php endif; ?><h3><?= e($o['c']['title']) ?></h3></div><p><?= e($o['c']['excerpt']) ?></p><span class="go" aria-hidden="true"></span></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
