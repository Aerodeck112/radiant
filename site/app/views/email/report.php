<?php
defined('RADIANT') || exit;
use Radiant\Content\Site;
$r = $result;
$f = $r['finance'];
$box = 'margin:0 0 18px;padding:16px 18px;border-left:3px solid #c9a45c;background:#fbf7ee;';
$h = 'margin:0 0 6px;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#7a5a1c;font-weight:bold;';
$omit = [t('Prefer să omit'), 'Prefer să omit', 'Prefer not to say'];
$hasFinance = !in_array($f['revenue_label'], $omit, true) || !in_array($f['profit_label'], $omit, true) || !in_array($f['employees_label'], $omit, true);
?>
<p style="margin:0 0 18px;"><?= e(t('Mai jos este rezultatul diagnosticului completat pe {data}. Este gândit ca punct de plecare pentru o verificare concretă în firma ta.', ['{data}' => fmt_dt($created ?? now_utc(), 'd.m.Y')])) ?></p>
<?php if (($r['first_choice_note'] ?? '') !== '' || ($r['scope_note'] ?? '') !== ''): ?>
<p style="margin:0 0 18px;color:#5d6068;"><?= e(trim($r['first_choice_note'] . ' ' . $r['scope_note'])) ?></p>
<?php endif; ?>
<div style="<?= $box ?>"><p style="<?= $h ?>"><?= e(t('Observație')) ?></p><p style="margin:0;font-family:Georgia,serif;font-size:19px;line-height:1.45;"><?= e($r['primary']['observation']) ?></p></div>
<div style="<?= $box ?>"><p style="<?= $h ?>"><?= e(t('Prioritate de verificat')) ?><?= ($r['primary']['area_label'] ?? '') !== '' ? ' · ' . e($r['primary']['area_label']) : '' ?></p><p style="margin:0;"><?= e($r['primary']['check']) ?></p></div>
<div style="<?= $box ?>"><p style="<?= $h ?>"><?= e(t('Acțiune pentru următoarele 7 zile')) ?></p><p style="margin:0;"><?= e($r['primary']['action']) ?></p></div>
<?php if (($r['unknown_note'] ?? '') !== ''): ?><p style="margin:0 0 18px;"><?= e($r['unknown_note']) ?></p><?php endif; ?>
<h2 style="font-family:Georgia,serif;font-weight:normal;font-size:20px;margin:24px 0 10px;"><?= e(t('Profilul răspunsurilor')) ?></h2>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;">
<?php foreach ($r['areas'] as $a): $w = $a['level'] === null ? 0 : (int) round($a['level'] / 3 * 100); ?>
<tr><td style="padding:6px 0 2px;"><?= e($a['label']) ?></td><td align="right" style="padding:6px 0 2px;color:#5d6068;"><?= $a['level'] === null ? e(t('fără răspuns')) : fmt_num($a['level'], 1) . ' / 3' ?></td></tr>
<tr><td colspan="2" style="padding:0 0 4px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="height:6px;background:#c9a45c;width:<?= $w ?>%;"></td><td style="height:6px;background:#ece6d8;"></td></tr></table></td></tr>
<tr><td colspan="2" style="padding:0 0 8px;font-size:13px;color:#5d6068;"><?= e($a['level_label']) ?></td></tr>
<?php endforeach; ?>
</table>
<p style="font-size:13px;color:#5d6068;"><?= e(t('Nivelurile (0–3) descriu cât de organizată și verificată este fiecare practică, după răspunsurile tale. Nu sunt un scor de performanță.')) ?></p>
<?php if ($hasFinance): ?>
<h2 style="font-family:Georgia,serif;font-weight:normal;font-size:20px;margin:24px 0 10px;"><?= e(t('Indicatori financiari ({an}, {moneda})', ['{an}' => (int) $f['year'], '{moneda}' => $f['currency']])) ?></h2>
<ul style="padding-left:18px;margin:0 0 12px;"><li style="margin-bottom:6px;"><?= e($f['margin']['text']) ?></li><li><?= e($f['revenue_per_employee']['text']) ?></li></ul>
<p style="font-size:13px;color:#5d6068;"><?= e(t('Calculele folosesc doar cifrele introduse de tine și nu sunt comparate cu alte firme.')) ?></p>
<?php endif; ?>
<h2 style="font-family:Georgia,serif;font-weight:normal;font-size:20px;margin:24px 0 10px;"><?= e(t('Răspunsurile tale')) ?></h2>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
<?php foreach ($r['summary'] as $s): ?>
<tr><td style="padding:8px 0;border-bottom:1px solid #ece6d8;"><span style="color:#5d6068;"><?= e($s['question']) ?></span><br><strong><?= e($s['answer']) ?></strong></td></tr>
<?php endforeach; ?>
</table>
<p style="margin:24px 0 8px;"><?= e(t('Dacă vrei să discutăm rezultatul, răspunde la acest e-mail sau scrie-ne din pagina de contact. {nume} îl va avea în față, ca să nu fie nevoie să repeți răspunsurile.', ['{nume}' => Site::firstName()])) ?></p>
<p style="margin:0 0 8px;"><a href="<?= e(url('/contact', true)) ?>" style="display:inline-block;background:#c9a45c;color:#0d0e10;text-decoration:none;padding:12px 18px;font-weight:bold;"><?= e(t('Discută rezultatul')) ?></a></p>
