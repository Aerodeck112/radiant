<?php
/**
 * Pagina de mentenanță (503). Două situații:
 *  - actualizare în curs (fișierul maintenance.flag, fără bază de date garantată): texte fixe;
 *  - mod de mentenanță pornit din administrare ($manual): texte din setări, în limba paginii.
 */
defined('RADIANT') || exit;
use Radiant\Lang;

$en = Lang::isEn();
$manual = !empty($manual);
if ($manual) {
    $s = $s ?? [];
    $title = $en && trim((string) ($s['title_en'] ?? '')) !== '' ? (string) $s['title_en'] : (string) ($s['title'] ?? '');
    $message = $en && trim((string) ($s['message_en'] ?? '')) !== '' ? (string) $s['message_en'] : (string) ($s['message'] ?? '');
    $eyebrow = $en ? 'Temporarily unavailable' : 'Temporar indisponibil';
} else {
    $title = $en ? 'Back in a few minutes.' : 'Revenim în câteva minute.';
    $message = $en ? 'The site is being updated right now. Your data is not affected.' : 'Site-ul este actualizat chiar acum. Datele tale nu sunt afectate.';
    $eyebrow = $en ? 'Update in progress' : 'Actualizare în curs';
}
$email = $phone = '';
if ($manual && !empty($s['show_contact'])) {
    try {
        $email = \Radiant\Content\Site::contactEmail();
        $phone = \Radiant\Content\Site::contactPhone();
    } catch (\Throwable) {
    }
}
?><!DOCTYPE html>
<html lang="<?= $en ? 'en' : 'ro' ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($eyebrow) ?></title>
<link rel="stylesheet" href="<?= e(url('/assets/css/site.css', false, 'ro')) ?>"></head>
<body class="theme-dark maint-page"><main class="section error-page"><div class="wrap">
<?= \Radiant\View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'maint-mark']) ?>
<p class="eyebrow"><?= e($eyebrow) ?></p>
<h1><?= e($title) ?></h1>
<?php foreach (array_filter(array_map('trim', preg_split('~\R+~', $message) ?: [])) as $para): ?>
<p class="lead"><?= e($para) ?></p>
<?php endforeach; ?>
<?php if ($email !== '' || $phone !== ''): ?>
<p class="maint-contact">
  <?php if ($email !== ''): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
  <?php if ($phone !== ''): ?><a href="tel:<?= e(preg_replace('~[^0-9+]~', '', $phone)) ?>"><?= e($phone) ?></a><?php endif; ?>
</p>
<?php endif; ?>
</div></main></body></html>
