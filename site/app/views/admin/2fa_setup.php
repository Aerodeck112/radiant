<?php defined('RADIANT') || exit; use Radiant\Form; ?>
<h1>Activează verificarea în doi pași</h1>
<p class="muted">Pentru conturile de administrator este obligatorie. Durează un minut.</p>
<ol class="small">
  <li>Deschide o aplicație de autentificare (Google Authenticator, Microsoft Authenticator, 1Password, Bitwarden sau alta).</li>
  <li>Scanează codul QR sau introdu manual cheia de mai jos.</li>
  <li>Scrie codul de 6 cifre afișat de aplicație.</li>
</ol>
<div class="qr" data-qr="<?= e($uri) ?>"><noscript><p class="small">Activează JavaScript pentru codul QR sau folosește cheia manuală.</p></noscript></div>
<p class="lbl">Cheie pentru introducere manuală</p>
<p class="secret" id="totp-secret"><?= e($secret) ?></p>
<p><button type="button" class="adm-btn adm-btn--ghost adm-btn--small" data-copy="#totp-secret">Copiază cheia</button></p>
<?php if ($error): ?><div class="adm-flash adm-flash--err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/admin/autentificare/configurare-2fa')) ?>">
  <?= csrf_field() ?>
  <?= Form::input('code', 'Codul din aplicație', [], [], ['required' => true, 'autocomplete' => 'one-time-code', 'inputmode' => 'numeric', 'maxlength' => 7, 'pattern' => '[0-9 ]*']) ?>
  <button class="adm-btn adm-btn--gold" type="submit">Confirmă și activează</button>
</form>
