<?php
/** Layout administrare. Variabile: $title, $active, $nav, $user, $flash, $content, $scripts, $wide */
defined('RADIANT') || exit;
use Radiant\Content\Site;
use Radiant\Security\Auth;
$scripts = $scripts ?? [];
?><!DOCTYPE html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Administrare <?= e(Site::brand()) ?></title>
<link rel="icon" href="<?= e(url('/assets/img/favicon-48.png')) ?>" sizes="48x48" type="image/png">
<link rel="preload" href="<?= e(url('/assets/fonts/instrument-sans-var.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<?php foreach ($scripts as $s): ?><script src="<?= e(asset('js/' . $s)) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</head>
<body class="adm<?= $user ? '' : ' adm--guest' ?>">
<a class="skip" href="#adm-main">Sari la conținut</a>
<?php if ($user): ?>
<header class="adm-top">
  <a class="adm-brand" href="<?= e(url('/admin')) ?>">
    <?= \Radiant\View::partial('partials/logo', ['class' => 'adm-logo']) ?>
    <small>administrare</small>
  </a>
  <div class="adm-user">
    <a class="adm-site" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Vezi site-ul</a>
    <a class="adm-me" href="<?= e(url('/admin/profil')) ?>" title="Profilul meu"><span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $user['name'], 0, 1))) ?></span><span class="me-name"><?= e($user['name']) ?><small><?= e(Auth::ROLES[$user['role']] ?? $user['role']) ?></small></span></a>
    <form method="post" action="<?= e(url('/admin/iesire')) ?>"><?= csrf_field() ?><button class="adm-btn adm-btn--quiet" type="submit">Ieșire</button></form>
  </div>
</header>
<div class="adm-shell">
  <nav class="adm-side" id="adm-side" aria-label="Administrare">
    <?php foreach ($nav as $group => $items): ?>
      <p class="adm-side-group"><?= e($group) ?></p>
      <ul>
        <?php foreach ($items as $it): ?>
          <li><a href="<?= e(url($it['url'])) ?>"<?= $active === $it['key'] ? ' aria-current="page"' : '' ?>><?= e($it['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </nav>
  <main class="adm-main<?= !empty($wide) ? ' adm-main--wide' : '' ?>" id="adm-main" tabindex="-1">
    <?php if (!empty($maintenanceOn)): ?>
      <div class="adm-flash adm-flash--warn adm-maint">Site-ul public este în <strong>modul de mentenanță</strong>: vizitatorii văd pagina „Lucrăm la site”, iar tu vezi site-ul normal cât timp ești autentificat. <a href="<?= e(url('/admin/mentenanta')) ?>">Oprește mentenanța</a></div>
    <?php endif; ?>
    <?php foreach ($flash as $f): ?>
      <div class="adm-flash adm-flash--<?= e($f['type']) ?>" role="<?= $f['type'] === 'err' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<?php else: ?>
<main class="adm-guest" id="adm-main" tabindex="-1">
  <div class="adm-guest-card">
    <a class="adm-brand adm-brand--guest" href="<?= e(url('/')) ?>">
      <?= \Radiant\View::partial('partials/logo', ['class' => 'adm-logo adm-logo--guest', 'tone' => 'original']) ?>
      <small>administrare</small>
    </a>
    <?php if (!empty($maintenanceOn)): ?>
      <div class="adm-flash adm-flash--warn adm-maint">Site-ul public este în <strong>modul de mentenanță</strong>: vizitatorii văd pagina „Lucrăm la site”, iar tu vezi site-ul normal cât timp ești autentificat. <a href="<?= e(url('/admin/mentenanta')) ?>">Oprește mentenanța</a></div>
    <?php endif; ?>
    <?php foreach ($flash as $f): ?>
      <div class="adm-flash adm-flash--<?= e($f['type']) ?>" role="<?= $f['type'] === 'err' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </div>
</main>
<?php endif; ?>
</body>
</html>
