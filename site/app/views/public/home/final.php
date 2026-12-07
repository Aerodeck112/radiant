<?php
defined('RADIANT') || exit;
use Radiant\View;
?>
<section class="section theme-dark section-final" aria-labelledby="final-title">
  <div class="wrap cta-band">
    <div data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Let’s Talk Business']) ?>
      <h2 id="final-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
      <p class="lead"><?= e($s['text'] ?? '') ?></p>
    </div>
    <div class="btn-row" data-reveal>
      <a class="btn btn--gold" href="<?= e(url('/contact')) ?>"><?= e($s['primary_label'] ?? t('Programează o discuție strategică')) ?> <span class="arr" aria-hidden="true"></span></a>
      <a class="btn btn--ghost" href="<?= e(url('/radar')) ?>"><?= e($s['secondary_label'] ?? t('Începe diagnoza companiei tale')) ?></a>
    </div>
  </div>
</section>
