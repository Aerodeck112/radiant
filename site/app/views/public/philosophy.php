<?php
/** Filosofia Radiant: aceleași texte ca pe prima pagină (editate o singură dată), plus blocurile paginii. */
defined('RADIANT') || exit;
use Radiant\View;
$c = $p['c'];
$sec = static fn(string $k): array => ($home[$k] ?? []) + ['enabled' => false];
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <h1 lang="en"><?= title_lines((string) (($c['title_lines'] ?? '') ?: $c['title'])) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<?php
if (!empty($home['philosophy'])) { echo View::partial('public/home/philosophy', ['s' => $home['philosophy'], 'n' => '01', 'id' => 'doua-forte']); }
if (!empty($home['effect'])) { echo View::partial('public/home/effect', ['s' => $home['effect'], 'n' => '02']); }
if (!empty($home['difference'])) { echo View::partial('public/home/difference', ['s' => $home['difference'], 'n' => '03']); }
?>
<?php if ($c['blocks']): ?>
<section class="section theme-ivory">
  <div class="wrap"><?= View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?></div>
</section>
<?php endif; ?>
