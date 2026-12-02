<?php
defined('RADIANT') || exit;
$light = $light ?? false;
?>
<ol class="steps<?= $light ? ' steps--light' : '' ?>" data-steps>
  <?php foreach ($items as $i => $it): ?>
  <li class="step" data-reveal>
    <span class="step-k">Pasul <?= $i + 1 ?></span>
    <h3><?= e($it['title']) ?></h3>
    <?php if (!empty($it['text'])): ?><p><?= e($it['text']) ?></p><?php endif; ?>
    <?php if (!empty($it['deliverable'])): ?><p class="deliverable"><?= e($it['deliverable']) ?></p><?php endif; ?>
  </li>
  <?php endforeach; ?>
</ol>
