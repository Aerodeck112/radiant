<?php defined('RADIANT') || exit; use Radiant\Form; ?>
<h1>Parolă uitată</h1>
<?php if ($sent): ?>
  <div class="adm-flash adm-flash--ok" role="status">Dacă adresa aparține unui cont activ, am trimis un link de resetare valabil 60 de minute. Verifică și dosarul de spam.</div>
  <p class="small"><a href="<?= e(url('/admin/autentificare')) ?>">Înapoi la autentificare</a></p>
<?php else: ?>
  <p class="muted">Scrie adresa contului. Îți trimitem un link pentru a alege o parolă nouă.</p>
  <form method="post" action="<?= e(url('/admin/parola-uitata')) ?>">
    <?= csrf_field() ?>
    <?= Form::input('email', 'E-mail', $values, [], ['type' => 'email', 'required' => true, 'autocomplete' => 'username']) ?>
    <button class="adm-btn adm-btn--gold" type="submit">Trimite linkul</button>
  </form>
  <p class="small"><a href="<?= e(url('/admin/autentificare')) ?>">Înapoi la autentificare</a></p>
<?php endif; ?>
