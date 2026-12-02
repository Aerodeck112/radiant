<?php defined('RADIANT') || exit; ?>
<div class="adm-head"><h1><?= e($title) ?></h1></div>
<div class="adm-card">
  <p><?= e($text) ?></p>
  <?php if (!empty($link)): ?><p><a class="adm-btn" href="<?= e(url($link[0])) ?>"><?= e($link[1]) ?></a></p><?php endif; ?>
</div>
