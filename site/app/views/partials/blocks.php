<?php
defined('RADIANT') || exit;
use Radiant\View;
// Randează blocurile unei pagini. HTML-ul a fost sanitizat la salvare; se re-sanitizează defensiv la afișare.
$light = $light ?? true;
foreach ($blocks as $b):
    switch ($b['type']):
        case 'section': ?>
<section class="block-section" data-reveal>
  <div>
    <?php if (!empty($b['kicker'])): ?><span class="k"><?= e($b['kicker']) ?></span><?php endif; ?>
    <?php if (!empty($b['heading'])): ?><h2><?= e($b['heading']) ?></h2><?php endif; ?>
  </div>
  <div class="prose"><?= \Radiant\Security\Sanitizer::html((string) $b['html']) ?></div>
</section>
<?php break;
        case 'steps': ?>
<section class="block-section">
  <div><?php if (!empty($b['heading'])): ?><h2><?= e($b['heading']) ?></h2><?php endif; ?></div>
  <?= View::partial('partials/steps', ['items' => $b['items'], 'light' => $light]) ?>
</section>
<?php break;
        case 'cta': ?>
<section class="block-section aside-cta" data-reveal>
  <div><h2><?= e($b['heading']) ?></h2></div>
  <div><p class="lead"><?= e($b['text']) ?></p><a class="btn btn--gold" href="<?= e(url($b['url'])) ?>"><?= e($b['label']) ?> <span class="arr" aria-hidden="true"></span></a></div>
</section>
<?php break;
        case 'tool_sheet': ?>
<section class="block-section block-section--full">
  <?php if (!empty($b['heading'])): ?><div><h2><?= e($b['heading']) ?></h2></div><?php endif; ?>
  <div><?= View::partial('partials/tool_sheet', []) ?></div>
</section>
<?php break;
        case 'radar_cta': ?>
<section class="block-section aside-cta" data-reveal>
  <div><h2><?= e($b['heading'] ?: 'Radarul Radiant') ?></h2></div>
  <div><p class="lead">Opt întrebări despre ce se întâmplă concret în firmă. Rezultatul apare pe ecran, fără să lași adresa de e-mail.</p>
  <a class="btn btn--gold" href="<?= e(url('/radar')) ?>">Pornește diagnosticul <span class="arr" aria-hidden="true"></span></a></div>
</section>
<?php break;
        case 'course_form':
            echo View::partial('partials/course_form', ['heading' => $b['heading'], 'course' => $course ?? null]);
            break;
    endswitch;
endforeach;
