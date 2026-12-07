<?php
/** Cardurile instrumentelor Business Lab. Doar cele cu adresă sunt linkuri; celelalte apar „în dezvoltare”. */
defined('RADIANT') || exit;
$icons = ['radar', 'maturity', 'sim', 'bench'];
?>
<ul class="lab-tools">
  <?php foreach ($tools as $i => $t): $live = !empty($t['url']); $ic = $icons[$i % 4]; ?>
  <li class="lab-card<?= $live ? ' lab-card--live' : '' ?>" data-reveal>
    <svg class="lab-ic lab-ic--<?= $ic ?>" viewBox="0 0 64 64" aria-hidden="true">
      <?php if ($ic === 'radar'): ?>
        <circle cx="32" cy="32" r="26" pathLength="100"/><circle cx="32" cy="32" r="16" pathLength="100"/><circle cx="32" cy="32" r="6" pathLength="100"/>
        <g class="lab-sweep"><line x1="32" y1="32" x2="32" y2="6"/></g><circle class="lab-dot" cx="43" cy="21" r="2.6"/>
      <?php elseif ($ic === 'maturity'): ?>
        <path d="M8 54h48" pathLength="100"/><rect x="10" y="40" width="8" height="14" pathLength="100"/><rect x="22" y="32" width="8" height="22" pathLength="100"/><rect x="34" y="22" width="8" height="32" pathLength="100"/><rect x="46" y="10" width="8" height="44" pathLength="100"/>
      <?php elseif ($ic === 'sim'): ?>
        <path d="M10 18h44M10 32h44M10 46h44" pathLength="100"/><circle class="lab-knob" cx="22" cy="18" r="4"/><circle class="lab-knob lab-knob--2" cx="42" cy="32" r="4"/><circle class="lab-knob lab-knob--3" cx="28" cy="46" r="4"/>
      <?php else: ?>
        <path d="M8 54h48" pathLength="100"/><path d="M12 44l12-10 10 6 18-20" pathLength="100"/><path d="M12 48l12-6 10 2 18-10" class="lab-ref"/>
      <?php endif; ?>
    </svg>
    <h3 lang="en"><?php if ($live): ?><a href="<?= e(url($t['url'])) ?>"><?= e($t['name'] ?? '') ?></a><?php else: ?><?= e($t['name'] ?? '') ?><?php endif; ?></h3>
    <p><?= e($t['text'] ?? '') ?></p>
    <span class="lab-status"><?= e(t($live ? 'Disponibil acum' : 'În dezvoltare')) ?></span>
  </li>
  <?php endforeach; ?>
</ul>
