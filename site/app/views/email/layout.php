<?php
defined('RADIANT') || exit;
// Layout e-mail: o coloană, stiluri inline, lizibil pe telefon. Singura imagine este logoul, de pe site-ul propriu
// (aceeași adresă pentru toți destinatarii, deci nu poate urmări deschiderile); dacă imaginile sunt blocate, apare textul alternativ.
$unsubscribe = $unsubscribe ?? null;
?><!DOCTYPE html>
<html lang="<?= e(\Radiant\Lang::tag()) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="x-apple-disable-message-reformatting">
<title><?= e($title) ?></title></head>
<body style="margin:0;padding:0;background:#f6f2e9;color:#17181b;font-family:Arial,Helvetica,sans-serif;">
<?php if (!empty($preheader)): ?><div style="display:none;max-height:0;overflow:hidden;opacity:0;"><?= e($preheader) ?></div><?php endif; ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f2e9;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #ddd5c2;">
<tr><td style="background:#ffffff;padding:22px 24px 18px;border-bottom:3px solid #c9a45c;">
  <img src="<?= e(url('/assets/img/logo-radiant-email.png', true)) ?>" width="200" height="66" alt="<?= e(t('Radiant Consulting')) ?>" style="display:block;border:0;width:200px;height:auto;font-family:Georgia,'Times New Roman',serif;font-size:22px;color:#14487a;">
</td></tr>
<tr><td style="padding:28px 24px 8px;">
  <h1 style="font-family:Georgia,'Times New Roman',serif;font-weight:normal;font-size:26px;line-height:1.25;margin:0 0 16px;color:#17181b;"><?= e($title) ?></h1>
  <div style="font-size:17px;line-height:1.6;color:#2a2c31;"><?= $content ?></div>
</td></tr>
<tr><td style="padding:20px 24px 26px;border-top:1px solid #ece6d8;font-size:13px;line-height:1.5;color:#5d6068;">
  <?= e($footer ?? '') ?>
  <?php if ($unsubscribe): ?><br><br><?= e(t('Primești acest mesaj pentru că ai confirmat abonarea la materialele noastre.')) ?> <a href="<?= e($unsubscribe) ?>" style="color:#7a5a1c;"><?= e(t('Dezabonează-te')) ?></a><?php endif; ?>
</td></tr>
</table>
</td></tr></table>
</body></html>
