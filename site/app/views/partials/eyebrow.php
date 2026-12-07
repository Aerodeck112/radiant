<?php
/** Supratitlu de secțiune: număr opțional („01 / ”) și denumirea în engleză (marcată lang="en"). */
defined('RADIANT') || exit;
$n = (string) ($n ?? '');
$text = (string) ($text ?? '');
$en = $en ?? true;
?>
<p class="eyebrow"><?php if ($n !== ''): ?><span class="eb-n"><?= e($n) ?></span><span class="eb-sep" aria-hidden="true">/</span><?php endif; ?><span<?= $en ? ' lang="en"' : '' ?>><?= e($text) ?></span></p>
