<?php defined('RADIANT') || exit; ?>
<div class="adm-head"><div><h1>Coduri de recuperare</h1><p>Păstrează-le într-un loc sigur (manager de parole sau tipărite). Fiecare cod funcționează o singură dată, dacă nu ai acces la telefon. Nu le vei mai putea vedea după ce părăsești pagina.</p></div></div>
<div class="adm-card">
  <div class="codes" id="codes"><?php foreach ($codes as $c): ?><span><?= e($c) ?></span><?php endforeach; ?></div>
  <div class="btn-row">
    <button type="button" class="adm-btn adm-btn--ghost" data-copy="#codes">Copiază codurile</button>
    <a class="adm-btn adm-btn--gold" href="<?= e(url('/admin')) ?>">Le-am salvat, continuă</a>
  </div>
</div>
