<?php
defined('RADIANT') || exit;
use Radiant\Diagnostic\Engine;
use Radiant\Diagnostic\Finance;
use Radiant\Security\FormGuard;

$c = $p['c'] ?? ['title' => 'Radarul Radiant', 'lead' => ''];
$values = $values ?? [];
$errors = $errors ?? [];
$def = $def;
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
$steps = 3 + count($byArea);
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="err">' . e($errors[$k]) . '</p>' : '';
$finItem = static function (string $key, string $label, string $hint, array $bands, bool $neg, bool $int) use ($values, $err): string {
    $mode = $values[$key . '_mode'] ?? 'range';
    ob_start(); ?>
    <fieldset class="fin-item" data-fin="<?= e($key) ?>">
      <legend><?= e($label) ?></legend>
      <p class="hint muted small" id="<?= e($key) ?>-hint"><?= e($hint) ?></p>
      <div class="mode-row">
        <?php foreach (['range' => 'Interval', 'exact' => 'Valoare exactă', 'omit' => 'Prefer să omit'] as $m => $l): ?>
          <label><input type="radio" name="<?= e($key) ?>_mode" value="<?= $m ?>"<?= $mode === $m ? ' checked' : '' ?>> <?= e($l) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="mode-pane field" data-pane="range">
        <label for="f-<?= e($key) ?>_range" class="sr-only"><?= e($label) ?>: interval</label>
        <select id="f-<?= e($key) ?>_range" name="<?= e($key) ?>_range" aria-describedby="<?= e($key) ?>-hint" data-bands="<?= e($key) ?>">
          <option value="">Alege intervalul</option>
          <?php foreach ($bands as $b => $info): ?><option value="<?= e($b) ?>"<?= ($values[$key . '_range'] ?? '') === $b ? ' selected' : '' ?>><?= e($info['label']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mode-pane field" data-pane="exact">
        <label for="f-<?= e($key) ?>_exact" class="sr-only"><?= e($label) ?>: valoare exactă</label>
        <input id="f-<?= e($key) ?>_exact" name="<?= e($key) ?>_exact" type="text" inputmode="<?= $neg ? 'text' : 'numeric' ?>" autocomplete="off"
               value="<?= e($values[$key . '_exact'] ?? '') ?>" placeholder="<?= $int ? 'de exemplu 12' : ($neg ? 'de exemplu 250.000 sau -40.000' : 'de exemplu 1.250.000') ?>" aria-describedby="<?= e($key) ?>-hint">
      </div>
      <?= $err($key) ?>
    </fieldset>
    <?php return (string) ob_get_clean();
};
?>
<section class="page-hero theme-dark section--tight">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="Fir de navigare"><ol><li><a href="<?= e(url('/')) ?>">Acasă</a></li><li aria-current="page">Radarul Radiant</li></ol></nav>
    <p class="eyebrow">Diagnostic de aproximativ două minute</p>
    <h1><?= e($c['title'] ?: 'Radarul Radiant') ?></h1>
    <?php if (($c['lead'] ?? '') !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
    <?php if (!empty($preview)): ?><p class="alert alert--err">Previzualizare a versiunii <?= (int) $v['version'] ?> (ciornă). Rezultatele nu se salvează și nu se contorizează.</p><?php endif; ?>
  </div>
</section>
<section class="section theme-dark" aria-label="Diagnostic">
  <div class="wrap">
    <div id="dx-root" class="dx">
      <?php if ($errors): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><strong>Mai sunt câteva răspunsuri de completat.</strong> Le-am marcat mai jos.</div>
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
          <legend><?= e($def['intro']['title'] ?? 'Două minute despre cum funcționează firma ta') ?></legend>
          <p class="lead"><?= e($def['intro']['text'] ?? '') ?></p>
          <p class="dx-note"><?= e($def['intro']['privacy'] ?? '') ?></p>
          <?php if ($first !== ''): ?><p class="muted" data-first-note>Am păstrat alegerea din primul ecran: <strong><?= e(['vanzari' => 'Vânzările', 'decizii' => 'Deciziile', 'livrare' => 'Livrarea', 'nimic' => 'Nimic important'][$first] ?? '') ?></strong>.</p><?php endif; ?>
        </fieldset>

        <fieldset class="dx-step" data-step="1">
          <legend>Despre firmă și rolul tău</legend>
          <div class="form">
            <div class="field">
              <label for="f-industry">Domeniul de activitate</label>
              <select id="f-industry" name="industry">
                <option value="">Alege domeniul</option>
                <?php foreach (Engine::INDUSTRIES as $i): ?><option<?= ($values['industry'] ?? '') === $i ? ' selected' : '' ?>><?= e($i) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="f-role">Rolul tău</label>
              <select id="f-role" name="role" data-role>
                <option value="">Alege rolul</option>
                <?php foreach (Engine::ROLES as $k => $l): ?><option value="<?= e($k) ?>"<?= ($values['role'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
              </select>
            </div>
            <fieldset class="plain field">
              <legend>Despre ce răspunzi la întrebările despre practici?</legend>
              <p class="hint">Într-o companie mare poți răspunde pentru propria divizie. Cifrele financiare rămân ale companiei.</p>
              <div class="mode-row">
                <?php foreach (Engine::SCOPES as $k => $l): ?>
                  <label><input type="radio" name="scope" value="<?= e($k) ?>"<?= ($values['scope'] ?? 'company') === $k ? ' checked' : '' ?> data-scope> <?= e($l) ?></label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          </div>
        </fieldset>

        <fieldset class="dx-step" data-step="2">
          <legend>Cifrele firmei, pentru un singur an</legend>
          <p class="dx-note"><?= e($def['finance_intro'] ?? '') ?></p>
          <div class="inline-2">
            <div class="field">
              <label for="f-fin_year">Anul la care se referă cifrele</label>
              <select id="f-fin_year" name="fin_year">
                <?php for ($y = $year; $y >= $year - 5; $y--): ?><option value="<?= $y ?>"<?= (int) ($values['fin_year'] ?? $year - 1) === $y ? ' selected' : '' ?>><?= $y ?><?= $y === $year ? ' (an în curs)' : '' ?></option><?php endfor; ?>
              </select>
            </div>
            <fieldset class="plain field">
              <legend>Moneda</legend>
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
        <fieldset class="dx-step" data-step="<?= $si++ ?>">
          <legend><span class="area-tag"><?= e($def['areas'][$area]['label'] ?? $area) ?></span><br><?= e(['vanzari' => 'Cum se urmăresc vânzările', 'livrare' => 'Cum se predă și se livrează', 'decizii' => 'Cum se iau și se urmăresc deciziile', 'masurare' => 'Cum se măsoară rezultatele'][$area] ?? ($def['areas'][$area]['label'] ?? '')) ?></legend>
          <?php foreach ($qs as $q): $qid = $q['id']; $cur = $values['q'][$qid] ?? ''; ?>
          <fieldset class="q-block" id="f-q_<?= e($qid) ?>">
            <legend<?= $variants($q['text']) ?>><?= e($t($q['text'])) ?></legend>
            <div class="opts">
              <?php foreach ($q['options'] as $o): ?>
                <label class="opt"><input type="radio" name="q[<?= e($qid) ?>]" value="<?= e($o['id']) ?>"<?= $cur === $o['id'] ? ' checked' : '' ?>><span class="mark" aria-hidden="true"></span><span<?= $variants($o['label']) ?>><?= e($t($o['label'])) ?></span></label>
              <?php endforeach; ?>
              <label class="opt opt--nk"><input type="radio" name="q[<?= e($qid) ?>]" value="<?= Engine::UNKNOWN ?>"<?= $cur === Engine::UNKNOWN ? ' checked' : '' ?>><span class="mark" aria-hidden="true"></span><span>Nu știu sau nu se aplică</span></label>
            </div>
            <?= $err('q_' . $qid) ?>
          </fieldset>
          <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>

        <div class="dx-nav">
          <button type="button" class="btn btn--ghost" data-back hidden>Înapoi</button>
          <button type="button" class="btn btn--gold" data-next hidden>Continuă <span class="arr" aria-hidden="true"></span></button>
          <button type="submit" class="btn btn--gold" data-submit>Vezi rezultatul <span class="arr" aria-hidden="true"></span></button>
        </div>
      </form>
      <div id="dx-result" tabindex="-1"></div>
    </div>
  </div>
</section>
