<?php
defined('RADIANT') || exit;
use Radiant\View;
$c = $p['c'];
$lines = static fn(string $t, string $fallback): string => $t !== ''
    ? implode(' ', array_map(static fn($x) => '<span class="line">' . e(trim($x)) . '</span>', explode('|', $t)))
    : e($fallback);
$legal = $legal ?? false;
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="Fir de navigare"><ol><li><a href="<?= e(url('/')) ?>">Acasă</a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <h1><?= $lines((string) ($c['title_lines'] ?? ''), $c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap">
    <?php if ($legal && !(int) $p['validated']): ?>
      <p class="placeholder-note">Acest text este un model de lucru și urmează să fie validat înainte de publicarea finală a site-ului.</p>
    <?php endif; ?>
    <?php if ($legal && $p['slug'] === 'date-societate'): ?>
      <?= View::partial('partials/company_facts', []) ?>
    <?php endif; ?>
    <?= View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?>
    <?php if ($legal): ?><p class="meta">Ultima actualizare: <?= e(fmt_dt($p['updated_at'], 'd.m.Y')) ?></p><?php endif; ?>
  </div>
</section>
