<?php
/** Maturity Assessment: formularul (6 dimensiuni × 3 practici) și rezultatul, calculat pe server. */
defined('RADIANT') || exit;
use Radiant\Lab\Maturity;
use Radiant\View;

$answers = $answers ?? [];
$errors = $errors ?? [];
$r = $result ?? null;
$nItems = Maturity::count();
$eb = static fn(string $n, string $text): string => '<p class="eyebrow"><span class="eb-n">' . e($n) . '</span><span class="eb-sep" aria-hidden="true">/</span><span>' . e($text) . '</span></p>';
?>
<?= View::partial('public/lab/hero', [
    'name' => 'Maturity Assessment',
    'title' => t('Cât de matur este|sistemul de management?'),
    'lead' => t('Optsprezece practici, grupate în șase dimensiuni. Pentru fiecare alegi cât de organizată este în firma ta. Rezultatul: un indice de maturitate, profilul pe dimensiuni și primul pas pentru dimensiunea cea mai slabă.'),
    'facts' => [[$nItems, t('practici evaluate')], [count(Maturity::DIMENSIONS), t('dimensiuni')], ['~5', t('minute')], ['0', t('date salvate')]],
]) ?>

<section class="section theme-dark dx-section" aria-label="<?= e(t('Evaluarea maturității')) ?>">
  <div class="wrap dx-layout">
    <aside class="dx-aside">
      <p class="eyebrow" lang="en">Dimensions</p>
      <ol class="dx-steps" role="list">
        <?php $i = 0; foreach (Maturity::DIMENSIONS as $k => $d): $i++; ?>
          <li><span class="dx-steps-n"><?= sprintf('%02d', $i) ?></span><a href="#dim-<?= e($k) ?>"><?= e(t($d['label'])) ?></a></li>
        <?php endforeach; ?>
      </ol>
      <p class="dx-aside-note"><?= e(t('Răspunsurile nu se salvează. Rezultatul se calculează când trimiți formularul și apare doar pe ecranul tău.')) ?></p>
    </aside>
    <div class="dx">
      <?php if (!empty($limited)): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><?= e(t('Ai calculat de multe ori într-un timp scurt. Încearcă din nou peste o oră.')) ?></div>
      <?php endif; ?>

      <?php if ($r !== null): ?>
      <div class="result lab-result" id="rezultat">
        <div class="result-head">
          <p class="eyebrow" lang="en">Maturity Assessment · <?= e(t('Rezultatul tău')) ?></p>
          <?php if ($r['index'] === null): ?>
            <h2 tabindex="-1" data-focus><?= e(t('Indicele nu poate fi calculat')) ?></h2>
            <p class="lead"><?= e(t('Ai ales „Nu știu” la toate practicile. Faptul că nu știi cum funcționează aceste practici este, în sine, o informație utilă: merită aflat de la cei care le aplică.')) ?></p>
          <?php else: ?>
            <h2 tabindex="-1" data-focus><?= e(t('Indicele de maturitate:')) ?> <span class="lab-big" data-maturity-index><?= (int) $r['index'] ?></span> <span class="lab-of"><?= e(t('din 100')) ?></span></h2>
          <?php endif; ?>
        </div>
        <?php if ($r['index'] !== null): $w = $r['dimensions'][$r['weakest']]; ?>
        <div class="result-card">
          <div class="result-block result-block--lead">
            <?= $eb('01', t('Nivel general')) ?>
            <p class="big"><?= e(t($r['level_label'])) ?></p>
            <p class="muted"><?= e(t(Maturity::SCALE[max(1, min(4, (int) round($r['level'])))][1])) ?></p>
          </div>
          <div class="result-grid">
            <div class="result-block">
              <?= $eb('02', $r['even'] ? t('Dimensiuni la același nivel') : t('Dimensiunea cea mai slabă')) ?>
              <p><strong data-weakest><?= e(t($w['label'])) ?></strong> · <?= e(t($w['level_label'])) ?></p>
              <?php if ($r['even']): ?><p class="muted small"><?= e(t('Toate dimensiunile au același nivel. Am ales prima din listă pentru primul pas.')) ?></p><?php endif; ?>
            </div>
            <div class="result-block">
              <?= $eb('03', t('Primul pas, în 30 de zile')) ?>
              <p><?= e(t($w['step'])) ?></p>
            </div>
          </div>
          <?php if ($r['strongest'] !== null): ?>
          <div class="result-block"><?= $eb('04', t('Punct de sprijin')) ?><p><?= e(t('{d} este dimensiunea cea mai organizată. Regulile care funcționează aici pot fi un model pentru celelalte.', ['{d}' => t($r['dimensions'][$r['strongest']]['label'])])) ?></p></div>
          <?php endif; ?>
          <?php if ($r['unknown'] > 0 || $r['missing_dims']): ?>
          <div class="result-block"><?= $eb('!', t('De reținut')) ?>
            <?php if ($r['unknown'] > 0): ?><p><?= e(t('Ai ales „Nu știu” la {n} din {m} practici; ele nu intră în calcul.', ['{n}' => $r['unknown'], '{m}' => $nItems])) ?></p><?php endif; ?>
            <?php if ($r['missing_dims']): ?><p><?= e(t('Fără niciun răspuns, nu intră în indice:')) ?> <?= e(implode(', ', array_map(static fn($k) => t(Maturity::DIMENSIONS[$k]['label']), $r['missing_dims']))) ?>.</p><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="radar-wrap">
          <?= View::partial('partials/maturity_chart', ['axes' => array_values(array_map(static fn($d) => ['label' => t($d['short']), 'value' => $d['level']], $r['dimensions']))]) ?>
          <div>
            <?= $eb('05', t('Profilul pe dimensiuni')) ?>
            <ul class="area-levels" data-dimensions>
              <?php foreach ($r['dimensions'] as $d): ?>
                <li><span><?= e(t($d['label'])) ?></span><span class="lvl"><?= $d['level'] === null ? e(t('fără răspuns')) : fmt_num($d['level'], 1) . ' / 4' ?></span>
                  <svg class="meter" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="meter-bg" width="100" height="4"/><rect class="meter-fill" width="<?= $d['level'] === null ? 0 : round($d['level'] / 4 * 100) ?>" height="4"/></svg>
                  <span class="lvl"><?= e(t($d['level_label'])) ?></span></li>
              <?php endforeach; ?>
            </ul>
            <p class="muted small"><?= e(t('Indicele descrie cât de organizate și verificate sunt practicile, după răspunsurile tale. Nu este un scor de performanță și nu compară firma cu alte firme.')) ?></p>
          </div>
        </div>
        <?php endif; ?>
        <div class="lab-next">
          <a class="btn btn--gold" href="<?= e(url('/contact')) ?>"><?= e(t('Discută cu un reprezentant Radiant Consulting')) ?> <span class="arr" aria-hidden="true"></span></a>
          <a class="btn btn--ghost" href="<?= e(url('/radar')) ?>"><?= e(t('Fă și Radarul Radiant')) ?></a>
          <a class="link-arrow" href="#evaluare"><?= e(t('Modifică răspunsurile')) ?></a>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><strong><?= e(t('Mai sunt practici fără răspuns.')) ?></strong> <?= e(t('Le-am marcat mai jos. Dacă nu știi, alege „Nu știu”.')) ?></div>
      <?php endif; ?>

      <form id="evaluare" class="lab-form" method="post" action="<?= e(url('/business-lab/maturitate')) ?>" novalidate>
        <div class="lab-scale">
          <p class="eyebrow"><?= e(t('Scara')) ?></p>
          <ol role="list">
            <?php foreach (Maturity::SCALE as $v => [$label, $desc]): ?>
              <li><span class="dx-how-n"><?= $v ?></span><span><strong><?= e(t($label)) ?></strong><br><span class="muted"><?= e(t($desc)) ?></span></span></li>
            <?php endforeach; ?>
          </ol>
        </div>
        <?php $i = 0; foreach (Maturity::DIMENSIONS as $k => $d): $i++; ?>
        <fieldset class="dx-step" id="dim-<?= e($k) ?>">
          <legend><span class="area-tag"><span class="eb-n"><?= sprintf('%02d', $i) ?></span> / <?= e(t('Dimensiunea')) ?></span><?= e(t($d['label'])) ?></legend>
          <?php foreach ($d['items'] as $id => $text): $ans = $answers[$id] ?? ''; ?>
          <fieldset class="q-block" id="f-a_<?= e($id) ?>"<?= isset($errors[$id]) ? ' aria-describedby="err-' . e($id) . '"' : '' ?>>
            <legend><?= e(t($text)) ?></legend>
            <div class="opts opts--scale">
              <?php foreach (Maturity::SCALE as $v => [$label]): ?>
                <label class="opt"><input type="radio" name="a[<?= e($id) ?>]" value="<?= $v ?>"<?= $ans === (string) $v ? ' checked' : '' ?>><span class="mark" aria-hidden="true"></span><span><span class="opt-n" aria-hidden="true"><?= $v ?></span> <?= e(t($label)) ?></span></label>
              <?php endforeach; ?>
              <label class="opt opt--nk"><input type="radio" name="a[<?= e($id) ?>]" value="<?= Maturity::UNKNOWN ?>"<?= $ans === Maturity::UNKNOWN ? ' checked' : '' ?>><span class="mark" aria-hidden="true"></span><span><?= e(t('Nu știu')) ?></span></label>
            </div>
            <?php if (isset($errors[$id])): ?><p class="err" id="err-<?= e($id) ?>"><?= e(t($errors[$id])) ?></p><?php endif; ?>
          </fieldset>
          <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
        <div class="dx-nav">
          <p class="dx-aside-note"><?= e(t('Nu se salvează nimic. Fără cont și fără adresă de e-mail.')) ?></p>
          <button type="submit" class="btn btn--gold"><?= e(t('Calculează maturitatea')) ?> <span class="arr" aria-hidden="true"></span></button>
        </div>
      </form>
    </div>
  </div>
</section>
