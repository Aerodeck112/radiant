<?php
/**
 * Prima pagină (conceptul „Homepage V2”): manifestul, apoi secțiunile numerotate automat.
 * Secțiunile dezactivate din administrare nu apar și nu consumă un număr.
 */
defined('RADIANT') || exit;
use Radiant\View;

$sec = static fn(string $k): array => ($home[$k] ?? []) + ['enabled' => false];
$num = 0;
$next = static function () use (&$num): string { return sprintf('%02d', ++$num); };

echo View::partial('public/home/hero', ['s' => $home['hero'] ?? []]);

if (($s = $sec('philosophy'))['enabled']) { echo View::partial('public/home/philosophy', ['s' => $s, 'n' => $next()]); }
if (($s = $sec('effect'))['enabled']) { echo View::partial('public/home/effect', ['s' => $s, 'n' => $next()]); }
if (($s = $sec('reflection'))['enabled']) { echo View::partial('public/home/reflection', ['s' => $s, 'n' => $next(), 'zona' => $zona]); }
if (($s = $sec('lab'))['enabled']) { echo View::partial('public/home/lab', ['s' => $s, 'n' => $next()]); }
if (($s = $sec('consulting'))['enabled'] && $services) { echo View::partial('public/home/consulting', ['s' => $s, 'n' => $next(), 'services' => $services]); }
if (($s = $sec('method'))['enabled'] && $steps) { echo View::partial('public/home/method', ['s' => $s, 'n' => $next(), 'steps' => $steps]); }
if (($s = $sec('difference'))['enabled']) { echo View::partial('public/home/difference', ['s' => $s, 'n' => $next()]); }
if (($s = $sec('proof'))['enabled'] && !empty($s['items'])): ?>
<section class="section theme-ivory" aria-labelledby="proof-title">
  <div class="wrap">
    <div class="section-head"><h2 id="proof-title"><?= e($s['title'] ?? '') ?></h2></div>
    <?php foreach ($s['items'] as $it): ?>
      <blockquote class="prose"><p><?= e($it['quote'] ?? '') ?></p><footer class="meta"><?= e($it['author'] ?? '') ?></footer></blockquote>
    <?php endforeach; ?>
  </div>
</section>
<?php endif;
if (($s = $sec('insights'))['enabled'] && $articles) { echo View::partial('public/home/insights', ['s' => $s, 'n' => $next(), 'articles' => $articles]); }
echo View::partial('public/home/final', ['s' => $home['final'] ?? [], 'n' => $next()]);
