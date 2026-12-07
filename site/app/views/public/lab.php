<?php
/** Radiant Business Lab: instrumentele (din setările primei pagini), Business Diagnostic și instrumentul de lucru publicat. */
defined('RADIANT') || exit;
use Radiant\View;
$c = $p['c'];
$lab = $home['lab'] ?? [];
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li aria-current="page"><?= e($c['title']) ?></li></ol></nav>
    <p class="eyebrow" lang="en"><?= e(t('Radiant Business Lab')) ?></p>
    <h1><?= title_lines((string) (($c['title_lines'] ?? '') ?: $c['title'])) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-ivory2 lab" aria-labelledby="instr-title">
  <div class="wrap">
    <h2 id="instr-title" class="sr-only"><?= e(t('Instrumentele Business Lab')) ?></h2>
    <?= View::partial('public/home/lab_tools', ['tools' => $lab['tools'] ?? []]) ?>
    <?php if (!empty($lab['note'])): ?><p class="muted small-note section-foot"><?= e($lab['note']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-dark" aria-labelledby="diag-title">
  <div class="wrap radar-wrap">
    <div data-reveal>
      <p class="eyebrow" lang="en"><?= e(t('Business Diagnostic')) ?></p>
      <h2 id="diag-title"><span class="line"><?= e(t('Radarul Radiant:')) ?></span> <span class="line"><?= e(t('ce merită verificat prima dată')) ?></span></h2>
      <p class="lead"><?= e(t('Opt întrebări despre vânzări, livrare, decizii și măsurarea rezultatelor. Rezultatul apare pe ecran, cu o acțiune concretă pentru următoarele 7 zile. Fără cont și fără adresă de e-mail.')) ?></p>
      <a class="btn btn--gold" href="<?= e(url('/radar')) ?>"><?= e(t('Începe diagnoza companiei')) ?> <span class="arr" aria-hidden="true"></span></a>
    </div>
    <?= View::partial('partials/radar_chart', ['areas' => null]) ?>
  </div>
</section>
<section class="section theme-ivory" aria-labelledby="fisa-title">
  <div class="wrap split">
    <div data-reveal>
      <p class="eyebrow"><?= e(t('Instrument de lucru')) ?></p>
      <h2 id="fisa-title"><span class="line"><?= e(t('Fișa de urmărire')) ?></span> <span class="line"><?= e(t('a ofertelor')) ?></span></h2>
    </div>
    <div data-reveal>
      <p class="lead"><?= e(t('Un instrument simplu pe care îl implementăm des: fiecare ofertă are un responsabil, o acțiune următoare și un termen. Exemplul completat folosește date demonstrative.')) ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/instrumente/fisa-urmarire-oferte')) ?>"><?= e(t('Vezi fișa și regulile de folosire')) ?> <span class="arr" aria-hidden="true"></span></a>
    </div>
  </div>
</section>
<?php if ($c['blocks']): ?>
<section class="section theme-ivory">
  <div class="wrap"><?= View::partial('partials/blocks', ['blocks' => $c['blocks'], 'light' => true]) ?></div>
</section>
<?php endif; ?>
