<?php
defined('RADIANT') || exit;
use Radiant\View;
$rings = array_values(array_filter(array_map('trim', explode('|', (string) ($s['rings'] ?? ''))), 'strlen'));
$id = $id ?? 'filosofie';
?>
<section class="section theme-ivory philosophy" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
  <div class="wrap split split--rings">
    <div data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Radiant Philosophy']) ?>
      <h2 id="<?= e($id) ?>-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <div class="forces">
        <div class="force">
          <h3 lang="en"><?= e($s['people_title'] ?? 'People.') ?></h3>
          <p><?= e($s['people_text'] ?? '') ?></p>
        </div>
        <div class="force">
          <h3 lang="en"><?= e($s['principles_title'] ?? 'Principles.') ?></h3>
          <p><?= e($s['principles_text'] ?? '') ?></p>
        </div>
      </div>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <?php if (!empty($s['closing'])): ?><p class="closing"><?= e($s['closing']) ?></p><?php endif; ?>
    </div>
    <figure class="rings" data-reveal>
      <svg viewBox="0 0 480 480" role="img" aria-labelledby="<?= e($id) ?>-rings">
        <title id="<?= e($id) ?>-rings"><?= e(t('Oamenii și principiile, în centru, radiază spre {lista}.', ['{lista}' => implode(', ', $rings)])) ?></title>
        <g class="rings-rays">
          <?php for ($a = 0; $a < 360; $a += 15): ?><line x1="240" y1="176" x2="240" y2="<?= $a % 45 === 0 ? 18 : 40 ?>" transform="rotate(<?= $a ?> 240 240)"/><?php endfor; ?>
        </g>
        <circle class="rings-wave" cx="240" cy="240" r="64"/>
        <circle class="rings-wave rings-wave--2" cx="240" cy="240" r="64"/>
        <?php foreach ($rings as $i => $label): $r = 92 + $i * 31; ?>
        <g class="ring ring-<?= $i ?>">
          <circle cx="240" cy="240" r="<?= $r ?>" pathLength="100"/>
          <rect x="<?= 240 - (mb_strlen($label) * 4.2 + 11) ?>" y="<?= 240 - $r - 11 ?>" width="<?= mb_strlen($label) * 8.4 + 22 ?>" height="22" rx="11"/>
          <text x="240" y="<?= 240 - $r + 1 ?>"><?= e($label) ?></text>
        </g>
        <?php endforeach; ?>
        <circle class="rings-core" cx="240" cy="240" r="64"/>
        <text class="rings-core-t" x="240" y="230" lang="en"><?= e(t('People')) ?></text>
        <text class="rings-core-amp" x="240" y="247">&amp;</text>
        <text class="rings-core-t" x="240" y="266" lang="en"><?= e(t('Principles')) ?></text>
      </svg>
    </figure>
  </div>
  <?php if (!empty($s['pillars'])): ?>
  <div class="wrap">
    <ol class="pillars" lang="en">
      <?php foreach ($s['pillars'] as $p): ?>
      <li data-reveal><span class="pillar-k"><?= e($p['label'] ?? '') ?></span><span class="pillar-v"><?= e($p['text'] ?? '') ?></span></li>
      <?php endforeach; ?>
    </ol>
  </div>
  <?php endif; ?>
</section>
