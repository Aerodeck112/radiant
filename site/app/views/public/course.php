<?php
defined('RADIANT') || exit;
use Radiant\View;
$c = $p['c'];
$m = $c['meta'] ?? [];
$lines = static fn(string $t, string $fallback): string => $t !== ''
    ? title_lines($t)
    : e($fallback);
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li><a href="<?= e(url('/programe')) ?>"><?= e(t('Programe')) ?></a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <p class="eyebrow"><?= e(t('Program de vânzări')) ?></p>
    <h1><?= $lines((string) ($c['title_lines'] ?? ''), $c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
    <a class="btn btn--gold" href="#cerere-echipa"><?= e(t('Cere o ofertă pentru echipa ta')) ?> <span class="arr" aria-hidden="true"></span></a>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap">
    <div class="block-section">
      <div><span class="k"><?= e(t('Pe scurt')) ?></span><h2><?= e(t('Pentru cine și cum')) ?></h2></div>
      <div>
        <div class="facts">
          <?php if (!empty($m['audience'])): ?><div class="fact"><b><?= e(t('Pentru cine')) ?></b><?= e($m['audience']) ?></div><?php endif; ?>
          <?php if (!empty($m['format'])): ?><div class="fact"><b><?= e(t('Format')) ?></b><?= e($m['format']) ?></div><?php endif; ?>
          <?php if (!empty($m['group'])): ?><div class="fact"><b><?= e(t('Grup')) ?></b><?= e($m['group']) ?></div><?php endif; ?>
        </div>
        <?php if (!empty($m['situations']) && is_array($m['situations'])): ?>
          <h3><?= e(t('Situații exersate')) ?></h3>
          <ul class="prose">
            <?php foreach ($m['situations'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
    <?= View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?>
  </div>
</section>
<section class="section theme-ivory2" id="cerere-echipa" aria-labelledby="cerere-title">
  <div class="wrap split">
    <div>
      <p class="eyebrow"><?= e(t('Cerere pentru echipă')) ?></p>
      <h2 id="cerere-title"><?= e(t('Adaptăm programul la echipa ta')) ?></h2>
      <p class="lead"><?= e(t('Spune-ne câți oameni participă, ce vând și ce situații vrei să exersați. Revenim cu o propunere de format și calendar.')) ?></p>
    </div>
    <?= View::partial('public/forms/offer', ['course' => $p, 'values' => $form_values ?? [], 'errors' => $form_errors ?? []]) ?>
  </div>
</section>
