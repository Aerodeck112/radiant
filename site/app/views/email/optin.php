<?php defined('RADIANT') || exit; ?>
<p><?= e(t('Am primit o cerere de abonare la materialele Radiant Advanced Consulting pentru această adresă.')) ?></p>
<p><?= e(t('Textul la care ai fost de acord:')) ?></p>
<blockquote style="margin:0 0 18px;padding:12px 16px;border-left:3px solid #c9a45c;background:#fbf7ee;"><?= e($text) ?></blockquote>
<p style="margin:0 0 20px;"><a href="<?= e($link) ?>" style="display:inline-block;background:#c9a45c;color:#0d0e10;text-decoration:none;padding:12px 18px;font-weight:bold;"><?= e(t('Confirm abonarea')) ?></a></p>
<p style="font-size:14px;color:#5d6068;"><?= e(t('Linkul este valabil {zile} zile. Dacă nu ai cerut tu abonarea, ignoră acest mesaj: fără confirmare nu primești nimic.', ['{zile}' => (int) $days])) ?></p>
