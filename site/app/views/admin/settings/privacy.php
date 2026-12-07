<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form; ?>
<div class="adm-head"><div><h1>Confidențialitate și retenție</h1><p>Cât timp păstrează site-ul datele și ce text acceptă oamenii când se abonează. Termenele trebuie să corespundă politicii de confidențialitate publicate.</p></div></div>
<?= View::partial('admin/settings/_tabs', ['tab' => 'privacy']) ?>
<div class="adm-grid adm-grid--side">
  <section class="adm-card">
    <h2>Termene de păstrare</h2>
    <p class="small muted">0 = nu se șterge automat. Curățenia rulează o dată pe zi, prin sarcinile programate<?= $lastRun ? ' (ultima: ' . e(fmt_dt($lastRun)) . ')' : '' ?>. Contactele abonate nu sunt șterse automat.</p>
    <?= Form::errorSummary(array_diff_key($errors, ['consent_body' => 1, 'consent_body_en' => 1])) ?>
    <form method="post" action="<?= e(url('/admin/setari/confidentialitate')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="retention">
      <div class="form-grid">
        <?php foreach ($labels as $k => [$l, $hint]): ?>
          <?= Form::input($k, $l, [$k => (string) $values[$k]], $errors, ['type' => 'number', 'min' => 0, 'max' => 3650, 'required' => true, 'hint' => $hint]) ?>
        <?php endforeach; ?>
      </div>
      <button class="adm-btn" type="submit" data-confirm="Datele mai vechi decât noile termene vor fi șterse la următoarea curățenie zilnică. Ștergerea nu poate fi anulată.">Salvează termenele</button>
    </form>
  </section>
  <aside>
    <section class="adm-card">
      <h2>Textul de consimțământ pentru e-mail</h2>
      <p class="small muted">Apare lângă căsuța de abonare și în e-mailul de confirmare. Fiecare modificare creează o versiune nouă; consimțămintele vechi rămân legate de textul acceptat atunci.</p>
      <p class="small"><span class="chip chip--gold">Versiunea <?= (int) $current['version'] ?></span> activă din <?= e(fmt_dt($current['created_at'])) ?></p>
      <form method="post" action="<?= e(url('/admin/setari/confidentialitate')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="consent">
        <?= Form::textarea('consent_body', 'Text nou', ['consent_body' => $consentBody], $errors, ['rows' => 5, 'maxlength' => 1000, 'required' => true]) ?>
        <button class="adm-btn" type="submit" data-confirm="Se creează o versiune nouă a textului. Cea veche nu poate fi reactivată.">Publică versiunea nouă</button></form>
    </section>
    <section class="adm-card">
      <h2>Textul de consimțământ, în engleză</h2>
      <p class="small muted">Apare pe formularele din varianta în engleză a site-ului (/en/…) și în e-mailurile de confirmare trimise în engleză. Are versiuni separate.</p>
      <p class="small"><?php if (!empty($currentEn['id'])): ?><span class="chip chip--gold">Versiunea <?= (int) $currentEn['version'] ?></span> activă din <?= e(fmt_dt($currentEn['created_at'])) ?><?php else: ?><span class="chip">Text implicit</span> nepublicat încă<?php endif; ?></p>
      <form method="post" action="<?= e(url('/admin/setari/confidentialitate')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="consent_en">
        <?= Form::textarea('consent_body_en', 'Text nou, în engleză', ['consent_body_en' => $consentBodyEn], $errors, ['rows' => 5, 'maxlength' => 1000, 'required' => true, 'lang' => 'en']) ?>
        <button class="adm-btn" type="submit" data-confirm="Se creează o versiune nouă a textului în engleză. Cea veche nu poate fi reactivată.">Publică versiunea în engleză</button></form>
    </section>
    <section class="adm-card">
      <h2>Istoric</h2>
      <ol class="timeline"><?php foreach ($history as $h): ?>
        <li<?= in_array((int) $h['id'], [(int) ($current['id'] ?? 0), (int) ($currentEn['id'] ?? 0)], true) ? '' : ' class="sys"' ?>><time><?= $h['purpose'] === \Radiant\Marketing\Consent::PURPOSE_EN ? 'EN · ' : '' ?>Versiunea <?= (int) $h['version'] ?> · <?= e(fmt_dt($h['created_at'])) ?> · <?= (int) $h['uses'] ?> înregistrări</time><?= e($h['body']) ?></li>
      <?php endforeach; ?></ol>
    </section>
  </aside>
</div>
