<?php defined('RADIANT') || exit;
use Radiant\Controllers\Admin\CrmController;
use Radiant\Crm\Contacts;
$default = ['name', 'email', 'phone', 'company', 'stage', 'owner', 'marketing_status', 'created_at', 'last_request'];
?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/contacte')) ?>">Contacte</a> /</p><h1>Export contacte (CSV)</h1>
  <p>Fișier pentru Excel sau LibreOffice: UTF-8, separator punct și virgulă. Exportul se înregistrează în jurnalul de audit. Păstrează fișierul în siguranță și șterge-l când nu mai ai nevoie de el.</p></div>
</div>
<form class="adm-card" method="post" action="<?= e(url('/admin/export')) ?>" data-multi>
  <?= csrf_field() ?>
  <h2>Ce contacte</h2>
  <div class="form-grid">
    <div class="field"><label for="x-etapa">Etapă</label><select id="x-etapa" name="etapa"><option value="">Toate</option><?php foreach ($stages as $id => $n): ?><option value="<?= (int) $id ?>"><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="x-resp">Responsabil</label><select id="x-resp" name="responsabil"><option value="">Oricine</option><option value="niciunul">Nealocat</option><?php foreach ($owners as $id => $n): ?><option value="<?= (int) $id ?>"><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="x-tip">Au trimis</label><select id="x-tip" name="tip"><option value="">Orice solicitare</option><?php foreach (Contacts::REQUEST_TYPES as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="x-mk">Marketing</label><select id="x-mk" name="marketing"><option value="">Oricare</option><?php foreach (CrmController::MARKETING as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endforeach; ?></select>
      <p class="hint">Pentru campanii folosește modulul de e-mail marketing: el respectă automat dezabonările.</p></div>
    <div class="field"><label for="x-from">Create de la</label><input id="x-from" type="date" name="de_la"></div>
    <div class="field"><label for="x-to">Până la</label><input id="x-to" type="date" name="pana_la"></div>
  </div>
  <fieldset>
    <legend>Coloane</legend>
    <div class="crm-cols">
      <?php foreach ($columns as $k => $l): if (str_starts_with($k, 'fin_')) { continue; } ?>
        <label class="check" for="col-<?= e($k) ?>"><input type="checkbox" id="col-<?= e($k) ?>" name="cols[]" value="<?= e($k) ?>"<?= in_array($k, $default, true) ? ' checked' : '' ?>><span><?= e($l) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <?php if ($fin): ?>
  <fieldset>
    <legend>Cifre financiare din Radar</legend>
    <p class="hint">Valori declarate de persoane, din ultimul rezultat salvat, doar dacă au ales să le includă. Exportă-le doar când ai nevoie.</p>
    <div class="crm-cols">
      <?php foreach ($columns as $k => $l): if (!str_starts_with($k, 'fin_')) { continue; } ?>
        <label class="check" for="col-<?= e($k) ?>"><input type="checkbox" id="col-<?= e($k) ?>" name="cols[]" value="<?= e($k) ?>"><span><?= e($l) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <?php endif; ?>
  <div class="btn-row"><button class="adm-btn adm-btn--gold" type="submit">Descarcă CSV</button><span class="small muted"><?= (int) $total ?> contacte în total</span></div>
</form>
