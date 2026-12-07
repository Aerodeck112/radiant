<?php
defined('RADIANT') || exit;
use Radiant\View;
$choices = $s['choices'] ?? [];
$zona = in_array($zona ?? '', array_column($choices, 'key'), true) ? $zona : '';
?>
<section class="section theme-dark reflection" id="reflectie" aria-labelledby="reflectie-title">
  <div class="wrap">
    <div class="section-head" data-reveal>
      <?= View::partial('partials/eyebrow', ['n' => $n ?? '', 'text' => $s['eyebrow'] ?? 'Business Reflection']) ?>
      <h2 id="reflectie-title"><?= title_lines((string) ($s['title'] ?? '')) ?></h2>
    </div>
    <div class="reflection-grid">
      <div>
        <ul class="questions">
          <?php foreach ($s['questions'] ?? [] as $q): ?><li data-reveal><?= e($q['text'] ?? '') ?></li><?php endforeach; ?>
        </ul>
        <?php if (!empty($s['closing'])): ?><p class="closing" data-reveal><?= e($s['closing']) ?></p><?php endif; ?>
      </div>
      <?php if ($choices): ?>
      <div class="ask" data-reveal>
        <div class="ask-mark" aria-hidden="true"><?= View::partial('partials/symbol', ['variant' => 'dark', 'class' => 'symbol--anim symbol--choice']) ?></div>
        <h3 class="ask-title"><?= e($s['ask_title'] ?? '') ?></h3>
        <?php if (!empty($s['ask_text'])): ?><p class="ask-text"><?= e($s['ask_text']) ?></p><?php endif; ?>
        <form class="choices-form" action="<?= e(url('/')) ?>#reflectie" method="get" data-hero>
          <ul class="choices" role="list">
            <?php foreach ($choices as $c): $open = $zona === $c['key']; ?>
            <li>
              <button class="choice-btn<?= $open ? ' is-active' : '' ?>" type="submit" name="zona" value="<?= e($c['key']) ?>"
                      aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="raspuns-<?= e($c['key']) ?>" data-choice="<?= e($c['key']) ?>">
                <span><?= e($c['label']) ?></span><span class="dot" aria-hidden="true"></span>
              </button>
              <div class="choice-answer" id="raspuns-<?= e($c['key']) ?>" <?= $open ? '' : 'hidden' ?> aria-live="polite">
                <span class="label"><?= e($s['answer_label'] ?? t('Ce merită verificat prima dată')) ?></span>
                <p><?= e($c['answer']) ?></p>
                <a class="btn btn--gold btn--small" href="<?= e(url('/radar?alegere=' . $c['key'])) ?>"><?= e($s['continue_label'] ?? t('Continuă diagnosticul')) ?> <span class="arr" aria-hidden="true"></span></a>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        </form>
        <?php if (!empty($s['note'])): ?><p class="hero-note"><?= e($s['note']) ?></p><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
