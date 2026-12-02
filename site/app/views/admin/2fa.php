<?php defined('RADIANT') || exit; use Radiant\Form; ?>
<h1>Verificare în doi pași</h1>
<p class="muted">Introdu codul de 6 cifre din aplicația de autentificare. Dacă nu ai telefonul la tine, poți folosi unul dintre codurile de recuperare.</p>
<?php if ($error): ?><div class="adm-flash adm-flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/admin/autentificare/2fa')) ?>">
  <?= csrf_field() ?>
  <?= Form::input('code', 'Cod', [], [], ['required' => true, 'autocomplete' => 'one-time-code', 'inputmode' => 'text', 'maxlength' => 20, 'hint' => '6 cifre din aplicație sau un cod de recuperare de forma XXXXX-XXXXX.']) ?>
  <button class="adm-btn adm-btn--gold" type="submit">Verifică</button>
</form>
<p class="small"><a href="<?= e(url('/admin/autentificare')) ?>">Înapoi la autentificare</a></p>
