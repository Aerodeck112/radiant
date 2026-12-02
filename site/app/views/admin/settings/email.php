<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form; $v = $values; ?>
<div class="adm-head"><div><h1>E-mail</h1><p>Contul prin care site-ul trimite notificări, rapoarte, confirmări de abonare și campanii. Datele SMTP se găsesc în cPanel → Email Accounts → Connect Devices.</p></div></div>
<?= View::partial('admin/settings/_tabs', ['tab' => 'email']) ?>

<?php if ($test): ?>
<section class="adm-card smtp-result smtp-result--<?= $test['ok'] ? 'ok' : 'err' ?>" role="status">
  <h2><?= $test['ok'] ? 'Mesajul de test a fost acceptat de server' : 'Testul nu a reușit' ?></h2>
  <p><?= e($test['message']) ?></p>
  <?php if ($test['ok']): ?><p class="small muted">Verifică și căsuța destinatarului (inclusiv Spam). Acceptarea de către server nu garantează livrarea.</p><?php endif; ?>
  <?php if ($test['transcript']): ?><details class="smtp-log"><summary>Dialogul cu serverul SMTP</summary><pre><?= e(implode("\n", $test['transcript'])) ?></pre></details><?php endif; ?>
</section>
<?php endif; ?>

<div class="adm-grid adm-grid--side">
  <form method="post" action="<?= e(url('/admin/setari/email')) ?>" data-dirty><?= csrf_field() ?><input type="hidden" name="action" value="save">
    <?= Form::errorSummary(array_diff_key($errors, ['test_to' => 1])) ?>
    <section class="adm-card">
      <h2>Server</h2>
      <?= Form::radios('transport', 'Metoda de trimitere', ['smtp' => 'SMTP (recomandat)', 'mail' => 'Funcția mail() a serverului'], $v['transport'], $errors) ?>
      <div data-show-if="transport=smtp">
        <div class="form-grid">
          <?= Form::input('host', 'Server SMTP', $v, $errors, ['maxlength' => 190, 'placeholder' => 'mail.domeniu.ro', 'autocomplete' => 'off']) ?>
          <?= Form::input('port', 'Port', $v, $errors, ['type' => 'number', 'min' => 1, 'max' => 65535, 'hint' => '465 pentru SSL, 587 pentru TLS.']) ?>
          <?= Form::select('encryption', 'Criptare', ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', 'none' => 'Fără (nerecomandat)'], $v, $errors) ?>
          <?= Form::input('user', 'Utilizator', $v, $errors, ['maxlength' => 190, 'autocomplete' => 'off', 'hint' => 'De obicei adresa completă de e-mail.']) ?>
        </div>
        <div class="field"><label for="f-pass">Parolă <span class="muted">(opțional)</span></label>
          <input id="f-pass" name="pass" type="password" autocomplete="new-password" maxlength="500" aria-describedby="f-pass-hint" placeholder="<?= $hasPass ? '••••••••  (salvată)' : '' ?>">
          <p class="hint" id="f-pass-hint"><?= $hasPass ? 'Parola salvată nu se afișează. Lasă gol ca să o păstrezi.' : 'Se păstrează criptată.' ?></p></div>
        <?php if ($hasPass): ?><?= Form::check('pass_clear', 'Șterge parola salvată', false) ?><?php endif; ?>
        <?= Form::check('verify_peer', 'Verifică certificatul serverului (recomandat)', (bool) $v['verify_peer']) ?>
      </div>
    </section>
    <section class="adm-card">
      <h2>Expeditor</h2>
      <div class="form-grid">
        <?= Form::input('from_email', 'Adresa expeditorului', $v, $errors, ['type' => 'email', 'required' => true, 'maxlength' => 190, 'hint' => 'Folosește o adresă pe domeniul site-ului, ca mesajele să nu ajungă în Spam.']) ?>
        <?= Form::input('from_name', 'Numele expeditorului', $v, $errors, ['maxlength' => 120]) ?>
        <?= Form::input('reply_to', 'Răspunsurile merg la', $v, $errors, ['type' => 'email', 'maxlength' => 190]) ?>
        <?= Form::input('batch_limit', 'Mesaje trimise la o rulare (la 5 minute)', $v, $errors, ['type' => 'number', 'min' => 1, 'max' => 1000, 'hint' => 'Respectă limita orară a găzduirii (de exemplu, 40 la 5 minute = 480 pe oră).']) ?>
      </div>
    </section>
    <div class="sticky-actions"><button class="adm-btn adm-btn--gold" type="submit">Salvează</button></div>
  </form>
  <aside>
    <section class="adm-card">
      <h2>Trimite un e-mail de test</h2>
      <?php if ($lastTest): ?><p class="small">Ultimul test: <?= e(fmt_dt($lastTest['at'])) ?> · <?= !empty($lastTest['ok']) ? '<span class="chip chip--ok">reușit</span>' : '<span class="chip chip--err">eșuat</span>' ?></p><?php endif; ?>
      <form method="post" action="<?= e(url('/admin/setari/email')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="test">
        <?= Form::input('test_to', 'Adresa destinatarului', $v, $errors, ['type' => 'email', 'required' => true, 'maxlength' => 190]) ?>
        <button class="adm-btn" type="submit">Trimite testul</button></form>
      <p class="small muted">Testul folosește setările salvate. Salvează întâi modificările.</p>
    </section>
    <section class="adm-card">
      <h2>Confirmări de livrare</h2>
      <p class="small">Opțional. Dacă furnizorul de e-mail (de exemplu, un serviciu tranzacțional) poate trimite evenimente „livrat / respins / spam” către o adresă web, folosește adresa de mai jos. Fără ea, jurnalul arată doar dacă serverul SMTP a acceptat mesajul.</p>
      <?php if ($webhookUrl): ?>
        <p class="secret small" id="wh-url"><?= e($webhookUrl) ?></p>
        <div class="btn-row"><button type="button" class="adm-btn adm-btn--ghost adm-btn--small" data-copy="#wh-url">Copiază</button>
          <form method="post" action="<?= e(url('/admin/setari/email')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="webhook_new"><button class="adm-btn adm-btn--ghost adm-btn--small" data-confirm="Adresa veche nu va mai funcționa.">Generează alta</button></form>
          <form method="post" action="<?= e(url('/admin/setari/email')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="webhook_off"><button class="adm-btn adm-btn--danger adm-btn--small" data-confirm="Confirmările de livrare nu vor mai fi primite.">Dezactivează</button></form></div>
        <p class="small muted">Format așteptat: JSON cu <code>message_id</code> și <code>event</code> (delivered, bounced, complained, deferred).</p>
      <?php else: ?>
        <form method="post" action="<?= e(url('/admin/setari/email')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="webhook_new"><button class="adm-btn adm-btn--ghost">Generează adresa webhook</button></form>
      <?php endif; ?>
    </section>
  </aside>
</div>
