<?php defined('RADIANT') || exit; use Radiant\Form; use Radiant\Security\Auth;
$roleHelp = ['admin' => 'Acces complet, inclusiv setări, utilizatori și actualizări. Verificarea în doi pași este obligatorie.',
    'sales' => 'CRM, solicitări, date financiare din diagnostic, export, e-mail marketing.',
    'editor' => 'Conținut, imagini, prima pagină și întrebările Radarului. Fără acces la contacte.'];
?>
<div class="adm-head">
  <div><h1>Utilizatori</h1><p>Cine are acces la administrare și ce poate face. Fiecare persoană are contul ei; nu împărțiți parole.</p></div>
</div>
<div class="adm-grid adm-grid--side">
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>Conturi</h2><span class="small muted"><?= count($users) ?> în total</span></div>
    <div class="adm-table-wrap"><table class="adm-table adm-table--stack">
      <thead><tr><th>Persoană</th><th>Rol</th><th>Stare</th><th>Ultima autentificare</th></tr></thead>
      <tbody><?php foreach ($users as $x): $locked = $x['locked_until'] && strtotime($x['locked_until'] . ' UTC') > time(); ?>
        <tr>
          <td data-label="Persoană"><a class="rowlink" href="<?= e(url('/admin/utilizatori/' . $x['id'])) ?>"><?= e($x['name']) ?></a><?= (int) $x['id'] === (int) $me['id'] ? ' <span class="chip chip--plain">tu</span>' : '' ?><br><span class="small muted"><?= e($x['email']) ?></span></td>
          <td data-label="Rol"><?= e(Auth::ROLES[$x['role']] ?? $x['role']) ?></td>
          <td data-label="Stare">
            <?php if (!(int) $x['active']): ?><span class="chip">dezactivat</span>
            <?php elseif ($locked): ?><span class="chip chip--err">blocat temporar</span>
            <?php else: ?><span class="chip chip--ok">activ</span><?php endif; ?>
            <?= (int) $x['totp_enabled'] ? '<span class="chip chip--plain chip--gold">2FA</span>' : '' ?>
            <?= (int) $x['must_change_password'] ? '<span class="chip chip--warn">parolă temporară</span>' : '' ?>
          </td>
          <td data-label="Ultima autentificare"><?= $x['last_login_at'] ? e(fmt_dt($x['last_login_at'])) : '<span class="muted">niciodată</span>' ?></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
  </section>
  <section class="adm-card">
    <h2>Cont nou</h2>
    <?= Form::errorSummary($errors) ?>
    <form method="post" action="<?= e(url('/admin/utilizatori')) ?>"><?= csrf_field() ?>
      <?= Form::input('name', 'Nume', $values, $errors, ['required' => true, 'maxlength' => 120, 'autocomplete' => 'off']) ?>
      <?= Form::input('email', 'E-mail', $values, $errors, ['type' => 'email', 'required' => true, 'maxlength' => 190, 'autocomplete' => 'off']) ?>
      <?= Form::select('role', 'Rol', Auth::ROLES, $values, $errors, ['required' => true]) ?>
      <ul class="small muted role-help"><?php foreach ($roleHelp as $k => $t): ?><li><strong><?= e(Auth::ROLES[$k]) ?>:</strong> <?= e($t) ?></li><?php endforeach; ?></ul>
      <?= Form::radios('method', 'Cum primește acces', ['invite' => 'Invitație pe e-mail', 'temp' => 'Parolă temporară, afișată acum'], $values['method'], $errors) ?>
      <button class="adm-btn adm-btn--gold" type="submit">Creează contul</button>
    </form>
  </section>
</div>
