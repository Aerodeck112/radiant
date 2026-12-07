<?php
defined('RADIANT') || exit;
use Radiant\Diagnostic\Engine;
use Radiant\Diagnostic\Finance;
use Radiant\Security\FormGuard;
use Radiant\View;

$c = $p['c'] ?? ['title' => t('Radarul Radiant'), 'lead' => ''];
$values = $values ?? [];
$errors = $errors ?? [];
$t = static fn($x) => Engine::t($x, 'default');
$variants = static function ($x): string {
    if (!is_array($x)) {
        return '';
    }
    $v = array_filter(['solo' => $x['solo'] ?? '', 'department' => $x['department'] ?? ''], static fn($s) => $s !== '');
    return $v ? ' data-variants="' . e(json_script(['default' => $x['default'] ?? ''] + $v)) . '"' : '';
};
$year = (int) gmdate('Y');
$cur = $values['fin_currency'] ?? 'RON';
$byArea = [];
foreach ($def['questions'] as $q) {
    $byArea[$q['area']][] = $q;
}
$nQ = count($def['questions']);
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="err">' . e($errors[$k]) . '</p>' : '';
$finItem = static function (string $key, string $label, string $hint, array $bands, bool $neg, bool $int) use ($values, $err): string {
    $mode = $values[$key . '_mode'] ?? 'range';
    $ph = $int ? t('de exemplu 12') : ($neg ? t('de exemplu 250.000 sau -40.000') : t('de exemplu 1.250.000'));
    ob_start(); ?>
    <fieldset class="fin-item" data-fin="<?= e($key) ?>">
      <legend><?= e(t($label)) ?></legend>
      <p class="hint muted small" id="<?= e($key) ?>-hint"><?= e(t($hint)) ?></p>
      <div class="mode-row">
        <?php foreach (['range' => 'Interval', 'exact' => 'Valoare exactă', 'omit' => 'Prefer să omit'] as $m => $l): ?>
          <label><input type="radio" name="<?= e($key) ?>_mode" value="<?= $m ?>"<?= $mode === $m ? ' checked' : '' ?>> <?= e(t($l)) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="mode-pane field" data-pane="range">
        <label for="f-<?= e($key) ?>_range" class="sr-only"><?= e(t($label)) ?>: <?= e(t('interval')) ?></label>
        <select id="f-<?= e($key) ?>_range" name="<?= e($key) ?>_range" aria-describedby="<?= e($key) ?>-hint" data-bands="<?= e($key) ?>">
          <option value=""><?= e(t('Alege intervalul')) ?></option>
          <?php foreach ($bands as $b => $info): ?><option value="<?= e($b) ?>"<?= ($values[$key . '_range'] ?? '') === $b ? ' selected' : '' ?>><?= e($info['label']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mode-pane field" data-pane="exact">
        <label for="f-<?= e($key) ?>_exact" class="sr-only"><?= e(t($label)) ?>: <?= e(t('valoare exactă')) ?></label>
        <input id="f-<?= e($key) ?>_exact" name="<?= e($key) ?>_exact" type="text" inputmode="<?= $neg ? 'text' : 'numeric' ?>" autocomplete="off"
               value="<?= e($values[$key . '_exact'] ?? '') ?>" placeholder="<?= e($ph) ?>" aria-describedby="<?= e($key) ?>-hint">
      </div>
      <?= $err($key) ?>
    </fieldset>
    <?php return (string) ob_get_clean();
};
// Pașii: pornire, firmă, cifre, apoi câte unul pentru fiecare zonă.
$stepNames = [t('Pornire'), t('Firma și rolul tău'), t('Cifrele firmei')];
foreach (array_keys($byArea) as $a) {
    $stepNames[] = $def['areas'][$a]['label'] ?? $a;
}
$areaTitles = ['vanzari' => 'Cum se urmăresc vânzările', 'livrare' => 'Cum se predă și se livrează', 'decizii' => 'Cum se iau și se urmăresc deciziile', 'masurare' => 'Cum se măsoară rezultatele'];
$firstNames = ['vanzari' => 'Vânzările', 'decizii' => 'Deciziile', 'livrare' => 'Livrarea', 'nimic' => 'Nimic important'];
// Titlul: „Business Diagnostic: Radarul Radiant” → două rânduri, al doilea auriu (ca manifestul de pe prima pagină).
$title = (string) ($c['title'] ?: t('Radarul Radiant'));
$tl = trim((string) ($c['title_lines'] ?? ''));
?>
<section class="hero dx-hero theme-dark" aria-labelledby="dx-title">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li><a href="<?= e(url('/business-lab')) ?>">Business Lab</a></li><li aria-current="page"><?= e($def['title'] ?? t('Radarul Radiant')) ?></li></ol></nav>
      <p class="eyebrow" lang="en">Business Diagnostic</p>
      <h1 id="dx-title">
        <?php if ($tl !== ''): ?><?= title_lines($tl) ?>
        <?php elseif (str_contains($title, ': ')): [$a, $b] = explode(': ', $title, 2); ?><span class="line"><?= e($a) ?>:</span> <span class="line dx-accent"><?= e($b) ?></span>
        <?php else: ?><?= e($title) ?><?php endif; ?>
      </h1>
      <?php if (($c['lead'] ?? '') !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
      <ul class="dx-facts" role="list">
        <li><strong><?= (int) $nQ ?></strong><span><?= e(t('întrebări despre practici')) ?></span></li>
        <li><strong><?= count($def['areas']) ?></strong><span><?= e(t('zone ale firmei')) ?></span></li>
        <li><strong>~2</strong><span><?= e(t('minute')) ?></span></li>
        <li><strong>0</strong><span><?= e(t('date cerute pentru rezultat')) ?></span></li>
      </ul>
      <?php if (!empty($preview)): ?><p class="alert alert--err"><?= e(t('Previzualizare a versiunii {n} (ciornă). Rezultatele nu se salvează și nu se contorizează.', ['{n}' => (int) $v['version']])) ?></p><?php endif; ?>
    </div>
    <div class="hero-visual dx-hero-visual" aria-hidden="true">
      <?= View::partial('partials/radar_chart', ['areas' => null, 'caption' => false]) ?>
    </div>
  </div>
</section>

<section class="section theme-dark dx-section" aria-label="<?= e(t('Diagnostic')) ?>">
  <div class="wrap dx-layout">
    <aside class="dx-aside">
      <p class="eyebrow" lang="en">Steps</p>
      <ol class="dx-steps" role="list" data-step-list>
        <?php foreach ($stepNames as $i => $n): ?>
          <li data-step-nav="<?= $i ?>"<?= $i === 0 ? ' aria-current="step"' : '' ?>><span class="dx-steps-n"><?= sprintf('%02d', $i + 1) ?></span><span><?= e($n) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <p class="dx-aside-note"><?= e(t('Răspunsurile rămân în browserul tău. Nu se salvează nimic până nu alegi tu.')) ?></p>
    </aside>
    <div id="dx-root" class="dx">
      <?php if ($errors): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><strong><?= e(t('Mai sunt câteva răspunsuri de completat.')) ?></strong> <?= e(t('Le-am marcat mai jos.')) ?></div>
      <?php endif; ?>
      <div class="dx-progress" data-progress hidden>
        <div class="dx-bar" aria-hidden="true"><span></span></div>
        <span class="dx-count" aria-live="polite" data-count></span>
      </div>
      <form id="dx" method="post" action="<?= e(url('/radar/rezultat')) ?>" data-dx data-event-url="<?= e(url('/radar/eveniment')) ?>" novalidate>
        <?= FormGuard::fields('radar') ?>
        <?php if (!empty($preview)): ?><input type="hidden" name="versiune" value="<?= (int) $v['id'] ?>"><?php endif; ?>
        <input type="hidden" name="first_choice" value="<?= e($first) ?>" data-first>

        <fieldset class="dx-step" data-step="0">
          <legend><span class="area-tag"><span class="eb-n">01</span> / <?= e(t('Pornire')) ?></span><?= e($def['intro']['title'] ?? t('Două minute despre cum funcționează firma ta')) ?></legend>
          <p class="lead"><?= e($def['intro']['text'] ?? '') ?></p>
          <ol class="dx-how" role="list">
            <li><span class="dx-how-n">01</span><span><?= e(t('Câteva date despre firmă și rolul tău.')) ?></span></li>
            <li><span class="dx-how-n">02</span><span><?= e(t('Cifrele firmei, pe intervale. Le poți omite.')) ?></span></li>
            <li><span class="dx-how-n">03</span><span><?= e(t('{n} întrebări despre ce se întâmplă concret în firmă.', ['{n}' => $nQ])) ?></span></li>
            <li><span class="dx-how-n">04</span><span><?= e(t('Rezultatul: o observație, o prioritate și o acțiune pentru următoarele 7 zile.')) ?></span></li>
          </ol>
          <p class="dx-note"><?= e($def['intro']['privacy'] ?? '') ?></p>
          <?php if ($first !== ''): ?><p class="muted" data-first-note><?= e(t('Am păstrat alegerea din primul ecran:')) ?> <strong><?= e(t($firstNames[$first] ?? '')) ?></strong>.</p><?php endif; ?>
        </fieldset>

        <fieldset class="dx-step" data-step="1">
          <legend><span class="area-tag"><span class="eb-n">02</span> / <?= e(t('Firma și rolul tău')) ?></span><?= e(t('Despre firmă și rolul tău')) ?></legend>
          <div class="form">
            <div class="field">
              <label for="f-industry"><?= e(t('Domeniul de activitate')) ?></label>
              <select id="f-industry" name="industry">
                <option value=""><?= e(t('Alege domeniul')) ?></option>
                <?php foreach (Engine::INDUSTRIES as $i): ?><option value="<?= e($i) ?>"<?= ($values['industry'] ?? '') === $i ? ' selected' : '' ?>><?= e(t($i)) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="f-role"><?= e(t('Rolul tău')) ?></label>
              <select id="f-role" name="role" data-role>
                <option value=""><?= e(t('Alege rolul')) ?></option>
                <?php foreach (Engine::ROLES as $k => $l): ?><option value="<?= e($k) ?>"<?= ($values['role'] ?? '') === $k ? ' selected' : '' ?>><?= e(t($l)) ?></option><?php endforeach; ?>
              </select>
            </div>
            <fieldset class="plain field">
              <legend><?= e(t('Despre ce răspunzi la întrebările despre practici?')) ?></legend>
              <p class="hint"><?= e(t('Într-o companie mare poți răspunde pentru propria divizie. Cifrele financiare rămân ale companiei.')) ?></p>
              <div class="mode-row">
                <?php foreach (Engine::SCOPES as $k => $l): ?>
                  <label><input type="radio" name="scope" value="<?= e($k) ?>"<?= ($values['scope'] ?? 'company') === $k ? ' checked' : '' ?> data-scope> <?= e(t($l)) ?></label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          </div>
        </fieldset>

        <fieldset class="dx-step" data-step="2">
          <legend><span class="area-tag"><span class="eb-n">03</span> / <?= e(t('Cifrele firmei')) ?></span><?= e(t('Cifrele firmei, pentru un singur an')) ?></legend>
          <p class="dx-note"><?= e($def['finance_intro'] ?? '') ?></p>
          <div class="inline-2">
            <div class="field">
              <label for="f-fin_year"><?= e(t('Anul la care se referă cifrele')) ?></label>
              <select id="f-fin_year" name="fin_year">
                <?php for ($y = $year; $y >= $year - 5; $y--): ?><option value="<?= $y ?>"<?= (int) ($values['fin_year'] ?? $year - 1) === $y ? ' selected' : '' ?>><?= $y ?><?= $y === $year ? ' ' . e(t('(an în curs)')) : '' ?></option><?php endfor; ?>
              </select>
            </div>
            <fieldset class="plain field">
              <legend><?= e(t('Moneda')) ?></legend>
              <div class="mode-row">
                <?php foreach (Finance::CURRENCIES as $cc): ?><label><input type="radio" name="fin_currency" value="<?= $cc ?>"<?= $cur === $cc ? ' checked' : '' ?> data-currency> <?= $cc ?></label><?php endforeach; ?>
              </div>
            </fieldset>
          </div>
          <div class="fin-grid">
            <?= $finItem('rev', 'Cifra de afaceri anuală', 'Totalul vânzărilor din anul ales, fără TVA.', Finance::revenueBands($cur), false, false) ?>
            <?= $finItem('prof', 'Profitul net anual', 'Dacă firma a avut pierdere, alege un interval cu pierdere sau scrie valoarea cu minus.', Finance::profitBands($cur), true, false) ?>
            <?= $finItem('emp', 'Numărul mediu de angajați în același an', 'Poți alege „Niciun angajat” dacă lucrezi singur sau doar cu colaboratori.', Finance::employeeBands(), false, true) ?>
          </div>
          <script type="application/json" id="dx-bands"><?= json_script(['RON' => ['rev' => Finance::revenueBands('RON'), 'prof' => Finance::profitBands('RON')], 'EUR' => ['rev' => Finance::revenueBands('EUR'), 'prof' => Finance::profitBands('EUR')]]) ?></script>
        </fieldset>

        <?php $si = 3; foreach ($byArea as $area => $qs): ?>
        <fieldset class="dx-step" data-step="<?= $si ?>">
          <legend><span class="area-tag"><span class="eb-n"><?= sprintf('%02d', $si + 1) ?></span> / <?= e($def['areas'][$area]['label'] ?? $area) ?></span><?= e(isset($areaTitles[$area]) ? t($areaTitles[$area]) : ($def['areas'][$area]['label'] ?? '')) ?></legend>
          <?php $si++; foreach ($qs as $q): $qid = $q['id']; $ans = $values['q'][$qid] ?? ''; ?>
          <fieldset class="q-block" id="f-q_<?= e($qid) ?>">
            <legend<?= $variants($q['text']) ?>><?= e($t($q['text'])) ?></legend>
            <div class="opts">
              <?php foreach ($q['options'] as $o): ?>
                <label class="opt"><input type="radio" name="q[<?= e($qid) ?>]" value="<?= e($o['id']) ?>"<?= $ans === $o['id'] ? ' checked' : '' ?>><span class="mark" aria-hidden="true"></span><span<?= $variants($o['label']) ?>><?= e($t($o['label'])) ?></span></label>
              <?php endforeach; ?>
              <label class="opt opt--nk"><input type="radio" name="q[<?= e($qid) ?>]" value="<?= Engine::UNKNOWN ?>"<?= $ans === Engine::UNKNOWN ? ' checked' : '' ?>><span class="mark" aria-hidden="true"></span><span><?= e(t('Nu știu sau nu se aplică')) ?></span></label>
            </div>
            <?= $err('q_' . $qid) ?>
          </fieldset>
          <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>

        <div class="dx-nav">
          <button type="button" class="btn btn--ghost" data-back hidden><?= e(t('Înapoi')) ?></button>
          <button type="button" class="btn btn--gold" data-next hidden><?= e(t('Continuă')) ?> <span class="arr" aria-hidden="true"></span></button>
          <button type="submit" class="btn btn--gold" data-submit><?= e(t('Vezi rezultatul')) ?> <span class="arr" aria-hidden="true"></span></button>
        </div>
      </form>
      <div id="dx-result" tabindex="-1"></div>
    </div>
  </div>
</section>
