<?php
/**
 * Simbolul Radiant: monogram R vectorial provizoriu, cu raze fine.
 * Cele patru raze principale corespund opțiunilor din primul ecran (data-ray).
 * $size, $class, $title (opțional), $variant: 'dark' (pe fundal închis) | 'light'
 */
defined('RADIANT') || exit;
$variant = $variant ?? 'dark';
$class = $class ?? '';
$title = $title ?? '';
$rays = '';
$keys = [-45 => 'vanzari', -135 => 'decizii', 45 => 'livrare', 135 => 'nimic'];
for ($i = 0; $i < 48; $i++) {
    $deg = $i * 7.5 - 180;
    $rad = deg2rad($deg);
    $key = $keys[(int) $deg] ?? null;
    $r1 = 66;
    $r2 = $key ? 99 : ($i % 2 === 0 ? 90 : 80);
    $x1 = round(100 + cos($rad) * $r1, 2);
    $y1 = round(100 + sin($rad) * $r1, 2);
    $x2 = round(100 + cos($rad) * $r2, 2);
    $y2 = round(100 + sin($rad) * $r2, 2);
    $rays .= $key
        ? '<line class="ray ray-key" data-ray="' . $key . '" x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '"/>'
        : '<line class="ray" x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '"/>';
}
?>
<svg class="symbol symbol--<?= e($variant) ?> <?= e($class) ?>" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" <?= $title ? 'role="img" aria-label="' . e($title) . '"' : 'aria-hidden="true" focusable="false"' ?>>
  <g class="symbol-rays"><?= $rays ?></g>
  <circle class="symbol-ring" cx="100" cy="100" r="58"/>
  <circle class="symbol-ring symbol-ring--inner" cx="100" cy="100" r="52"/>
  <path class="symbol-r" d="M84 132V68h21a16.5 16.5 0 0 1 0 33H84m18 0 19 31"/>
</svg>
