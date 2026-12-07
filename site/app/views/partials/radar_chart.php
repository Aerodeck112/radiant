<?php
defined('RADIANT') || exit;
// Grafic radar cu 4 axe (nivel 0–3). Fără date ($areas = null) desenează doar axele, fără valori inventate.
$short = ['vanzari' => t('Vânzări'), 'livrare' => t('Livrare'), 'decizii' => t('Decizii'), 'masurare' => t('Măsurare')];
$labels = array_values($short);
$levels = null;
if (is_array($areas ?? null)) {
    $labels = [];
    $levels = [];
    foreach ($areas as $a) {
        $labels[] = $short[$a['key']] ?? $a['label'];
        $levels[] = $a['level'];
    }
}
$cx = 150;
$cy = 150;
$R = 100;
$angles = [-90, 0, 90, 180];
$pt = static function (float $r, int $deg) use ($cx, $cy): array {
    return [round($cx + cos(deg2rad($deg)) * $r, 1), round($cy + sin(deg2rad($deg)) * $r, 1)];
};
?>
<figure class="radar-chart" data-reveal>
  <svg viewBox="-85 0 470 300" role="img" aria-label="<?= $levels === null ? e(t('Axele Radarului: vânzări, livrare, decizii, măsurare')) : e(t('Profilul răspunsurilor:') . ' ' . implode(', ', array_map(static fn($l, $v) => $l . ' ' . ($v === null ? t('fără răspuns') : t('{n} din 3', ['{n}' => fmt_num($v, 1)])), $labels, $levels))) ?>">
    <?php for ($ring = 1; $ring <= 3; $ring++): $pts = []; foreach ($angles as $a) { $pts[] = implode(',', $pt($R * $ring / 3, $a)); } ?>
      <polygon class="grid" points="<?= implode(' ', $pts) ?>"/>
    <?php endfor; ?>
    <?php foreach ($angles as $i => $a): [$x, $y] = $pt($R, $a); [$lx, $ly] = $pt($R + 22, $a); ?>
      <line class="axis" x1="<?= $cx ?>" y1="<?= $cy ?>" x2="<?= $x ?>" y2="<?= $y ?>"/>
      <text x="<?= $lx ?>" y="<?= $ly + 4 ?>" text-anchor="<?= $a === 0 ? 'start' : ($a === 180 ? 'end' : 'middle') ?>"><?= e($labels[$i]) ?></text>
    <?php endforeach; ?>
    <?php if ($levels !== null): $pts = []; foreach ($angles as $i => $a) { $pts[] = implode(',', $pt($R * max(0.12, (float) ($levels[$i] ?? 0)) / 3, $a)); } ?>
      <polygon class="shape" points="<?= implode(' ', $pts) ?>"/>
      <?php foreach ($pts as $p): [$x, $y] = explode(',', $p); ?><circle class="pt" cx="<?= $x ?>" cy="<?= $y ?>" r="3"/><?php endforeach; ?>
    <?php else: ?>
      <polygon class="grid" points="150,95 205,150 150,205 95,150" stroke-dasharray="3 4"/>
      <defs><linearGradient id="sweep-g" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#c9a45c" stop-opacity="0"/><stop offset="1" stop-color="#c9a45c" stop-opacity=".38"/></linearGradient></defs>
      <g class="sweep" aria-hidden="true"><path d="M150 150 L85.7 73.4 A100 100 0 0 1 150 50 Z" fill="url(#sweep-g)"/><line x1="150" y1="150" x2="150" y2="50"/></g>
      <?php foreach ([[150, 95], [205, 150], [150, 205], [95, 150]] as $i => [$bx, $by]): ?><circle class="blip blip-<?= $i ?>" cx="<?= $bx ?>" cy="<?= $by ?>" r="3.5"/><?php endforeach; ?>
    <?php endif; ?>
  </svg>
  <?php if ($levels === null && ($caption ?? true)): ?><figcaption class="muted small"><?= e(t('Profilul tău apare aici după cele opt întrebări.')) ?></figcaption><?php endif; ?>
</figure>
