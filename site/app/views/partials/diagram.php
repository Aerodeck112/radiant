<?php
defined('RADIANT') || exit;
// Diagrama „firma-hub” vs „responsabilități clare”. Textele sunt descriptive, fără date inventate.
$nodes = [
    ['Clienți', 110, 110, 'Vânzări'],
    ['Vânzări', 400, 50, 'Resp. vânzări'],
    ['Ofertare', 690, 110, 'Resp. ofertare'],
    ['Livrare', 690, 310, 'Șef de proiect'],
    ['Încasări', 400, 370, 'Financiar'],
    ['Echipă', 110, 310, 'Manager echipă'],
];
?>
<svg viewBox="0 0 800 420" role="img" aria-labelledby="dia-svg-t dia-svg-d">
  <title id="dia-svg-t"><?= e(t('Diagrama fluxului de lucru într-o firmă')) ?></title>
  <desc id="dia-svg-d"><?= e(t('În prima variantă, toate zonele firmei (clienți, vânzări, ofertare, livrare, încasări, echipă) sunt legate doar prin proprietar. În a doua variantă, zonele sunt legate direct între ele, fiecare cu un responsabil, iar proprietarul rămâne pe direcție și excepții.')) ?></desc>
  <g class="links">
    <?php foreach ($nodes as $n): ?>
      <line class="link link--hub" x1="400" y1="210" x2="<?= $n[1] ?>" y2="<?= $n[2] ?>"/>
    <?php endforeach; ?>
    <?php for ($i = 0, $c = count($nodes); $i < $c; $i++): $a = $nodes[$i]; $b = $nodes[($i + 1) % $c]; ?>
      <path class="link link--flow" d="M<?= $a[1] ?> <?= $a[2] ?> L<?= $b[1] ?> <?= $b[2] ?>"/>
    <?php endfor; ?>
  </g>
  <g class="work work--hub" aria-hidden="true">
    <?php foreach ($nodes as $i => $n): ?>
      <circle r="4"><animateMotion dur="2.6s" begin="-<?= $i * 0.43 ?>s" repeatCount="indefinite" path="M<?= $n[1] ?> <?= $n[2] ?> L400 210" keyPoints="0;1" keyTimes="0;1" calcMode="linear"/></circle>
    <?php endforeach; ?>
  </g>
  <g class="work work--flow" aria-hidden="true">
    <?php $loop = 'M' . implode(' L', array_map(static fn($n) => $n[1] . ' ' . $n[2], $nodes)) . ' Z'; ?>
    <?php for ($i = 0; $i < 3; $i++): ?>
      <circle r="4"><animateMotion dur="9s" begin="-<?= $i * 3 ?>s" repeatCount="indefinite" path="<?= $loop ?>"/></circle>
    <?php endfor; ?>
  </g>
  <g class="you-group">
    <circle class="pulse" cx="400" cy="210" r="46"/>
    <g class="node node--you">
      <circle cx="400" cy="210" r="46" fill="#0d0e10" stroke="#c9a45c"/>
      <text x="400" y="203"><?= e(t('Tu')) ?></text>
      <text x="400" y="223" class="you-sub" font-size="11"><?= e(t('direcție')) ?></text>
    </g>
  </g>
  <?php foreach ($nodes as $n): ?>
  <g class="node">
    <rect x="<?= $n[1] - 72 ?>" y="<?= $n[2] - 22 ?>" width="144" height="44" rx="3"/>
    <text x="<?= $n[1] ?>" y="<?= $n[2] + 1 ?>"><?= e(t($n[0])) ?></text>
    <text class="owner" x="<?= $n[1] ?>" y="<?= $n[2] + 38 ?>"><?= e(mb_strtoupper(t($n[3]))) ?></text>
  </g>
  <?php endforeach; ?>
</svg>
