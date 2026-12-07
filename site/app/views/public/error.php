<?php
defined('RADIANT') || exit;
// Pagină de eroare autonomă (nu depinde de baza de date).
$code = (int) ($code ?? 500);
$titles = array_map('t', [403 => 'Acces interzis', 404 => 'Pagina nu a fost găsită', 419 => 'Sesiunea a expirat', 429 => 'Prea multe încercări', 500 => 'A apărut o eroare']);
$texts = array_map('t', [403 => 'Nu ai permisiunea necesară pentru această operațiune.', 419 => 'Formularul a expirat. Întoarce-te, reîncarcă pagina și încearcă din nou.',
    429 => 'Ai trimis prea multe cereri într-un timp scurt. Încearcă din nou peste câteva minute.',
    500 => 'Nu am putut încărca pagina. Încearcă din nou peste câteva momente.']);
?><!DOCTYPE html>
<html lang="<?= e(\Radiant\Lang::tag()) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($titles[$code] ?? t('Eroare')) ?></title>
<link rel="stylesheet" href="<?= e(url('/assets/css/site.css')) ?>"></head>
<body class="theme-dark"><main class="section error-page"><div class="wrap">
<p class="eyebrow">Eroare <?= $code ?></p>
<h1><?= e($titles[$code] ?? t('Eroare')) ?></h1>
<p class="lead"><?= e(($message ?? '') !== '' ? $message : ($texts[$code] ?? '')) ?></p>
<a class="btn btn--gold" href="<?= e(url('/')) ?>"><?= e(t('Pagina principală')) ?></a>
</div></main></body></html>
