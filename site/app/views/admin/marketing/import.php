<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form; ?>
<div class="adm-head">
  <div><h1>Import contacte din CSV</h1>
  <p>Importul adaugă sau actualizează contacte în CRM. Nu îi abonează pe nimeni: abonarea se face doar prin confirmarea primită pe e-mail.</p></div>
</div>
<?= View::partial('admin/marketing/_tabs', ['tab' => 'import']) ?>
<ol class="steps-bar" aria-label="Pașii importului">
  <li<?= $step === 'upload' ? ' aria-current="step"' : '' ?> class="<?= $step !== 'upload' ? 'done' : '' ?>">Fișier</li>
  <li<?= $step === 'map' ? ' aria-current="step"' : '' ?> class="<?= $step === 'done' ? 'done' : '' ?>">Coloane și opțiuni</li>
  <li<?= $step === 'done' ? ' aria-current="step"' : '' ?>>Rezultat</li>
</ol>

<?php if ($step === 'upload'): ?>
<section class="adm-card">
  <h2>Alege fișierul</h2>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="field"><label for="f-csv">Fișier CSV</label>
      <input id="f-csv" name="csv" type="file" accept=".csv,.txt,text/csv" required<?= !empty($errors['csv']) ? ' aria-invalid="true" aria-describedby="f-csv-err"' : ' aria-describedby="f-csv-hint"' ?>>
      <p class="hint" id="f-csv-hint">Primul rând conține numele coloanelor. Separator „;” sau „,”, codare UTF-8 (din Excel: „Salvare ca → CSV UTF-8”). Maximum 2 MB și 5.000 de rânduri.</p>
      <?php if (!empty($errors['csv'])): ?><p class="err" id="f-csv-err"><?= e($errors['csv']) ?></p><?php endif; ?></div>
    <button class="adm-btn adm-btn--gold" type="submit">Încarcă și verifică</button>
  </form>
</section>

<?php elseif ($step === 'map'): ?>
<?= Form::errorSummary(array_intersect_key($errors, ['map_email' => 1, 'optin_confirm' => 1])) ?>
<form method="post"><?= csrf_field() ?>
  <section class="adm-card">
    <h2>Potrivește coloanele</h2>
    <p class="small muted">Fișier: <?= e($data['filename'] ?? '') ?> · <?= count($data['rows']) ?> rânduri de date · separator „<?= e($data['delimiter'] === "\t" ? 'tab' : $data['delimiter']) ?>”</p>
    <div class="form-grid">
      <?php foreach ($fields as $k => $label): ?>
        <div class="field"><label for="map-<?= e($k) ?>"><?= e($label) ?><?= $k === 'email' ? '' : ' <span class="muted">(opțional)</span>' ?></label>
          <select id="map-<?= e($k) ?>" name="map[<?= e($k) ?>]"<?= $k === 'email' && !empty($errors['map_email']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">— nu importa —</option>
            <?php foreach ($data['header'] as $i => $h): ?><option value="<?= (int) $i ?>"<?= $map[$k] === $i ? ' selected' : '' ?>><?= e($h !== '' ? $h : 'Coloana ' . ($i + 1)) ?></option><?php endforeach; ?>
          </select>
          <?php if ($k === 'company_size'): ?><p class="hint">Valori acceptate: 0, 1-9, 10-49, 50-249, 250+.</p><?php endif; ?>
          <?php if ($k === 'email' && !empty($errors['map_email'])): ?><p class="err" id="f-map_email"><?= e($errors['map_email']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" name="action" value="map">Actualizează previzualizarea</button>
  </section>
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>Primele rânduri</h2><span class="small muted">așa vor fi importate</span></div>
    <div class="adm-table-wrap"><table class="adm-table"><thead><tr><?php foreach ($fields as $l): ?><th><?= e($l) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($preview as $r): ?><tr><?php foreach ($fields as $k => $l): ?><td><?= e($r[$k]) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
  <section class="adm-card">
    <h2>Opțiuni</h2>
    <div class="field"><label for="f-list_id">Adaugă în lista <span class="muted">(opțional)</span></label>
      <select id="f-list_id" name="list_id"><option value="">— nicio listă —</option><?php foreach ($lists as $l): ?><option value="<?= (int) $l['id'] ?>"<?= (int) ($post['list_id'] ?? 0) === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?></select></div>
    <label class="check" for="f-send_optin"><input type="checkbox" id="f-send_optin" name="send_optin" value="1"<?= !empty($post['send_optin']) ? ' checked' : '' ?>><span>Trimite e-mailul de confirmare a abonării persoanelor din fișier</span></label>
    <div class="note" data-show-if="send_optin=1">
      <p>Folosește această opțiune doar dacă persoanele au cerut explicit să primească materiale (de exemplu, s-au înscris pe o listă la un eveniment). Fiecare primește un e-mail cu un link de confirmare; abia după ce dă clic devine abonat. Adresele dezabonate anterior sunt sărite automat.</p>
      <label class="check" for="f-optin_confirm"><input type="checkbox" id="f-optin_confirm" name="optin_confirm" value="1"<?= !empty($errors['optin_confirm']) ? ' aria-invalid="true"' : '' ?>><span>Confirm că persoanele din fișier au cerut să primească materiale de la noi.</span></label>
      <?php if (!empty($errors['optin_confirm'])): ?><p class="err" id="f-optin_confirm-err"><?= e($errors['optin_confirm']) ?></p><?php endif; ?>
    </div>
  </section>
  <div class="sticky-actions">
    <button class="adm-btn adm-btn--ghost" type="submit" name="action" value="reset" formnovalidate>Alt fișier</button>
    <button class="adm-btn adm-btn--gold" type="submit" name="action" value="import" data-confirm="Importă <?= count($data['rows']) ?> rânduri în CRM?">Importă</button>
  </div>
</form>

<?php else: $r = $report; ?>
<section class="adm-card">
  <h2>Importul s-a încheiat</h2>
  <div class="adm-stats">
    <div class="stat"><div class="k">Contacte noi</div><div class="v" data-count="<?= (int) $r['created'] ?>"><?= (int) $r['created'] ?></div></div>
    <div class="stat"><div class="k">Actualizate</div><div class="v" data-count="<?= (int) $r['updated'] ?>"><?= (int) $r['updated'] ?></div></div>
    <div class="stat"><div class="k">Respinse</div><div class="v" data-count="<?= (int) ($r['invalid'] + $r['duplicates']) ?>"><?= (int) ($r['invalid'] + $r['duplicates']) ?></div><div class="d"><?= (int) $r['invalid'] ?> fără e-mail valid, <?= (int) $r['duplicates'] ?> duplicate în fișier</div></div>
  </div>
  <dl class="dl">
    <dt>Rânduri citite</dt><dd><?= (int) $r['rows'] ?></dd>
    <dt>Adăugate în listă</dt><dd><?= (int) $r['listed'] ?></dd>
    <dt>Confirmări de abonare trimise</dt><dd><?= (int) $r['optin_sent'] ?><?= $r['optin_sent'] ? ' (pleacă la următoarea rulare cron)' : '' ?></dd>
    <dt>Deja abonați sau în așteptare</dt><dd><?= (int) $r['already'] ?></dd>
    <dt>Adrese suprimate (dezabonate)</dt><dd><?= (int) $r['suppressed'] ?> — nu primesc nimic</dd>
  </dl>
  <p class="btn-row"><a class="adm-btn" href="<?= e(url('/admin/contacte')) ?>">Vezi contactele</a><a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/marketing/import')) ?>">Alt import</a></p>
</section>
<?php endif; ?>
