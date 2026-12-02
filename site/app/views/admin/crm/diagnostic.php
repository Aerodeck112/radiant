<?php defined('RADIANT') || exit;
use Radiant\Diagnostic\Engine;
$ctx = $answers['context'] ?? [];
$p = $result['primary'] ?? [];
$f = $result['finance'] ?? null;
$firstLabels = ['vanzari' => 'Vânzările', 'decizii' => 'Deciziile', 'livrare' => 'Livrarea', 'nimic' => 'Nimic important'];
?>
<div class="adm-head">
  <div>
    <p class="crumbs"><a href="<?= e(url('/admin/contacte')) ?>">Contacte</a> /<?php if ($c): ?> <a href="<?= e(url('/admin/contacte/' . $c['id'])) ?>"><?= e($c['name'] ?: ($c['email'] ?: 'Contact')) ?></a> /<?php endif; ?></p>
    <h1>Rezultatul Radarului</h1>
    <p>Salvat la <?= e(fmt_dt($r['created_at'])) ?> · versiunea întrebărilor: <?= $r['version'] ? 'v' . (int) $r['version'] : '#' . (int) $r['version_id'] ?></p>
  </div>
  <?php if ($c): ?><div class="actions"><a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/contacte/' . $c['id'])) ?>">Fișa contactului</a></div><?php endif; ?>
</div>

<div class="adm-grid adm-grid--side">
  <div>
    <section class="adm-card crm-dx-primary">
      <h2>Ce a văzut persoana</h2>
      <?php if (!empty($result['first_choice_note']) || !empty($result['scope_note'])): ?><p class="small muted"><?= e(trim(($result['first_choice_note'] ?? '') . ' ' . ($result['scope_note'] ?? ''))) ?></p><?php endif; ?>
      <h3>Observație<?= !empty($p['area_label']) ? ' · ' . e($p['area_label']) : '' ?></h3>
      <p class="crm-big"><?= e($p['observation'] ?? '—') ?></p>
      <h3>Prioritate de verificat</h3><p><?= e($p['check'] ?? '—') ?></p>
      <h3>Acțiune pentru 7 zile</h3><p><?= e($p['action'] ?? '—') ?></p>
      <?php if (!empty($result['second_area'])): ?><p class="small">A doua zonă de urmărit: <strong><?= e($result['second_area']) ?></strong></p><?php endif; ?>
      <?php if (!empty($result['unknown_note'])): ?><p class="note"><?= e($result['unknown_note']) ?></p><?php endif; ?>
    </section>

    <section class="adm-card adm-card--flush">
      <div class="adm-card-head"><h2>Răspunsuri</h2><span class="small muted"><?= (int) ($result['unknown_count'] ?? 0) ?> fără răspuns</span></div>
      <div class="adm-table-wrap"><table class="adm-table adm-table--stack">
        <thead><tr><th scope="col">Întrebare</th><th scope="col">Răspuns</th></tr></thead>
        <tbody><?php foreach ($result['summary'] ?? [] as $s): ?><tr><td data-label="Întrebare"><?= e($s['question']) ?></td><td data-label="Răspuns"><?= e($s['answer']) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </section>
  </div>
  <div>
    <section class="adm-card">
      <h2>Profil pe zone</h2>
      <ul class="crm-levels">
        <?php foreach ($result['areas'] ?? [] as $a): ?>
          <li><span class="crm-levels-k"><?= e($a['label']) ?></span><span class="mono small"><?= $a['level'] === null ? 'fără răspuns' : e(fmt_num((float) $a['level'], 1)) . ' / 3' ?></span>
            <span class="progress" aria-hidden="true"><span data-w="<?= $a['level'] === null ? 0 : (int) round($a['level'] / 3 * 100) ?>"></span></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="adm-card">
      <h2>Context</h2>
      <dl class="dl">
        <dt>Domeniu</dt><dd><?= e($ctx['industry'] ?? '' ?: '—') ?></dd>
        <dt>Rol</dt><dd><?= e(Engine::ROLES[$ctx['role'] ?? ''] ?? '—') ?></dd>
        <dt>Se referă la</dt><dd><?= e(Engine::SCOPES[$ctx['scope'] ?? ''] ?? '—') ?></dd>
        <dt>S-ar bloca primele</dt><dd><?= e($firstLabels[$ctx['first_choice'] ?? ''] ?? '—') ?></dd>
      </dl>
    </section>
    <section class="adm-card crm-fin">
      <h2>Cifre financiare</h2>
      <?php if (!$fin): ?>
        <p><span class="chip chip--plain">ascuns</span> Ascuns – necesită permisiunea financiară.</p>
      <?php elseif (!$financeIncluded || !$f): ?>
        <p class="muted">Persoana a ales să nu trimită cifrele financiare împreună cu rezultatul.</p>
      <?php else: ?>
        <dl class="dl">
          <dt>An / monedă</dt><dd><?= (int) $f['year'] ?> · <?= e($f['currency']) ?></dd>
          <dt>Cifră de afaceri</dt><dd><?= e($f['revenue_label']) ?></dd>
          <dt>Profit net</dt><dd><?= e($f['profit_label']) ?></dd>
          <dt>Angajați</dt><dd><?= e($f['employees_label']) ?></dd>
        </dl>
        <ul class="small crm-fin-notes"><li><?= e($f['margin']['text'] ?? '') ?></li><li><?= e($f['revenue_per_employee']['text'] ?? '') ?></li></ul>
        <p class="small muted">Valori declarate de persoană, neverificate. Nu le folosi în materiale publice sau în instrumente de publicitate.</p>
      <?php endif; ?>
    </section>
  </div>
</div>
