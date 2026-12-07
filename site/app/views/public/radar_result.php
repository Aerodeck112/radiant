<?php
defined('RADIANT') || exit;
use Radiant\Content\Site;
use Radiant\Security\FormGuard;
use Radiant\View;

$r = $result;
$f = $r['finance'];
$errors = $errors ?? [];
$old = ($old ?? []) + ['name' => '', 'email' => '', 'phone' => '', 'method' => 'email', 'note' => '', 'marketing' => false, 'includeFinance' => true];
$open = $open ?? '';
$done = $done ?? '';
$rawJson = json_encode($raw, JSON_UNESCAPED_UNICODE) ?: '{}';
$hasFinance = $f['revenue_label'] !== 'Prefer să omit' || $f['profit_label'] !== 'Prefer să omit' || $f['employees_label'] !== 'Prefer să omit';
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="err" id="' . $k . '-err">' . e($errors[$k]) . '</p>' : '';
$who = Site::firstName();
?>
<div class="result" data-result>
  <p class="eyebrow">Rezultatul tău</p>
  <h2 tabindex="-1" data-result-title>Ce merită verificat prima dată</h2>
  <?php if (!empty($notice)): ?><div class="alert alert--ok" role="status" tabindex="-1" data-focus><?= e($notice) ?></div><?php endif; ?>
  <?php if ($r['first_choice_note'] !== '' || $r['scope_note'] !== ''): ?>
    <p class="dx-note"><?= e(trim($r['first_choice_note'] . ' ' . $r['scope_note'])) ?></p>
  <?php endif; ?>

  <div class="result-card">
    <div class="result-block">
      <h3>Observație</h3>
      <p class="big"><?= e($r['primary']['observation']) ?></p>
    </div>
    <div class="result-block">
      <h3>Prioritate de verificat<?= $r['primary']['area_label'] !== '' ? ' · ' . e($r['primary']['area_label']) : '' ?></h3>
      <p><?= e($r['primary']['check']) ?></p>
    </div>
    <div class="result-block">
      <h3>Acțiune pentru următoarele 7 zile</h3>
      <p><?= e($r['primary']['action']) ?></p>
    </div>
    <?php if ($r['unknown_note'] !== ''): ?>
    <div class="result-block"><h3>De reținut</h3><p><?= e($r['unknown_note']) ?></p></div>
    <?php endif; ?>
  </div>

  <div class="radar-wrap">
    <div>
      <h3>Indicatori financiari (<?= (int) $f['year'] ?>, <?= e($f['currency']) ?>)</h3>
      <?php if ($hasFinance): ?>
        <ul class="prose">
          <li><?= e($f['margin']['text']) ?></li>
          <li><?= e($f['revenue_per_employee']['text']) ?></li>
        </ul>
        <p class="muted small">Calculele folosesc doar cifrele introduse de tine. Nu le comparăm cu alte firme și nu deducem din ele calitatea managementului.</p>
      <?php else: ?>
        <p class="muted">Ai ales să omiți cifrele financiare, așa că nu am calculat indicatori. Observația de mai sus se bazează doar pe răspunsurile despre practici.</p>
      <?php endif; ?>
      <h3>Profilul răspunsurilor</h3>
      <ul class="area-levels">
        <?php foreach ($r['areas'] as $a): ?>
          <li><span><?= e($a['label']) ?></span><span class="lvl"><?= $a['level'] === null ? 'fără răspuns' : fmt_num($a['level'], 1) . ' / 3' ?></span>
            <svg class="meter" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="meter-bg" width="100" height="4"/><rect class="meter-fill" width="<?= $a['level'] === null ? 0 : round($a['level'] / 3 * 100) ?>" height="4"/></svg>
            <span class="lvl"><?= e($a['level_label']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p class="muted small">Nivelurile descriu cât de organizată și verificată este fiecare practică, după răspunsurile tale. Nu sunt un scor de performanță.</p>
      <?php if ($r['second_area']): ?><p>A doua zonă de urmărit: <strong><?= e($r['second_area']) ?></strong>.</p><?php endif; ?>
    </div>
    <?= View::partial('partials/radar_chart', ['areas' => $r['areas']]) ?>
  </div>

  <?php if ($done === ''): ?>
  <div class="result-actions">
    <section class="action-panel" aria-labelledby="act-report">
      <h3 id="act-report">Trimite-mi raportul pe e-mail</h3>
      <p class="muted">Primești observația, prioritatea, acțiunea și indicatorii într-un mesaj ușor de citit pe telefon.</p>
      <form class="form" method="post" action="<?= e(url('/radar/raport')) ?>" data-dx-action novalidate>
        <?= FormGuard::fields('radar') ?>
        <input type="hidden" name="raw" value="<?= e($rawJson) ?>">
        <div class="field">
          <label for="r-email">Adresa de e-mail</label>
          <input id="r-email" name="email" type="email" autocomplete="email" required value="<?= e($open === 'report' ? $old['email'] : '') ?>"<?= $open === 'report' && isset($errors['email']) ? ' aria-invalid="true" aria-describedby="email-err"' : '' ?>>
          <?= $open === 'report' ? $err('email') : '' ?>
        </div>
        <?php if ($hasFinance): ?><label class="check"><input type="checkbox" name="include_finance" value="1"<?= $old['includeFinance'] ? ' checked' : '' ?>><span>Include și cifrele financiare în raport</span></label><?php else: ?><input type="hidden" name="include_finance" value="0"><?php endif; ?>
        <label class="check"><input type="checkbox" name="marketing" value="1"<?= $open === 'report' && $old['marketing'] ? ' checked' : '' ?>><span>Vreau să primesc și alte materiale și invitații prin e-mail (opțional).</span></label>
        <div class="data-notice">
          <strong>Ce se transmite dacă apeși „Trimite raportul”:</strong>
          <ul><li>adresa de e-mail;</li><li>răspunsurile la diagnostic și rezultatul afișat;</li><?php if ($hasFinance): ?><li>cifrele financiare, doar dacă lași bifată opțiunea de mai sus.</li><?php endif; ?></ul>
          Le păstrăm ca să-ți trimitem raportul și le văd doar persoanele autorizate din echipa Radiant. Nu te abonăm la nimic fără acordul tău. <a href="<?= e(url('/confidentialitate')) ?>">Confidențialitate</a>
        </div>
        <button class="btn btn--gold" type="submit">Trimite raportul</button>
      </form>
    </section>
    <section class="action-panel" aria-labelledby="act-talk">
      <h3 id="act-talk">Vreau să discut rezultatul cu <?= e($who) ?></h3>
      <p class="muted">Rezultatul ajunge direct la <?= e($who) ?>, ca să nu repeți răspunsurile.</p>
      <form class="form" method="post" action="<?= e(url('/radar/discutie')) ?>" data-dx-action novalidate>
        <?= FormGuard::fields('radar') ?>
        <input type="hidden" name="raw" value="<?= e($rawJson) ?>">
        <div class="field">
          <label for="d-name">Numele tău</label>
          <input id="d-name" name="name" type="text" autocomplete="name" required value="<?= e($open === 'discuss' ? $old['name'] : '') ?>"<?= $open === 'discuss' && isset($errors['name']) ? ' aria-invalid="true" aria-describedby="name-err"' : '' ?>>
          <?= $open === 'discuss' ? $err('name') : '' ?>
        </div>
        <fieldset class="plain field">
          <legend>Cum preferi să fii contactat?</legend>
          <div class="radio-row" data-method>
            <label><input type="radio" name="method" value="email"<?= $old['method'] !== 'telefon' ? ' checked' : '' ?>> Prin e-mail</label>
            <label><input type="radio" name="method" value="telefon"<?= $old['method'] === 'telefon' ? ' checked' : '' ?>> Telefonic</label>
          </div>
        </fieldset>
        <div class="field" data-for-method="email">
          <label for="d-email">E-mail</label>
          <input id="d-email" name="email" type="email" autocomplete="email" value="<?= e($open === 'discuss' ? $old['email'] : '') ?>"<?= $open === 'discuss' && isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
          <?= $open === 'discuss' ? $err('email') : '' ?>
        </div>
        <div class="field" data-for-method="telefon">
          <label for="d-phone">Telefon <span class="muted">(necesar dacă alegi să fii sunat)</span></label>
          <input id="d-phone" name="phone" type="tel" autocomplete="tel" value="<?= e($open === 'discuss' ? $old['phone'] : '') ?>"<?= $open === 'discuss' && isset($errors['phone']) ? ' aria-invalid="true" aria-describedby="phone-err"' : '' ?>>
          <?= $open === 'discuss' ? $err('phone') : '' ?>
        </div>
        <div class="field">
          <label for="d-note">Ceva ce ar trebui să știm înainte <span class="muted">(opțional)</span></label>
          <textarea id="d-note" name="note" rows="3" maxlength="2000"><?= e($open === 'discuss' ? $old['note'] : '') ?></textarea>
        </div>
        <?php if ($hasFinance): ?><label class="check"><input type="checkbox" name="include_finance" value="1"<?= $old['includeFinance'] ? ' checked' : '' ?>><span>Include și cifrele financiare</span></label><?php else: ?><input type="hidden" name="include_finance" value="0"><?php endif; ?>
        <label class="check"><input type="checkbox" name="marketing" value="1"<?= $open === 'discuss' && $old['marketing'] ? ' checked' : '' ?>><span>Vreau să primesc și materiale și invitații prin e-mail (opțional).</span></label>
        <div class="data-notice">
          <strong>Ce se transmite:</strong> numele, datele de contact alese, răspunsurile și rezultatul diagnosticului<?= $hasFinance ? ' și, dacă lași bifat, cifrele financiare' : '' ?>. Le folosim doar pentru discuția cerută.
        </div>
        <button class="btn btn--gold" type="submit">Trimite cererea de discuție</button>
      </form>
    </section>
  </div>
  <?php endif; ?>
  <p class="btn-row">
    <a class="btn--link" href="<?= e(url('/consultanta')) ?>">Vezi domeniile de consultanță</a>
    <a class="btn--link" href="<?= e(url('/solicita-oferta')) ?>">Solicită o ofertă</a>
    <a class="btn--link" href="<?= e(url('/radar')) ?>">Reia diagnosticul</a>
  </p>
</div>
