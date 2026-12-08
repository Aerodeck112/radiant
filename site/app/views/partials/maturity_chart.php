<?php
defined('RADIANT') || exit;
/**
 * Grafic radar cu N axe (Maturity Assessment), scala 0–$max. $axes = [['label' => …, 'value' => ?float], …].
 * O axă fără valoare (doar „Nu știu”) apare în centru și este numită în descrierea pentru cititoarele de ecran.
 */
$max = (float) ($max ?? 4);
$n = count($axes);
$cx = 150;
$cy = 150;
$R = 100;
$ang = static fn(int $i): float => -90 + $i * 360 / $n;
$pt = static function (float $r, float $deg) use ($cx, $cy): string {
    return round($cx + cos(deg2rad($deg)) * $r, 1) . ',' . round($cy + sin(deg2rad($deg)) * $r, 1);
};
$desc = implode(', ', array_map(static fn($a) => $a['label'] . ' ' . ($a['value'] === null ? t('fără răspuns') : t('{n} din {m}', ['{n}' => fmt_num($a['value'], 1), '{m}' => (int) $max])), $axes));
?>
<figure class="radar-chart maturity-chart" data-reveal>
  <svg viewBox="-95 0 490 300" role="img" aria-label="<?= e(t('Profilul de maturitate:') . ' ' . $desc) ?>">
    <?php for ($ring = 1; $ring <= (int) $max; $ring++): $pts = []; for ($i = 0; $i < $n; $i++) { $pts[] = $pt($R * $ring / $max, $ang($i)); } ?>
      <polygon class="grid" points="<?= implode(' ', $pts) ?>"/>
    <?php endfor; ?>
    <?php foreach ($axes as $i => $a): $deg = $ang($i); [$x, $y] = explode(',', $pt($R, $deg)); [$lx, $ly] = explode(',', $pt($R + 18, $deg)); $c = cos(deg2rad($deg)); ?>
      <line class="axis" x1="<?= $cx ?>" y1="<?= $cy ?>" x2="<?= $x ?>" y2="<?= $y ?>"/>
      <text x="<?= $lx ?>" y="<?= (float) $ly + ($ly < $cy - 50 ? -2 : ($ly > $cy + 50 ? 12 : 4)) ?>" text-anchor="<?= abs($c) < 0.2 ? 'middle' : ($c > 0 ? 'start' : 'end') ?>"><?= e($a['label']) ?></text>
    <?php endforeach; ?>
    <?php $pts = []; foreach ($axes as $i => $a) { $pts[] = $pt($R * max(0.1, (float) ($a['value'] ?? 0)) / $max, $ang($i)); } ?>
    <polygon class="shape" points="<?= implode(' ', $pts) ?>"/>
    <?php foreach ($pts as $p): [$x, $y] = explode(',', $p); ?><circle class="pt" cx="<?= $x ?>" cy="<?= $y ?>" r="3"/><?php endforeach; ?>
  </svg>
</figure>
