<?php defined('RADIANT') || exit; use Radiant\Form; ?>
<h1>Alege o parolă nouă</h1>
<p class="muted">Minimum 12 caractere. O frază ușor de reținut este mai sigură decât un cuvânt complicat.</p>
<form method="post" action="<?= e(url('/admin/resetare-parola/' . $token)) ?>">
  <?= csrf_field() ?>
  <?= Form::input('password', 'Parola nouă', [], $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'maxlength' => 200]) ?>
  <?= Form::input('password2', 'Repetă parola', [], $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'maxlength' => 200]) ?>
  <button class="adm-btn adm-btn--gold" type="submit">Salvează parola</button>
</form>
