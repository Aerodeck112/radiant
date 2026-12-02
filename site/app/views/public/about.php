<?php
defined('RADIANT') || exit;
use Radiant\Content\Media;
use Radiant\Content\Site;
use Radiant\View;
$c = $p['c'];
$bioOn = !empty($about['bio_enabled']) && trim((string) ($about['bio'] ?? '')) !== '';
$photo = !empty($about['photo_enabled']) && !empty($about['photo_media_id']) ? Media::find((int) $about['photo_media_id']) : null;
$lines = static fn(string $t, string $fallback): string => $t !== ''
    ? implode(' ', array_map(static fn($x) => '<span class="line">' . e(trim($x)) . '</span>', explode('|', $t)))
    : e($fallback);
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="Fir de navigare"><ol><li><a href="<?= e(url('/')) ?>">Acasă</a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <h1><?= $lines((string) ($c['title_lines'] ?? ''), $c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<?php if ($bioOn || $photo): ?>
<section class="section theme-ivory" aria-labelledby="bio-title">
  <div class="wrap split">
    <div>
      <?php if ($photo): ?>
        <img src="<?= e(Media::url($photo, 960)) ?>" srcset="<?= e(Media::srcset($photo)) ?>" sizes="(min-width: 900px) 40vw, 100vw" alt="<?= e($photo['alt'] ?: Site::representative()) ?>" width="<?= (int) $photo['width'] ?>" height="<?= (int) $photo['height'] ?>" loading="lazy">
      <?php else: ?>
        <?= View::partial('partials/symbol', ['variant' => 'light']) ?>
      <?php endif; ?>
    </div>
    <div>
      <p class="eyebrow"><?= e(Site::representative()) ?></p>
      <h2 id="bio-title"><?= e($about['bio_title'] ?? 'Cine lucrează cu tine') ?></h2>
      <?php if ($bioOn): ?><div class="prose"><?= \Radiant\Security\Sanitizer::html((string) $about['bio']) ?></div><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<section class="section theme-ivory">
  <div class="wrap">
    <?= View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?>
  </div>
</section>
