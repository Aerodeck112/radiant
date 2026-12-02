<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\Content\Site;
use Radiant\View;

$h = $home['hero'] ?? [];
$choices = $h['choices'] ?? [];
$validZona = array_column($choices, 'key');
$zona = in_array($zona, $validZona, true) ? $zona : '';
$talk = $h['talk_label'] ?? ('Discută cu ' . Site::firstName());
$lines = static function (string $t): string {
    $parts = array_map('trim', explode('|', $t));
    return implode(' ', array_map(static fn($p) => '<span class="line">' . e($p) . '</span>', $parts));
};
$sec = static fn(string $k): array => ($home[$k] ?? []) + ['enabled' => false];
?>
<section class="hero theme-dark" aria-labelledby="hero-title">
  <div class="wrap hero-grid">
    <div>
      <p class="eyebrow"><?= e($h['eyebrow'] ?? 'Radiant Advanced Consulting') ?></p>
      <h1 id="hero-title"><?= $lines((string) ($h['title'] ?? '')) ?></h1>
      <p class="lead"><?= e($h['text'] ?? '') ?></p>
      <form class="choices-form" action="<?= e(url('/')) ?>" method="get" data-hero>
        <ul class="choices" role="list">
          <?php foreach ($choices as $c): $open = $zona === $c['key']; ?>
          <li>
            <button class="choice-btn<?= $open ? ' is-active' : '' ?>" type="submit" name="zona" value="<?= e($c['key']) ?>"
                    aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="raspuns-<?= e($c['key']) ?>" data-choice="<?= e($c['key']) ?>">
              <span><?= e($c['label']) ?></span><span class="dot" aria-hidden="true"></span>
            </button>
            <div class="choice-answer" id="raspuns-<?= e($c['key']) ?>" <?= $open ? '' : 'hidden' ?> aria-live="polite">
              <span class="label"><?= e($h['answer_label'] ?? 'Ce merită verificat prima dată') ?></span>
              <p><?= e($c['answer']) ?></p>
              <a class="btn btn--gold btn--small" href="<?= e(url('/radar?alegere=' . $c['key'])) ?>"><?= e($h['continue_label'] ?? 'Continuă diagnosticul') ?> <span class="arr" aria-hidden="true"></span></a>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      </form>
      <div class="hero-actions">
        <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e($talk) ?></a>
        <a class="btn--link" href="<?= e(url('/servicii')) ?>">Vezi serviciile</a>
        <a class="btn--link" href="<?= e(url('/solicita-oferta')) ?>">Solicită o ofertă</a>
      </div>
      <?php if (!empty($h['note'])): ?><p class="hero-note"><?= e($h['note']) ?></p><?php endif; ?>
      <div class="hero-mark" aria-hidden="true"><?= View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'symbol--anim']) ?></div>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <?= View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'symbol--anim symbol--hero']) ?>
      <p class="symbol-caption"><?= e($h['visual_caption'] ?? 'Fiecare rază este o zonă a firmei. Alege una și vezi ce merită verificat.') ?></p>
    </div>
  </div>
</section>

<?php $s = $sec('situations'); if ($s['enabled']): ?>
<section class="section theme-ivory" aria-labelledby="sit-title">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? '') ?></p>
      <h2 id="sit-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <?php if (!empty($s['text'])): ?><p class="lead"><?= e($s['text']) ?></p><?php endif; ?>
    </div>
    <ol class="situations">
      <?php foreach ($s['items'] ?? [] as $it): ?>
      <li class="situation" data-reveal>
        <div><h3><?= e($it['title']) ?></h3><p class="q"><?= e($it['question']) ?></p></div>
        <p><?= e($it['text']) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('diagram'); if ($s['enabled']): ?>
<section class="section theme-graphite" aria-labelledby="dia-title">
  <div class="wrap split">
    <div data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? '') ?></p>
      <h2 id="dia-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
    </div>
    <div class="diagram" data-diagram data-state="hub">
      <div class="diagram-toggle" role="group" aria-label="Alege situația afișată în diagramă">
        <button type="button" aria-pressed="true" data-set="hub"><?= e($s['hub_label'] ?? 'Acum') ?></button>
        <button type="button" aria-pressed="false" data-set="flow"><?= e($s['flow_label'] ?? 'După') ?></button>
      </div>
      <?= View::partial('partials/diagram', []) ?>
      <p class="diagram-caption" aria-live="polite" data-caption-hub="<?= e($s['hub_caption'] ?? '') ?>" data-caption-flow="<?= e($s['flow_caption'] ?? '') ?>"><?= e($s['hub_caption'] ?? '') ?></p>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('services'); if ($s['enabled'] && $services): ?>
<section class="section theme-ivory" aria-labelledby="svc-title">
  <div class="wrap split">
    <div data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Servicii') ?></p>
      <h2 id="svc-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/servicii')) ?>">Toate serviciile <span class="arr" aria-hidden="true"></span></a>
    </div>
    <ul class="svc-list">
      <?php foreach ($services as $i => $svc): ?>
      <li data-reveal>
        <a class="svc-link" href="<?= e(url(Pages::path($svc))) ?>">
          <div><span class="svc-num"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($svc['c']['title']) ?></h3></div>
          <p><?= e($svc['c']['excerpt'] ?: $svc['c']['lead']) ?></p>
          <span class="go" aria-hidden="true"></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('method'); if ($s['enabled'] && $steps): ?>
<section class="section theme-dark" aria-labelledby="met-title">
  <div class="wrap split">
    <div data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Cum lucrăm') ?></p>
      <h2 id="met-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/cum-lucram')) ?>">Detalii despre metodă <span class="arr" aria-hidden="true"></span></a>
    </div>
    <?= View::partial('partials/steps', ['items' => $steps, 'light' => false]) ?>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('tool'); if ($s['enabled']): ?>
<section class="section theme-ivory2" aria-labelledby="tool-title">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Instrument de lucru') ?></p>
      <h2 id="tool-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
    </div>
    <?= View::partial('partials/tool_sheet', []) ?>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('radar'); if ($s['enabled']): ?>
<section class="section theme-dark" aria-labelledby="radar-title">
  <div class="wrap radar-wrap">
    <div data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Radarul Radiant') ?></p>
      <h2 id="radar-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <a class="btn btn--gold" href="<?= e(url('/radar')) ?>"><?= e($s['cta'] ?? 'Pornește diagnosticul') ?> <span class="arr" aria-hidden="true"></span></a>
    </div>
    <?= View::partial('partials/radar_chart', ['areas' => null]) ?>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('courses'); if ($s['enabled'] && $courses): ?>
<section class="section theme-ivory" aria-labelledby="crs-title">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Programe de vânzări') ?></p>
      <h2 id="crs-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
    </div>
    <ul class="svc-list">
      <?php foreach ($courses as $crs): ?>
      <li data-reveal>
        <a class="svc-link" href="<?= e(url(Pages::path($crs))) ?>">
          <div><span class="svc-num"><?= e($crs['c']['meta']['audience_short'] ?? 'Program') ?></span><h3><?= e($crs['c']['title']) ?></h3></div>
          <p><?= e($crs['c']['excerpt'] ?: $crs['c']['lead']) ?></p>
          <span class="go" aria-hidden="true"></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('proof'); if ($s['enabled'] && !empty($s['items'])): ?>
<section class="section theme-ivory2" aria-labelledby="proof-title">
  <div class="wrap">
    <div class="section-head"><h2 id="proof-title"><?= e($s['title'] ?? '') ?></h2></div>
    <?php foreach ($s['items'] as $it): ?>
      <blockquote class="prose"><p><?= e($it['quote'] ?? '') ?></p><footer class="meta"><?= e($it['author'] ?? '') ?></footer></blockquote>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('about'); if ($s['enabled']): ?>
<section class="section theme-ivory" aria-labelledby="about-title">
  <div class="wrap split">
    <div data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Despre') ?></p>
      <h2 id="about-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
    </div>
    <div data-reveal>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/despre')) ?>">Despre Radiant <span class="arr" aria-hidden="true"></span></a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php $s = $sec('resources'); if ($s['enabled'] && $articles): ?>
<section class="section theme-ivory2" aria-labelledby="res-title">
  <div class="wrap split">
    <div data-reveal>
      <p class="eyebrow"><?= e($s['eyebrow'] ?? 'Resurse') ?></p>
      <h2 id="res-title"><?= $lines((string) ($s['title'] ?? '')) ?></h2>
      <a class="btn btn--ghost" href="<?= e(url('/resurse')) ?>">Toate resursele <span class="arr" aria-hidden="true"></span></a>
    </div>
    <ul class="articles">
      <?php foreach ($articles as $a): ?>
      <li class="article-item" data-reveal>
        <a href="<?= e(url(Pages::path($a))) ?>"><h3><?= e($a['c']['title']) ?></h3></a>
        <p class="muted"><?= e($a['c']['excerpt']) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php $f = $home['final'] ?? []; ?>
<section class="section theme-dark" aria-labelledby="final-title">
  <div class="wrap cta-band">
    <div data-reveal>
      <p class="eyebrow"><?= e($f['eyebrow'] ?? 'Următorul pas') ?></p>
      <h2 id="final-title"><?= $lines((string) ($f['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($f['text'] ?? '') ?></p>
    </div>
    <div class="btn-row" data-reveal>
      <a class="btn btn--gold" href="<?= e(url('/solicita-oferta')) ?>"><?= e($f['primary_label'] ?? 'Solicită o ofertă') ?> <span class="arr" aria-hidden="true"></span></a>
      <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e($f['secondary_label'] ?? $talk) ?></a>
    </div>
  </div>
</section>
