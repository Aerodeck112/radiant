<?php
defined('RADIANT') || exit;
$light = $light ?? false;
// compact: doar prima frază din descriere, fără livrabil (prima pagină)
$compact = !empty($compact);
?>
<ol class="steps<?= $light ? ' steps--light' : '' ?>" data-steps>
  <?php foreach ($items as $i => $it): ?>
  <li class="step" data-reveal>
    <span class="step-k"><?= sprintf('%02d', $i + 1) ?><?php if (!empty($it['en']) && $it['en'] !== $it['title']): ?> · <span lang="en"><?= e($it['en']) ?></span><?php elseif (empty($it['en'])): ?> · <?= e(t('Pasul {n}', ['{n}' => $i + 1])) ?><?php endif; ?></span>
    <h3><?= e($it['title']) ?></h3>
    <?php $txt = (string) ($it['text'] ?? ''); if ($compact && preg_match('~^(.+?[.!?])(\s|$)~u', $txt, $m)) { $txt = $m[1]; } ?>
    <?php if ($txt !== ''): ?><p><?= e($txt) ?></p><?php endif; ?>
    <?php if (!$compact && !empty($it['deliverable'])): ?><p class="deliverable"><?= e($it['deliverable']) ?></p><?php endif; ?>
  </li>
  <?php endforeach; ?>
</ol>
