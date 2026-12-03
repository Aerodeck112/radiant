<?php
/**
 * Marca oficială Radiant Consulting (cercul cu raze și R), din logoul firmei.
 * Peste ea, două straturi de lumină decupate după forma razelor (mască CSS cu aceeași imagine):
 *  - .symbol-glow: aprinde razele din direcția aleasă în primul ecran (data-active / data-preview pe element);
 *  - .symbol-sheen: o lumină care trece încet peste raze (oprită la „reducerea mișcării”).
 * Direcțiile: vânzări (dreapta sus), decizii (stânga sus), livrare (dreapta jos), nimic important (stânga jos).
 * $class, $title (opțional), $variant: 'dark' | 'light' (păstrat pentru compatibilitate; marca arată la fel pe ambele).
 * $eager: true dacă marca trebuie încărcată imediat. Implicit se încarcă la nevoie: o marcă ascunsă (meniul mobil
 *   închis, marca din primul ecran pe telefon sau pe desktop) nu se descarcă deloc.
 */
defined('RADIANT') || exit;
$variant = $variant ?? 'dark';
$class = $class ?? '';
$title = $title ?? '';
$eager = !empty($eager);
$src = asset('img/marca-radiant-560.webp');
$srcset = asset('img/marca-radiant-360.webp') . ' 360w, ' . asset('img/marca-radiant-560.webp') . ' 560w, ' . asset('img/marca-radiant-880.webp') . ' 880w';
?>
<span class="symbol symbol--<?= e($variant) ?> <?= e($class) ?>"<?= $title ? ' role="img" aria-label="' . e($title) . '"' : ' aria-hidden="true"' ?>>
  <img class="symbol-img" src="<?= e($src) ?>" srcset="<?= e($srcset) ?>" sizes="(min-width: 900px) 520px, 180px" width="560" height="560" alt="" decoding="async"<?= $eager ? '' : ' loading="lazy"' ?>>
  <span class="symbol-glow"></span>
  <span class="symbol-sheen"></span>
</span>
