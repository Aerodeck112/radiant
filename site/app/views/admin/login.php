<?php defined('RADIANT') || exit; use Radiant\Form; ?>
<h1>Autentificare</h1>
<p class="muted">Panoul de administrare al site-ului.</p>
<?php if ($error): ?><div class="adm-flash adm-flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/admin/autentificare')) ?>" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="next" value="<?= e($next) ?>">
  <?= Form::input('email', 'E-mail', $values, [], ['type' => 'email', 'required' => true, 'autocomplete' => 'username', 'maxlength' => 190]) ?>
  <?= Form::input('password', 'Parolă', [], [], ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password', 'maxlength' => 200]) ?>
  <button class="adm-btn adm-btn--gold" type="submit">Intră în cont</button>
</form>
<p class="small"><a href="<?= e(url('/admin/parola-uitata')) ?>">Ai uitat parola?</a></p>
