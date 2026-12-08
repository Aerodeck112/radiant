<?php
/** Business Benchmark: formularul și comparația cu media sectorului (Eurostat, România), calculată pe server. */
defined('RADIANT') || exit;
use Radiant\Lab\Benchmark;
use Radiant\View;

$d = Benchmark::data();
$form = $form ?? null;
$r = $result ?? null;
$values = $form['values'] ?? ['sector' => '', 'persons' => '', 'turnover' => '', 'personnel' => '', 'ebitda' => '', 'currency' => 'RON'];
$errors = $form['errors'] ?? [];
$year = (int) $d['year'];
$rate = (float) $d['eur_ron'];
$src = $d['source'] ?? [];
$field = static function (string $k, string $label, string $hint, string $ph, bool $optional = false) use ($values, $errors): string {
    $id = 'f-' . $k;
    $desc = trim($id . '-hint' . (isset($errors[$k]) ? ' ' . $id . '-err' : ''));
    ob_start(); ?>
    <div class="field">
      <label for="<?= $id ?>"><?= e(t($label)) ?><?= $optional ? ' <span class="muted">(' . e(t('opțional')) . ')</span>' : '' ?></label>
      <p class="hint" id="<?= $id ?>-hint"><?= e(t($hint)) ?></p>
      <input id="<?= $id ?>" name="<?= $k ?>" type="text" inputmode="<?= $k === 'persons' ? 'numeric' : 'decimal' ?>" autocomplete="off" value="<?= e($values[$k] ?? '') ?>" placeholder="<?= e(t($ph)) ?>" aria-describedby="<?= e($desc) ?>"<?= isset($errors[$k]) ? ' aria-invalid="true"' : '' ?>>
      <?php if (isset($errors[$k])): ?><p class="err" id="<?= $id ?>-err"><?= e(t($errors[$k])) ?></p><?php endif; ?>
    </div>
    <?php return (string) ob_get_clean();
};
// Valorile pe persoană se afișează în moneda aleasă (mii EUR → RON la cursul mediu al anului de referință).
$showCur = $r['currency'] ?? 'RON';
$fmtVal = static function (?float $v, string $unit) use ($showCur, $rate): string {
    if ($v === null) {
        return '—';
    }
    if ($unit === 'pct') {
        return ($v < 0 ? '−' : '') . fmt_num(abs($v), 1) . '%';
    }
    $x = $v * 1000 * ($showCur === 'EUR' ? 1 : $rate);
    return fmt_num(round($x, -2), 0) . ' ' . $showCur;
};
$posLabel = ['below' => 'Sub media sectorului', 'near' => 'Apropiat de media sectorului', 'above' => 'Peste media sectorului'];
$levelText = static function (array $ref, string $sector, string $size): string {
    $sameCode = $ref['code'] === $sector;
    $what = $sameCode ? t('aceeași activitate') : t('secțiunea {s}', ['{s}' => $ref['code'] . ' · ' . Benchmark::label($ref['code'])]);
    return t('Eurostat nu publică valoarea pentru activitatea și mărimea alese; comparația folosește {w}, {z}.', ['{w}' => $what, '{z}' => Benchmark::sizeLabel($ref['size'])]);
};
?>
<?= View::partial('public/lab/hero', [
    'name' => 'Business Benchmark',
    'title' => t('Cum arată firma ta|față de sectorul ei?'),
    'lead' => t('Compari patru indicatori ai firmei cu media firmelor din aceeași activitate și de aceeași mărime din România. Datele sunt oficiale, de la Eurostat, pentru anul {y}.', ['{y}' => $year]),
    'facts' => [[count(array_filter(array_keys($d['sectors']), static fn($c) => strlen($c) > 1)), t('activități CAEN')], ['5', t('clase de mărime')], [(string) $year, t('anul datelor')], ['0', t('date salvate')]],
]) ?>

<section class="section theme-dark dx-section" aria-label="<?= e(t('Comparație cu sectorul')) ?>">
  <div class="wrap dx-layout">
    <aside class="dx-aside">
      <p class="eyebrow" lang="en">Indicators</p>
      <ol class="dx-steps" role="list">
        <?php $i = 0; foreach (Benchmark::INDICATORS as $k => $m): $i++; ?>
          <li><span class="dx-steps-n"><?= sprintf('%02d', $i) ?></span><span><?= e(t($m['label'])) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <p class="dx-aside-note"><?= e(t('Cifrele introduse nu se salvează și nu apar în adresa paginii.')) ?></p>
    </aside>
    <div class="dx">
      <?php if (!Benchmark::available()): ?>
        <div class="alert alert--err" role="alert"><?= e(t('Datele de comparație nu sunt disponibile momentan.')) ?></div>
      <?php else: ?>
      <?php if (!empty($limited)): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><?= e(t('Ai calculat de multe ori într-un timp scurt. Încearcă din nou peste o oră.')) ?></div>
      <?php endif; ?>

      <?php if ($r !== null): ?>
      <div class="result lab-result" id="rezultat">
        <div class="result-head">
          <p class="eyebrow" lang="en">Business Benchmark · <?= e(t('Rezultatul tău')) ?></p>
          <h2 tabindex="-1" data-focus><?= e(t('Firma ta față de media sectorului')) ?></h2>
          <p class="dx-note" data-group><?= e(t('Grupul de comparație: {s}, firme cu {z}, România, {y}.', ['{s}' => Benchmark::shortCode($r['sector']) . ' · ' . Benchmark::label($r['sector']), '{z}' => Benchmark::sizeLabel($r['size']), '{y}' => $r['year']])) ?>
            <?php if (!empty($r['group_ent'])): ?> <?= e(t('În acest grup sunt {n} întreprinderi.', ['{n}' => fmt_num($r['group_ent'], 0)])) ?><?php endif; ?></p>
        </div>
        <ul class="bm-rows" role="list">
          <?php $i = 0; foreach ($r['rows'] as $row): $i++; $ref = $row['ref']; ?>
          <li class="bm-row" data-indicator="<?= e($row['key']) ?>"<?= $row['position'] ? ' data-position="' . e($row['position']) . '"' : '' ?>>
            <p class="eyebrow"><span class="eb-n"><?= sprintf('%02d', $i) ?></span><span class="eb-sep" aria-hidden="true">/</span><span><?= e(t($row['label'])) ?></span></p>
            <?php if ($row['missing_input']): ?>
              <p class="muted"><?= e($row['key'] === 'labpry' ? t('Completează costul cu personalul și EBITDA ca să vezi acest indicator.') : ($row['key'] === 'lc_emp' ? t('Completează costul cu personalul ca să vezi acest indicator.') : t('Completează EBITDA ca să vezi acest indicator.'))) ?>
                <?php if ($ref): ?><?= e(t('Media sectorului: {x}.', ['{x}' => $fmtVal($ref['value'], $row['unit'])])) ?><?php endif; ?></p>
            <?php elseif ($ref === null): ?>
              <p class="muted"><?= e(t('Firma ta: {x}. Eurostat nu publică acest indicator pentru sectorul ales.', ['{x}' => $fmtVal($row['firm'], $row['unit'])])) ?></p>
            <?php else:
                $a = max(0.0, (float) $row['firm']); $b = max(0.0, $ref['value']); $mx = max($a, $b, 0.0001); ?>
              <div class="bm-compare">
                <dl class="bm-values">
                  <div><dt><?= e(t('Firma ta')) ?></dt><dd data-firm><?= e($fmtVal($row['firm'], $row['unit'])) ?></dd></div>
                  <div><dt><?= e(t('Media sectorului')) ?></dt><dd data-ref><?= e($fmtVal($ref['value'], $row['unit'])) ?></dd></div>
                </dl>
                <svg class="bm-bars" viewBox="0 0 100 14" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                  <rect class="bm-bg" y="0" width="100" height="5"/><rect class="bm-firm" y="0" width="<?= round($a / $mx * 100, 1) ?>" height="5"/>
                  <rect class="bm-bg" y="9" width="100" height="5"/><rect class="bm-ref" y="9" width="<?= round($b / $mx * 100, 1) ?>" height="5"/>
                </svg>
                <p class="bm-pos bm-pos--<?= e($row['position']) ?>"><?= e(t($posLabel[$row['position']])) ?></p>
              </div>
              <p><?= e(t($row['reading'])) ?></p>
              <?php if (!$ref['exact']): ?><p class="muted small"><?= e($levelText($ref, $r['sector'], $r['size'])) ?></p><?php endif; ?>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <div class="data-notice">
          <strong><?= e(t('Cum se citește')) ?></strong>
          <ul>
            <li><?= e(t('Media sectorului este un raport între totaluri (de exemplu cifra de afaceri a tuturor firmelor împărțită la toate persoanele ocupate), nu o mediană. Câteva firme mari o pot trage în sus.')) ?></li>
            <li><?= e(t('Diferențele de până la 15% (sau 3 puncte procentuale pentru rată) sunt considerate apropiate de medie.')) ?></li>
            <?php if ($r['currency'] === 'RON'): ?><li><?= e(t('Sumele în lei sunt convertite cu cursul mediu EUR/RON din {y}: {r} lei.', ['{y}' => $r['year'], '{r}' => fmt_num($r['eur_ron'], 4)])) ?></li><?php endif; ?>
            <li><?= e(t('Dacă cifrele tale sunt din alt an decât {y}, ține cont de inflație când compari.', ['{y}' => $r['year']])) ?></li>
          </ul>
        </div>
        <div class="lab-next">
          <a class="btn btn--gold" href="<?= e(url('/contact')) ?>"><?= e(t('Discută cu un reprezentant Radiant Consulting')) ?> <span class="arr" aria-hidden="true"></span></a>
          <a class="btn btn--ghost" href="<?= e(url('/business-lab/simulatoare')) ?>"><?= e(t('Încearcă simulatoarele')) ?></a>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><?= e(t('Verifică valorile marcate mai jos.')) ?></div>
      <?php endif; ?>
      <form id="comparatie" class="form lab-form" method="post" action="<?= e(url('/business-lab/benchmark')) ?>" novalidate>
        <h2 class="h3"><?= e($r ? t('Modifică cifrele') : t('Cifrele firmei')) ?></h2>
        <p class="dx-note"><?= e(t('Folosește cifrele din situațiile financiare pentru un an întreg, de preferat {y}. Sumele sunt fără TVA.', ['{y}' => $year])) ?></p>
        <div class="field">
          <label for="f-sector"><?= e(t('Activitatea principală (cod CAEN)')) ?></label>
          <p class="hint" id="f-sector-hint"><?= e(t('Primele două cifre ale codului CAEN principal, de exemplu 62 pentru servicii IT.')) ?></p>
          <select id="f-sector" name="sector" aria-describedby="f-sector-hint<?= isset($errors['sector']) ? ' f-sector-err' : '' ?>"<?= isset($errors['sector']) ? ' aria-invalid="true"' : '' ?>>
            <option value=""><?= e(t('Alege activitatea')) ?></option>
            <?php foreach (Benchmark::sectorOptions() as $sec => $s): ?>
              <optgroup label="<?= e($sec . ' · ' . $s['label']) ?>">
                <?php foreach ($s['divisions'] as $code => $label): ?><option value="<?= e($code) ?>"<?= $values['sector'] === $code ? ' selected' : '' ?>><?= e(Benchmark::shortCode($code) . ' · ' . $label) ?></option><?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['sector'])): ?><p class="err" id="f-sector-err"><?= e(t($errors['sector'])) ?></p><?php endif; ?>
        </div>
        <div class="inline-2">
          <?= $field('persons', 'Persoane ocupate', 'Numărul mediu de angajați, plus asociații și colaboratorii care lucrează permanent în firmă.', 'de exemplu 18') ?>
          <fieldset class="plain field">
            <legend><?= e(t('Moneda')) ?></legend>
            <div class="mode-row">
              <?php foreach (['RON', 'EUR'] as $c): ?><label><input type="radio" name="currency" value="<?= $c ?>"<?= $values['currency'] === $c ? ' checked' : '' ?>> <?= $c ?></label><?php endforeach; ?>
            </div>
          </fieldset>
        </div>
        <?= $field('turnover', 'Cifra de afaceri netă', 'Din contul de profit și pierdere, pentru un an întreg.', 'de exemplu 2.500.000') ?>
        <div class="inline-2">
          <?= $field('personnel', 'Cheltuieli cu personalul', 'Salarii și contribuții, din contul de profit și pierdere.', 'de exemplu 900.000', true) ?>
          <?= $field('ebitda', 'EBITDA', 'Rezultatul din exploatare plus amortizarea și ajustările de valoare. Cu minus dacă este negativ.', 'de exemplu 300.000', true) ?>
        </div>
        <div class="dx-nav">
          <p class="dx-aside-note"><?= e(t('Nu se salvează nimic. Fără cont și fără adresă de e-mail.')) ?></p>
          <button type="submit" class="btn btn--gold"><?= e(t('Compară cu sectorul')) ?> <span class="arr" aria-hidden="true"></span></button>
        </div>
      </form>

      <div class="data-notice lab-source" data-source>
        <strong><?= e(t('Sursa datelor')) ?></strong>
        <p><?= e(t('Eurostat, statistica structurală a întreprinderilor pe clase de mărime (sbs_sc_ovw), România, anul {y}; actualizare Eurostat: {u}. Cursul mediu anual EUR/RON: Eurostat (ert_bil_eur_a). Datele se folosesc sub licența {l}.', ['{y}' => $year, '{u}' => (string) ($src['updated'] ?? ''), '{l}' => (string) ($src['license'] ?? 'CC BY 4.0')])) ?>
          <a href="<?= e((string) ($src['url'] ?? 'https://ec.europa.eu/eurostat')) ?>" rel="noopener" lang="en"><?= e(t('Tabelul Eurostat')) ?></a></p>
        <p><?= e(t('Unde Eurostat nu publică o valoare (de regulă din motive de confidențialitate), comparația folosește nivelul mai larg și spune asta lângă rezultat. Nu estimăm valori lipsă.')) ?></p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
