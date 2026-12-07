<?php
defined('RADIANT') || exit;
use Radiant\Content\Site;
use Radiant\Content\Media;
use Radiant\Lang;

$app = app();
$meta = $meta ?? [];
$nav = $nav ?? '';
$lang = Lang::current();
$roPath = (string) ($meta['canonical'] ?? '/');
// Adresele aceleiași pagini în fiecare limbă (null = pagina nu există în acea limbă).
$alt = ($meta['alternates'] ?? []) + ['ro' => $roPath, 'en' => Lang::toEn($roPath)];
$canonical = $app->baseUrl() . ($lang === 'en' ? ($alt['en'] ?? '/en/') : ($alt['ro'] ?? '/'));
$other = $lang === 'en' ? 'ro' : 'en';
$switchTo = $app->basePath() . ($alt[$other] ?? ($other === 'en' ? '/en/' : '/'));
$indexable = !str_contains((string) ($meta['robots'] ?? 'index'), 'noindex');
$ogImage = $meta['og_image'] ?? null ?: Site::ogImageUrl();
$logo = Site::logo('dark');
$menu = Site::menu('main');
$footer = Site::menu('footer');
$cta = Site::firstName();
$hero = (array) (Site::home()['hero'] ?? []);
$manifesto = array_values(array_filter(array_map('trim', explode('|', (string) ($hero['manifesto'] ?? ''))), 'strlen'));
?><!DOCTYPE html>
<html lang="<?= e(Lang::tag()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($meta['title'] ?? Site::brand()) ?></title>
<?php if (!empty($meta['description'])): ?><meta name="description" content="<?= e($meta['description']) ?>">
<?php endif; ?>
<meta name="robots" content="<?= e($meta['robots'] ?? 'index, follow') ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if ($indexable && !empty($alt['ro']) && !empty($alt['en'])): ?>
<link rel="alternate" hreflang="ro" href="<?= e($app->baseUrl() . $alt['ro']) ?>">
<link rel="alternate" hreflang="en" href="<?= e($app->baseUrl() . $alt['en']) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e($app->baseUrl() . $alt['ro']) ?>">
<?php endif; ?>
<meta property="og:locale" content="<?= e(Lang::locale()) ?>">
<?php if (!empty($alt[$other])): ?><meta property="og:locale:alternate" content="<?= e(Lang::locale($other)) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($meta['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e(Site::brand()) ?>">
<meta property="og:title" content="<?= e(preg_replace('~\s\|.*$~u', '', (string) ($meta['title'] ?? Site::brand()))) ?>">
<?php if (!empty($meta['description'])): ?><meta property="og:description" content="<?= e($meta['description']) ?>">
<?php endif; ?>
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0d0e10">
<link rel="icon" href="<?= e(url('/favicon.ico')) ?>" sizes="32x32">
<link rel="icon" href="<?= e(url('/assets/img/favicon-48.png')) ?>" sizes="48x48" type="image/png">
<link rel="apple-touch-icon" href="<?= e(url('/assets/img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('/assets/img/site.webmanifest')) ?>">
<link rel="preload" href="<?= e(url('/assets/fonts/instrument-serif-400.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('/assets/fonts/instrument-sans-var.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?php foreach (($meta['jsonld'] ?? []) as $ld): ?>
<script type="application/ld+json"><?= json_script(array_filter($ld, static fn($v) => $v !== null)) ?></script>
<?php endforeach; ?>
</head>
<body>
<?php if (\Radiant\Maintenance::enabled()): ?><div class="staff-bar" role="status"><?= e(t('Site-ul este în modul de mentenanță. Doar utilizatorii autentificați îl văd.')) ?> <a href="<?= e(url('/admin/mentenanta', false, 'ro')) ?>"><?= e(t('Administrare')) ?></a></div>
<?php endif; ?>
<a class="skip" href="#continut"><?= e(t('Sari la conținut')) ?></a>
<header class="site-header" data-header>
  <div class="wrap header-in">
    <a class="brand" href="<?= e(url('/')) ?>">
      <?php if ($logo): ?>
        <img src="<?= e(Media::url($logo, 480)) ?>" alt="<?= e(Site::brand()) ?>" width="<?= (int) ($logo['width'] ?: 160) ?>" height="<?= (int) ($logo['height'] ?: 40) ?>">
      <?php else: ?>
        <?= \Radiant\View::partial('partials/logo', ['class' => 'brand-logo']) ?>
      <?php endif; ?>
      <span class="sr-only"><?= e(t(', pagina principală')) ?></span>
    </a>
    <nav class="nav-main" aria-label="<?= e(t('Navigare principală')) ?>">
      <ul>
        <?php foreach ($menu as $item): ?>
          <li><a href="<?= e(url($item['url'])) ?>"<?= $nav !== '' && $nav === $item['url'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?><?php if (!empty($item['note'])): ?><span class="nav-note"><?= e($item['note']) ?></span><?php endif; ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <a class="lang-switch" href="<?= e($switchTo) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><span aria-hidden="true"><?= strtoupper($other) ?></span><span class="sr-only"><?= e(Lang::NAMES[$other]) ?></span></a>
    <a class="header-cta" href="<?= e(url('/solicita-oferta')) ?>"><?= e(t('Solicită o ofertă')) ?></a>
    <details class="nav-mobile">
      <summary><span class="nav-mobile-label"><?= e(t('Meniu')) ?></span><span class="nav-mobile-close"><?= e(t('Închide')) ?></span><span class="bars" aria-hidden="true"></span></summary>
      <div class="nav-mobile-panel">
        <?= \Radiant\View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'panel-mark symbol--anim']) ?>
        <nav aria-label="<?= e(t('Navigare principală (mobil)')) ?>">
          <ul>
            <?php foreach ($menu as $item): ?>
              <li><a href="<?= e(url($item['url'])) ?>"<?= $nav !== '' && $nav === $item['url'] ? ' aria-current="page"' : '' ?>><span><?= e($item['label']) ?></span><?php if (!empty($item['note'])): ?><span class="nav-note"><?= e($item['note']) ?></span><?php endif; ?></a></li>
            <?php endforeach; ?>
          </ul>
        </nav>
        <div class="nav-mobile-actions">
          <a class="btn btn--gold" href="<?= e(url('/solicita-oferta')) ?>"><?= e(t('Solicită o ofertă')) ?></a>
          <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e(t('Discută cu {nume}', ['{nume}' => $cta])) ?></a>
        </div>
        <p class="nav-mobile-lang"><a href="<?= e($switchTo) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= e($other === 'en' ? 'English version' : 'Versiunea în română') ?></a></p>
      </div>
    </details>
  </div>
  <div class="scale" aria-hidden="true"><span class="scale-fill"></span><span class="needle"></span></div>
</header>
<main id="continut" tabindex="-1">
<?= $content ?>
</main>
<footer class="site-footer theme-dark">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <a class="brand" href="<?= e(url('/')) ?>">
          <?php if ($logo): ?>
            <img class="brand-logo--footer" src="<?= e(Media::url($logo, 480)) ?>" alt="<?= e(Site::brand()) ?>" width="<?= (int) ($logo['width'] ?: 160) ?>" height="<?= (int) ($logo['height'] ?: 40) ?>" loading="lazy">
          <?php else: ?>
            <?= \Radiant\View::partial('partials/logo', ['class' => 'brand-logo brand-logo--footer']) ?>
          <?php endif; ?>
          <span class="sr-only"><?= e(t(', pagina principală')) ?></span>
        </a>
        <?php if ($manifesto): ?>
        <p class="footer-manifesto" lang="en"><?php foreach ($manifesto as $line): ?><span><?= e($line) ?></span><?php endforeach; ?><?php if (!empty($hero['vision'])): ?><span class="mf-vision"><?= e($hero['vision']) ?></span><?php endif; ?></p>
        <?php endif; ?>
        <p class="company-data">
          <?php foreach (Site::companyLines() as $line): ?><?= e($line) ?><br><?php endforeach; ?>
        </p>
      </div>
      <div>
        <h2><?= e(t('Site')) ?></h2>
        <ul>
          <?php foreach ($menu as $item): ?><li><a href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h2><?= e(t('Informații')) ?></h2>
        <ul>
          <?php foreach ($footer as $item): ?><li><a href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h2><?= e(t('Contact')) ?></h2>
        <ul>
          <?php if (Site::contactEmail() !== ''): ?><li><a href="mailto:<?= e(Site::contactEmail()) ?>"><?= e(Site::contactEmail()) ?></a></li><?php endif; ?>
          <?php if (Site::contactPhone() !== ''): ?><li><a href="tel:<?= e(preg_replace('~[^0-9+]~', '', Site::contactPhone())) ?>"><?= e(Site::contactPhone()) ?></a></li><?php endif; ?>
          <li><a href="<?= e(url('/contact')) ?>"><?= e(t('Discută cu {nume}', ['{nume}' => $cta])) ?></a></li>
          <li><a href="<?= e(url('/abonare')) ?>"><?= e(t('Materiale prin e-mail')) ?></a></li>
          <?php if (Site::linkedin() !== ''): ?><li><a href="<?= e(Site::linkedin()) ?>" rel="noopener">LinkedIn</a></li><?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="footer-base">
      <span>© <?= gmdate('Y') ?> <?= e(Site::companyName()) ?></span>
      <span><?= e(t('Site fără cookie-uri de urmărire.')) ?></span>
      <span class="footer-lang"><a href="<?= e($switchTo) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>"><?= e($other === 'en' ? 'English' : 'Română') ?></a></span>
    </div>
  </div>
</footer>
</body>
</html>
