<?php
defined('RADIANT') || exit;
use Radiant\View;
$cycle = array_values(array_filter(array_map('trim', explode('|', (string) ($s['cycle'] ?? ''))), 'strlen'));
?>
<section class="section theme-graphite effect" aria-labelledby="efect-title">
  <div class="wrap split split--cycle">
    <div data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'The Radiant Effect']) ?>
      <h2 id="efect-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <?php if (!empty($s['after'])): ?><p class="muted"><?= e($s['after']) ?></p><?php endif; ?>
      <?php if (!empty($s['closing'])): ?><p class="closing"><?= e($s['closing']) ?></p><?php endif; ?>
    </div>
    <div class="cycle-wrap" data-reveal>
      <ol class="cycle" aria-label="<?= e(t('Ciclul transformării, care se reia de la capăt')) ?>">
        <?php foreach ($cycle as $i => $step): ?><li><span class="cycle-n"><?= sprintf('%02d', $i + 1) ?></span><?= e($step) ?></li><?php endforeach; ?>
      </ol>
      <span class="cycle-orbit" aria-hidden="true"></span>
      <span class="cycle-dot" aria-hidden="true"></span>
      <span class="cycle-center" aria-hidden="true" lang="en"><?= e(t('The Radiant')) ?><br><?= e(t('Effect')) ?></span>
    </div>
  </div>
</section>
