<?php
defined('RADIANT') || exit;
use Radiant\View;
?>
<section class="section theme-ivory2 lab" aria-labelledby="lab-title">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Radiant Business Lab']) ?>
      <h2 id="lab-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
    </div>
    <?= View::partial('public/home/lab_tools', ['tools' => $s['tools'] ?? []]) ?>
    <div class="section-foot" data-reveal>
      <a class="btn btn--ghost" href="<?= e(url('/business-lab')) ?>"><?= e($s['cta'] ?? t('Explorează Radiant Business Lab')) ?> <span class="arr" aria-hidden="true"></span></a>
      <?php if (!empty($s['note'])): ?><p class="muted small-note"><?= e($s['note']) ?></p><?php endif; ?>
    </div>
  </div>
</section>
