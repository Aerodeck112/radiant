<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\View;
?>
<section class="section theme-ivory consulting" aria-labelledby="cons-title">
  <div class="wrap split">
    <div class="split-sticky" data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Radiant Consulting']) ?>
      <h2 id="cons-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/consultanta')) ?>"><?= e($s['cta'] ?? t('Descoperă serviciile noastre')) ?> <span class="arr" aria-hidden="true"></span></a>
    </div>
    <ul class="svc-list svc-list--domains">
      <?php foreach ($services as $i => $svc): ?>
      <li data-reveal>
        <a class="svc-link" href="<?= e(url(Pages::path($svc))) ?>">
          <div><span class="svc-num"><?= sprintf('%02d', $i + 1) ?><?php if (!empty($svc['c']['meta']['en'])): ?> · <span lang="en"><?= e($svc['c']['meta']['en']) ?></span><?php endif; ?></span><h3><?= e($svc['c']['title']) ?></h3></div>
          <p><?= e($svc['c']['excerpt'] ?: $svc['c']['lead']) ?></p>
          <span class="go" aria-hidden="true"></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
