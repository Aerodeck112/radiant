<?php
/** Business Simulators: trei formulare independente (preț și volum, prag de rentabilitate, încasări), calculate pe server. */
defined('RADIANT') || exit;
use Radiant\View;

$form = $form ?? null;
$res = $result ?? null;
$active = $form['kind'] ?? '';
$anchors = ['price' => 'pret-volum', 'breakeven' => 'prag', 'cash' => 'incasari'];
$names = ['price' => 'Preț și volum', 'breakeven' => 'Pragul de rentabilitate', 'cash' => 'Încasări și numerar'];
$val = static fn(string $kind, string $k): string => $active === $kind ? (string) ($form['values'][$k] ?? '') : '';
$cur = static fn(string $kind): string => $active === $kind ? (string) ($form['values']['currency'] ?? 'RON') : 'RON';
$money = static fn(float $x, string $c): string => ($x < 0 ? '−' : '') . fmt_num(abs(round($x)), 0) . ' ' . $c;
$pct = static fn(?float $x, int $d = 1): string => $x === null ? '—' : ($x < 0 ? '−' : '') . fmt_num(abs($x), $d) . '%';
$signed = static fn(float $x, string $c): string => ($x > 0 ? '+' : ($x < 0 ? '−' : '')) . fmt_num(abs(round($x)), 0) . ' ' . $c;
$field = static function (string $kind, string $k, string $label, string $hint, string $ph, string $suffix = '') use ($form, $active, $val): string {
    $err = $active === $kind ? ($form['errors'][$k] ?? null) : null;
    $id = 'f-' . $kind . '-' . $k;
    $desc = trim(($hint !== '' ? $id . '-hint' : '') . ($err ? ' ' . $id . '-err' : ''));
    ob_start(); ?>
    <div class="field">
      <label for="<?= e($id) ?>"><?= e(t($label)) ?><?= $suffix !== '' ? ' <span class="muted">(' . e($suffix) . ')</span>' : '' ?></label>
      <?php if ($hint !== ''): ?><p class="hint" id="<?= e($id) ?>-hint"><?= e(t($hint)) ?></p><?php endif; ?>
      <input id="<?= e($id) ?>" name="<?= e($k) ?>" type="text" inputmode="decimal" autocomplete="off" value="<?= e($val($kind, $k)) ?>" placeholder="<?= e(t($ph)) ?>"<?= $desc !== '' ? ' aria-describedby="' . e($desc) . '"' : '' ?><?= $err ? ' aria-invalid="true"' : '' ?>>
      <?php if ($err): ?><p class="err" id="<?= e($id) ?>-err"><?= e(t($err)) ?></p><?php endif; ?>
    </div>
    <?php return (string) ob_get_clean();
};
$currency = static function (string $kind) use ($cur): string {
    ob_start(); ?>
    <fieldset class="plain field">
      <legend><?= e(t('Moneda')) ?></legend>
      <div class="mode-row">
        <?php foreach (['RON', 'EUR'] as $c): ?><label><input type="radio" name="currency" value="<?= $c ?>"<?= $cur($kind) === $c ? ' checked' : '' ?>> <?= $c ?></label><?php endforeach; ?>
      </div>
    </fieldset>
    <?php return (string) ob_get_clean();
};
$head = static function (string $kind) use ($form, $active, $res): string {
    if ($active !== $kind) {
        return '';
    }
    if ($form['errors']) {
        return '<div class="alert alert--err" role="alert" tabindex="-1" data-focus>' . e(t('Verifică valorile marcate mai jos.')) . '</div>';
    }
    return '';
};
?>
<?= View::partial('public/lab/hero', [
    'name' => 'Business Simulators',
    'title' => t('Ce se întâmplă cu profitul|dacă schimbi o cifră?'),
    'lead' => t('Trei simulatoare pentru decizii frecvente: o schimbare de preț sau de volum, pragul de rentabilitate și banii blocați în facturi neîncasate. Introduci cifrele firmei, rezultatul apare imediat, iar nimic nu se salvează.'),
    'facts' => [['3', t('simulatoare')], ['~1', t('minut fiecare')], ['RON / EUR', t('moneda aleasă de tine')], ['0', t('date salvate')]],
]) ?>

<section class="section theme-dark dx-section" aria-label="<?= e(t('Simulatoare')) ?>">
  <div class="wrap dx-layout">
    <aside class="dx-aside">
      <p class="eyebrow" lang="en">Simulators</p>
      <ol class="dx-steps" role="list">
        <?php $i = 0; foreach ($anchors as $k => $a): $i++; ?>
          <li<?= $active === $k ? ' aria-current="step"' : '' ?>><span class="dx-steps-n"><?= sprintf('%02d', $i) ?></span><a href="#<?= $a ?>"><?= e(t($names[$k])) ?></a></li>
        <?php endforeach; ?>
      </ol>
      <p class="dx-aside-note"><?= e(t('Calculele sunt simplificate și orientative. Pentru decizii importante, verifică cifrele cu contabilul firmei.')) ?></p>
    </aside>
    <div class="dx lab-sims">
      <?php if (!empty($limited)): ?>
        <div class="alert alert--err" role="alert" tabindex="-1" data-focus><?= e(t('Ai calculat de multe ori într-un timp scurt. Încearcă din nou peste o oră.')) ?></div>
      <?php endif; ?>

      <!-- 01. Preț și volum -->
      <section class="lab-sim" id="pret-volum" aria-labelledby="sim-price-title">
        <p class="area-tag"><span class="eb-n">01</span> / <?= e(t('Simulator')) ?></p>
        <h2 id="sim-price-title"><?= e(t('Preț și volum')) ?></h2>
        <p class="lead"><?= e(t('Cât se schimbă profitul dacă modifici prețul, iar volumul vândut crește sau scade? Și cât volum poți pierde la o creștere de preț fără să pierzi profit?')) ?></p>
        <?= $head('price') ?>
        <form method="post" action="<?= e(url('/business-lab/simulatoare')) ?>#pret-volum" class="form lab-form" novalidate>
          <input type="hidden" name="sim" value="price">
          <?= $currency('price') ?>
          <div class="inline-2">
            <?= $field('price', 'revenue', 'Venituri anuale', 'Cifra de afaceri pe ultimele 12 luni, fără TVA.', 'de exemplu 2.500.000') ?>
            <?= $field('price', 'margin', 'Marja de contribuție', 'Venituri minus costurile care cresc odată cu vânzările (marfă, materiale, comisioane), ca procent din venituri.', 'de exemplu 35', '%') ?>
            <?= $field('price', 'fixed', 'Costuri fixe anuale', 'Costurile care nu depind de volum: salarii fixe, chirii, abonamente.', 'de exemplu 600.000') ?>
          </div>
          <div class="inline-2">
            <?= $field('price', 'dp', 'Modificarea prețului', 'Cu minus pentru o reducere, de exemplu -5.', 'de exemplu 5', '%') ?>
            <?= $field('price', 'dq', 'Modificarea volumului vândut', 'Ce estimezi că se întâmplă cu cantitatea vândută. 0 dacă nu se schimbă.', 'de exemplu -3', '%') ?>
          </div>
          <div class="dx-nav"><button type="submit" class="btn btn--gold"><?= e(t('Calculează')) ?> <span class="arr" aria-hidden="true"></span></button></div>
        </form>
        <?php if ($active === 'price' && $res !== null): $c = $form['values']['currency']; $now = $res['now']; $new = $res['new']; ?>
        <div class="result lab-result" data-sim-result="price">
          <h3 tabindex="-1" data-focus><?= e(t('Rezultatul')) ?></h3>
          <p class="big lab-headline"><?= e($res['profit_change'] >= 0 ? t('Profitul anual crește cu {x}.', ['{x}' => $money($res['profit_change'], $c)]) : t('Profitul anual scade cu {x}.', ['{x}' => $money(abs($res['profit_change']), $c)])) ?>
            <?php if ($res['profit_change_pct'] !== null): ?><span class="muted">(<?= e(($res['profit_change_pct'] > 0 ? '+' : '') . $pct($res['profit_change_pct'])) ?>)</span><?php endif; ?></p>
          <div class="lab-table-wrap">
            <table class="lab-table">
              <caption class="sr-only"><?= e(t('Contul de profit simplificat, acum și după modificare')) ?></caption>
              <thead><tr><th scope="col"></th><th scope="col"><?= e(t('Acum')) ?></th><th scope="col"><?= e(t('După modificare')) ?></th><th scope="col"><?= e(t('Diferența')) ?></th></tr></thead>
              <tbody>
                <?php foreach (['revenue' => 'Venituri', 'variable' => 'Costuri variabile', 'contribution' => 'Marja de contribuție', 'fixed' => 'Costuri fixe', 'profit' => 'Profit din exploatare'] as $k => $l): ?>
                  <tr<?= $k === 'profit' ? ' class="is-total"' : '' ?>><th scope="row"><?= e(t($l)) ?></th><td data-label="<?= e(t('Acum')) ?>"><?= e($money($now[$k], $c)) ?></td><td data-label="<?= e(t('După modificare')) ?>"><?= e($money($new[$k], $c)) ?></td><td data-label="<?= e(t('Diferența')) ?>"><?= e($signed($new[$k] - $now[$k], $c)) ?></td></tr>
                <?php endforeach; ?>
                <tr><th scope="row"><?= e(t('Marja de contribuție, %')) ?></th><td data-label="<?= e(t('Acum')) ?>"><?= e($pct($now['margin'])) ?></td><td data-label="<?= e(t('După modificare')) ?>"><?= e($pct($new['margin'])) ?></td><td data-label="<?= e(t('Diferența')) ?>"><?= e(($new['margin'] - $now['margin'] > 0 ? '+' : '') . fmt_num($new['margin'] - $now['margin'], 1)) ?> pp</td></tr>
              </tbody>
            </table>
          </div>
          <?php if ($res['same_profit_volume'] !== null && abs((float) $form['in']['dp']) > 0.0001): $v = $res['same_profit_volume']; ?>
            <p class="lab-insight" data-same-volume><?= e($v < 0
                ? t('La noul preț, profitul rămâne același chiar dacă volumul vândut scade cu până la {x}.', ['{x}' => $pct(abs($v))])
                : t('La noul preț, volumul vândut trebuie să crească cu {x} ca profitul să rămână același.', ['{x}' => $pct($v)])) ?></p>
          <?php endif; ?>
          <p class="muted small"><?= e(t('Ipoteze: costul variabil pe unitate și costurile fixe rămân aceleași; modificarea prețului se aplică tuturor vânzărilor.')) ?></p>
        </div>
        <?php endif; ?>
      </section>

      <!-- 02. Prag de rentabilitate -->
      <section class="lab-sim" id="prag" aria-labelledby="sim-be-title">
        <p class="area-tag"><span class="eb-n">02</span> / <?= e(t('Simulator')) ?></p>
        <h2 id="sim-be-title"><?= e(t('Pragul de rentabilitate')) ?></h2>
        <p class="lead"><?= e(t('Ce venituri acoperă exact costurile, cât de departe ești de acest prag și câte vânzări în plus cere un cost fix nou, de exemplu un angajat sau un spațiu.')) ?></p>
        <?= $head('breakeven') ?>
        <form method="post" action="<?= e(url('/business-lab/simulatoare')) ?>#prag" class="form lab-form" novalidate>
          <input type="hidden" name="sim" value="breakeven">
          <?= $currency('breakeven') ?>
          <div class="inline-2">
            <?= $field('breakeven', 'revenue', 'Venituri anuale', 'Cifra de afaceri pe ultimele 12 luni, fără TVA.', 'de exemplu 2.500.000') ?>
            <?= $field('breakeven', 'margin', 'Marja de contribuție', 'Venituri minus costurile care cresc odată cu vânzările, ca procent din venituri.', 'de exemplu 35', '%') ?>
            <?= $field('breakeven', 'fixed', 'Costuri fixe anuale', 'Costurile care nu depind de volum: salarii fixe, chirii, abonamente.', 'de exemplu 600.000') ?>
            <?= $field('breakeven', 'extra', 'Cost fix nou, pe an (opțional)', 'De exemplu costul anual complet al unui angajat nou.', 'de exemplu 120.000') ?>
          </div>
          <div class="dx-nav"><button type="submit" class="btn btn--gold"><?= e(t('Calculează')) ?> <span class="arr" aria-hidden="true"></span></button></div>
        </form>
        <?php if ($active === 'breakeven' && $res !== null): $c = $form['values']['currency']; ?>
        <div class="result lab-result" data-sim-result="breakeven">
          <h3 tabindex="-1" data-focus><?= e(t('Rezultatul')) ?></h3>
          <dl class="lab-kpis">
            <div><dt><?= e(t('Pragul de rentabilitate')) ?></dt><dd data-breakeven><?= e($money($res['breakeven'], $c)) ?></dd><dd class="muted small"><?= e(t('{x} pe lună', ['{x}' => $money($res['breakeven_month'], $c)])) ?></dd></div>
            <div><dt><?= e(t('Marja de siguranță')) ?></dt><dd><?= e($money($res['safety'], $c)) ?></dd><dd class="muted small"><?= e(t('{x} din venituri', ['{x}' => $pct($res['safety_pct'])])) ?></dd></div>
            <div><dt><?= e(t('Profit din exploatare')) ?></dt><dd><?= e($money($res['profit'], $c)) ?></dd></div>
          </dl>
          <p class="lab-insight"><?= e($res['safety'] >= 0
              ? t('Vânzările pot scădea cu {x} ({p}) înainte ca firma să intre pe pierdere.', ['{x}' => $money($res['safety'], $c), '{p}' => $pct($res['safety_pct'])])
              : t('Veniturile actuale sunt sub prag cu {x}: costurile fixe nu sunt acoperite.', ['{x}' => $money(abs($res['safety']), $c)])) ?></p>
          <?php if ($res['extra'] > 0): ?>
            <p class="lab-insight" data-extra-revenue><?= e(t('Costul fix nou de {f} cere venituri în plus de {x} pe an ({m} pe lună) ca profitul să rămână același. Pragul de rentabilitate devine {b}.', [
                '{f}' => $money($res['extra'], $c), '{x}' => $money($res['extra_revenue'], $c), '{m}' => $money($res['extra_revenue'] / 12, $c), '{b}' => $money($res['breakeven_new'], $c)])) ?></p>
          <?php endif; ?>
          <p class="muted small"><?= e(t('Ipoteze: marja de contribuție rămâne aceeași la orice volum; costurile fixe nu se schimbă în intervalul analizat.')) ?></p>
        </div>
        <?php endif; ?>
      </section>

      <!-- 03. Încasări -->
      <section class="lab-sim" id="incasari" aria-labelledby="sim-cash-title">
        <p class="area-tag"><span class="eb-n">03</span> / <?= e(t('Simulator')) ?></p>
        <h2 id="sim-cash-title"><?= e(t('Încasări și numerar')) ?></h2>
        <p class="lead"><?= e(t('Câți bani sunt blocați în facturi neîncasate și cât numerar eliberezi dacă reduci termenul mediu de încasare.')) ?></p>
        <?= $head('cash') ?>
        <form method="post" action="<?= e(url('/business-lab/simulatoare')) ?>#incasari" class="form lab-form" novalidate>
          <input type="hidden" name="sim" value="cash">
          <?= $currency('cash') ?>
          <div class="inline-2">
            <?= $field('cash', 'revenue', 'Venituri anuale', 'Cifra de afaceri pe ultimele 12 luni, fără TVA.', 'de exemplu 2.500.000') ?>
            <?= $field('cash', 'receivables', 'Facturi neîncasate acum', 'Soldul clienților din balanță, fără TVA dacă veniturile sunt fără TVA.', 'de exemplu 450.000') ?>
            <?= $field('cash', 'target', 'Ținta de încasare', 'În câte zile vrei să încasezi, în medie, o factură.', 'de exemplu 45', t('zile')) ?>
            <?= $field('cash', 'rate', 'Dobânda la finanțare (opțional)', 'Dobânda anuală pe care o plătești pentru creditul de capital de lucru.', 'de exemplu 8', '%') ?>
          </div>
          <div class="dx-nav"><button type="submit" class="btn btn--gold"><?= e(t('Calculează')) ?> <span class="arr" aria-hidden="true"></span></button></div>
        </form>
        <?php if ($active === 'cash' && $res !== null): $c = $form['values']['currency']; ?>
        <div class="result lab-result" data-sim-result="cash">
          <h3 tabindex="-1" data-focus><?= e(t('Rezultatul')) ?></h3>
          <dl class="lab-kpis">
            <div><dt><?= e(t('Termenul mediu de încasare acum')) ?></dt><dd data-days><?= e(t('{n} zile', ['{n}' => fmt_num($res['days'], 0)])) ?></dd></div>
            <div><dt><?= e(t('Facturi neîncasate la ținta de {n} zile', ['{n}' => fmt_num($res['target'], 0)])) ?></dt><dd><?= e($money($res['at_target'], $c)) ?></dd></div>
            <div><dt><?= e($res['freed'] >= 0 ? t('Numerar eliberat') : t('Numerar blocat în plus')) ?></dt><dd data-freed><?= e($money(abs($res['freed']), $c)) ?></dd></div>
          </dl>
          <p class="lab-insight"><?= e(t('Fiecare zi cu care scade termenul mediu de încasare eliberează aproximativ {x}.', ['{x}' => $money($res['per_day'], $c)])) ?></p>
          <?php if ($res['interest'] !== null && $res['freed'] > 0): ?>
            <p class="lab-insight"><?= e(t('La o dobândă de {r}, numerarul eliberat înseamnă aproximativ {x} pe an cheltuieli cu dobânzile evitate.', ['{r}' => $pct($res['rate']), '{x}' => $money($res['interest'], $c)])) ?></p>
          <?php endif; ?>
          <p class="muted small"><?= e(t('Calculul folosește soldul de azi și veniturile anuale; dacă vânzările variază mult de la o lună la alta, termenul real poate fi diferit.')) ?></p>
        </div>
        <?php endif; ?>
      </section>

      <div class="lab-next">
        <a class="btn btn--gold" href="<?= e(url('/contact')) ?>"><?= e(t('Discută cu un reprezentant Radiant Consulting')) ?> <span class="arr" aria-hidden="true"></span></a>
        <a class="btn btn--ghost" href="<?= e(url('/business-lab')) ?>"><?= e(t('Celelalte instrumente Business Lab')) ?></a>
      </div>
    </div>
  </div>
</section>
