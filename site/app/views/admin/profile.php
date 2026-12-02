<?php defined('RADIANT') || exit; use Radiant\Form; use Radiant\Security\Auth; ?>
<div class="adm-head"><div><h1>Profilul meu</h1><p><?= e($u['email']) ?> · <?= e(Auth::ROLES[$u['role']] ?? $u['role']) ?></p></div></div>
<?php if ((int) $u['must_change_password']): ?><div class="note note--warn">Contul a fost creat cu o parolă temporară. Alege o parolă nouă pentru a continua.</div><br><?php endif; ?>
<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <h2>Nume afișat</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="name">
      <?= Form::input('name', 'Nume', $values, $errors, ['required' => true, 'maxlength' => 120, 'autocomplete' => 'name']) ?>
      <button class="adm-btn" type="submit">Salvează</button>
    </form>
  </section>
  <section class="adm-card">
    <h2>Schimbă parola</h2>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <?= Form::input('current', 'Parola actuală', [], $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?= Form::input('password', 'Parola nouă', [], $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'hint' => 'Minimum 12 caractere.']) ?>
      <?= Form::input('password2', 'Repetă parola nouă', [], $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <button class="adm-btn" type="submit">Schimbă parola</button>
    </form>
  </section>
</div>
<section class="adm-card">
  <h2>Verificare în doi pași</h2>
  <?php if ((int) $u['totp_enabled']): ?>
    <p><span class="chip chip--ok">Activă</span> <span class="muted small">Coduri de recuperare rămase: <?= (int) $remaining ?> din 10.</span></p>
  <?php else: ?>
    <p><span class="chip chip--warn">Inactivă</span> <span class="muted small">Recomandăm activarea, mai ales pentru acces la datele de contact.</span></p>
  <?php endif; ?>
  <div class="adm-grid adm-grid--3">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_setup">
      <?= Form::input('current', 'Parola actuală', [], ['current' => $errors['current_2fa_setup'] ?? null], ['type' => 'password', 'id' => 'f-cur-a', 'autocomplete' => 'current-password', 'required' => true]) ?>
      <button class="adm-btn adm-btn--ghost" type="submit"><?= (int) $u['totp_enabled'] ? 'Mută pe alt telefon' : 'Activează' ?></button>
    </form>
    <?php if ((int) $u['totp_enabled']): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_codes">
      <?= Form::input('current', 'Parola actuală', [], ['current' => $errors['current_2fa_codes'] ?? null], ['type' => 'password', 'id' => 'f-cur-b', 'autocomplete' => 'current-password', 'required' => true]) ?>
      <button class="adm-btn adm-btn--ghost" type="submit" data-confirm="Codurile vechi nu vor mai funcționa.">Coduri noi de recuperare</button>
    </form>
    <?php if ($u['role'] !== 'admin'): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_off">
      <?= Form::input('current', 'Parola actuală', [], ['current' => $errors['current_2fa_off'] ?? null], ['type' => 'password', 'id' => 'f-cur-c', 'autocomplete' => 'current-password', 'required' => true]) ?>
      <button class="adm-btn adm-btn--danger" type="submit" data-confirm="Contul va fi protejat doar de parolă.">Dezactivează</button>
    </form>
    <?php endif; endif; ?>
  </div>
</section>
