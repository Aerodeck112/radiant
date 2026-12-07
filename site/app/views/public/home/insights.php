<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\View;
?>
<section class="section theme-ivory2 insights" aria-labelledby="ins-title">
  <div class="wrap split">
    <div data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Radiant Insights']) ?>
      <h2 id="ins-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/perspective')) ?>"><?= e($s['cta'] ?? t('Descoperă perspectiva Radiant')) ?> <span class="arr" aria-hidden="true"></span></a>
    </div>
    <ul class="articles">
      <?php foreach ($articles as $a): ?>
      <li class="article-item" data-reveal>
        <p class="meta"><?= e($a['c']['meta']['category'] ?? t('Perspectivă')) ?> · <?= Pages::readingMinutes($a['c']) ?> <?= e(t('min de citit')) ?></p>
        <a href="<?= e(url(Pages::path($a))) ?>"><h3><?= e($a['c']['title']) ?></h3></a>
        <p class="muted"><?= e($a['c']['excerpt']) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
