<?php
defined('RADIANT') || exit;
use Radiant\Content\Site;
$c = app()->settings()->get('company', []);
$facts = [
    'Denumire' => $c['name'] ?? '',
    'Reprezentant' => $c['representative'] ?? '',
    'Cod unic de înregistrare (CUI)' => $c['cui'] ?? '',
    'Nr. Registrul Comerțului' => $c['reg_com'] ?? '',
    'Sediu social' => $c['address'] ?? '',
    'Capital social' => $c['capital'] ?? '',
    'E-mail' => Site::contactEmail(),
    'Telefon' => Site::contactPhone(),
];
?>
<div class="facts">
  <?php foreach ($facts as $k => $v): ?>
    <div class="fact"><b><?= e(t($k)) ?></b><?= $v !== '' ? e($v) : '<span class="muted">' . e(t('În curs de completare')) . '</span>' ?></div>
  <?php endforeach; ?>
</div>
