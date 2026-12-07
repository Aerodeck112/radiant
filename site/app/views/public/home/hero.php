<?php
defined('RADIANT') || exit;
use Radiant\View;
$h = $s;
$manifesto = array_values(array_filter(array_map('trim', explode('|', (string) ($h['manifesto'] ?? ''))), 'strlen'));
?>
<section class="hero hero--manifesto theme-dark" aria-labelledby="hero-title">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="eyebrow" lang="en"><?= e($h['eyebrow'] ?? '') ?></p>
      <h1 id="hero-title" class="manifesto" lang="en">
        <?php foreach ($manifesto as $i => $line): ?><span class="line mf-line"><?= e($line) ?></span> <?php endforeach; ?>
        <?php if (!empty($h['vision'])): ?><span class="line mf-line mf-vision"><?= e($h['vision']) ?></span><?php endif; ?>
      </h1>
      <p class="lead"><?= e($h['text'] ?? '') ?></p>
      <div class="hero-actions">
        <a class="btn btn--gold" href="<?= e(url('/business-lab')) ?>"><?= e($h['primary_label'] ?? t('Descoperă potențialul companiei tale')) ?> <span class="arr" aria-hidden="true"></span></a>
        <a class="btn btn--ghost" href="<?= e(url('/filosofie')) ?>"><?= e($h['secondary_label'] ?? t('Descoperă abordarea Radiant')) ?></a>
      </div>
      <div class="hero-mark" aria-hidden="true"><?= View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'symbol--anim symbol--tour']) ?></div>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <?= View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'symbol--anim symbol--hero symbol--tour']) ?>
      <?php if (!empty($h['visual_caption'])): ?><p class="symbol-caption"><?= e($h['visual_caption']) ?></p><?php endif; ?>
    </div>
  </div>
  <a class="hero-scroll" href="#filosofie"><span class="sr-only"><?= e(t('Mergi la')) ?> </span><?= e(t('Filosofia Radiant')) ?><span class="hero-scroll-line" aria-hidden="true"></span></a>
</section>
