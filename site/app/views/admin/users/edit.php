<?php defined('RADIANT') || exit; use Radiant\Form; use Radiant\Security\Auth;
$locked = $u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time();
$btn = static fn(string $action, string $label, string $cls = 'adm-btn--ghost', string $confirm = '') =>
    '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '"><button class="adm-btn ' . e($cls) . '" type="submit"'
    . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . e($label) . '</button></form>';
?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/utilizatori')) ?>">Utilizatori</a></p>
  <h1><?= e($u['name']) ?></h1>
  <p><?= e($u['email']) ?> · <?= e(Auth::ROLES[$u['role']] ?? $u['role']) ?>
    · <?= (int) $u['active'] ? ($locked ? '<span class="chip chip--err">blocat temporar</span>' : '<span class="chip chip--ok">activ</span>') : '<span class="chip">dezactivat</span>' ?></p></div>
</div>

<?php if ($temp): ?>
<section class="adm-card adm-card--dark temp-pw" role="status">
  <h2>Parola temporară</h2>
  <p>Transmite-o persoanei pe un canal sigur (de exemplu, în persoană sau prin telefon). La prima autentificare va trebui să o schimbe. Nu o vei mai putea vedea după ce părăsești pagina.</p>
  <p class="secret secret--dark" id="temp-pw"><?= e($temp) ?></p>
  <button type="button" class="adm-btn adm-btn--quiet" data-copy="#temp-pw">Copiază parola</button>
</section>
<?php endif; ?>

<div class="adm-grid adm-grid--side">
  <div>
    <section class="adm-card">
      <h2>Date și rol</h2>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save">
        <?= Form::input('name', 'Nume', $values, $errors, ['required' => true, 'maxlength' => 120]) ?>
        <?= Form::select('role', 'Rol', Auth::ROLES, $values, $errors, ['required' => true,
            'hint' => $self ? 'Nu îți poți schimba propriul rol.' : ($isLastAdmin ? 'Este singurul administrator activ: rolul nu poate fi schimbat.' : null)]) ?>
        <button class="adm-btn" type="submit">Salvează</button>
      </form>
    </section>
    <section class="adm-card">
      <h2>Activitate recentă</h2>
      <?php if (!$activity): ?><p class="muted small">Nicio acțiune înregistrată.</p>
      <?php else: ?><ul class="timeline"><?php foreach ($activity as $a): ?><li class="sys"><time><?= e(fmt_dt($a['created_at'])) ?></time><?= e($a['action']) ?><?= $a['entity'] ? ' · ' . e($a['entity']) . ($a['entity_id'] ? ' #' . e($a['entity_id']) : '') : '' ?></li><?php endforeach; ?></ul>
      <p class="small"><a href="<?= e(url('/admin/audit?utilizator=' . $u['id'])) ?>">Tot jurnalul pentru acest utilizator</a></p><?php endif; ?>
    </section>
  </div>
  <aside>
    <section class="adm-card">
      <h2>Acces</h2>
      <dl class="dl small">
        <dt>Creat</dt><dd><?= e(fmt_dt($u['created_at'])) ?></dd>
        <dt>Ultima autentificare</dt><dd><?= $u['last_login_at'] ? e(fmt_dt($u['last_login_at'])) : 'niciodată' ?></dd>
        <dt>Verificare în doi pași</dt><dd><?= (int) $u['totp_enabled'] ? 'activă' : ($u['role'] === 'admin' ? 'se configurează la prima autentificare' : 'inactivă') ?></dd>
        <?php if ($invitePending): ?><dt>Invitație</dt><dd>link valabil, nefolosit încă</dd><?php endif; ?>
        <?php if ($locked): ?><dt>Blocat până la</dt><dd><?= e(fmt_dt($u['locked_until'])) ?></dd><?php endif; ?>
      </dl>
      <div class="btn-col">
        <?php if ($locked): ?><?= $btn('unlock', 'Deblochează') ?><?php endif; ?>
        <?php if ((int) $u['active']): ?>
          <?= $btn('invite', 'Trimite link de setare a parolei') ?>
          <?php if (!$self): ?>
            <?= $btn('temp_password', 'Generează parolă temporară', 'adm-btn--ghost', 'Parola actuală a persoanei nu va mai funcționa.') ?>
            <?php if ((int) $u['totp_enabled']): ?><?= $btn('reset_2fa', 'Resetează verificarea în doi pași', 'adm-btn--ghost', 'Persoana va trebui să configureze din nou aplicația de autentificare (de exemplu, după pierderea telefonului).') ?><?php endif; ?>
            <?php if (!$isLastAdmin): ?><?= $btn('deactivate', 'Dezactivează contul', 'adm-btn--danger', 'Persoana nu se va mai putea autentifica. Istoricul rămâne.') ?><?php endif; ?>
          <?php endif; ?>
        <?php else: ?>
          <?= $btn('activate', 'Reactivează contul', 'adm-btn--gold') ?>
        <?php endif; ?>
      </div>
    </section>
  </aside>
</div>
