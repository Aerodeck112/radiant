<?php
defined('RADIANT') || exit;
use Radiant\View;
?>
<section class="section theme-graphite difference" aria-labelledby="dif-title">
  <div class="wrap">
    <div class="section-head section-head--wide" data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'The Radiant Difference']) ?>
      <h2 id="dif-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
    </div>
    <div class="split">
      <ol class="diff-list">
        <?php foreach ($s['items'] ?? [] as $i => $it): ?>
        <li data-reveal><span class="diff-n"><?= sprintf('%02d', $i + 1) ?></span><h3 lang="en"><?= e($it['label'] ?? '') ?></h3><p><?= e($it['text'] ?? '') ?></p></li>
        <?php endforeach; ?>
      </ol>
      <div class="diagram" data-diagram data-state="hub">
        <?php if (!empty($s['diagram_title'])): ?><h3 class="diagram-title"><?= e($s['diagram_title']) ?></h3><?php endif; ?>
        <?php if (!empty($s['diagram_text'])): ?><p class="muted"><?= e($s['diagram_text']) ?></p><?php endif; ?>
        <div class="diagram-toggle" role="group" aria-label="<?= e(t('Alege situația afișată în diagramă')) ?>">
          <button type="button" aria-pressed="true" data-set="hub"><?= e($s['hub_label'] ?? 'Acum') ?></button>
          <button type="button" aria-pressed="false" data-set="flow"><?= e($s['flow_label'] ?? t('După')) ?></button>
        </div>
        <?= View::partial('partials/diagram', []) ?>
        <p class="diagram-caption" aria-live="polite" data-caption-hub="<?= e($s['hub_caption'] ?? '') ?>" data-caption-flow="<?= e($s['flow_caption'] ?? '') ?>"><?= e($s['hub_caption'] ?? '') ?></p>
      </div>
    </div>
  </div>
</section>
