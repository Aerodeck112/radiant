<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form;
$mk = ['subscribed' => ['chip--ok', 'abonat'], 'pending' => ['chip--warn', 'neconfirmat'], 'unsubscribed' => ['chip--err', 'dezabonat'], 'none' => ['', 'fără abonare']]; ?>
<div class="adm-head">
  <div><?php if ($list): ?><p class="crumbs"><a href="<?= e(url('/admin/marketing/liste')) ?>">Liste</a></p><?php endif; ?>
  <h1><?= $list ? e($list['name']) : 'Liste' ?></h1>
  <p><?= $list ? 'Doar membrii cu abonare confirmată primesc campaniile trimise către această listă.' : 'Grupuri de contacte alese manual sau prin import. O listă nu înseamnă consimțământ: campaniile ajung doar la abonații confirmați.' ?></p></div>
</div>
<?= View::partial('admin/marketing/_tabs', ['tab' => 'lists']) ?>
<?php if ($list): ?>
<div class="adm-grid adm-grid--side">
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>Membri</h2><span class="small muted"><?= (int) $pg['total'] ?> în listă · <?= (int) $eligible ?> pot primi campanii</span></div>
    <?php if (!$members): ?><div class="empty"><strong>Lista este goală.</strong>Adaugă contacte prin <a href="<?= e(url('/admin/marketing/import')) ?>">import CSV</a>.</div>
    <?php else: ?><div class="adm-table-wrap"><table class="adm-table adm-table--stack"><thead><tr><th>Contact</th><th>Abonare</th><th>Adăugat</th><th><span class="sr-only">Acțiuni</span></th></tr></thead><tbody>
      <?php foreach ($members as $m): [$cl, $lb] = $mk[$m['marketing_status']] ?? ['', $m['marketing_status']]; ?>
      <tr><td data-label="Contact"><a class="rowlink" href="<?= e(url('/admin/contacte/' . $m['id'])) ?>"><?= e($m['name'] ?: $m['email']) ?></a><br><span class="small muted"><?= e($m['email']) ?><?= $m['company'] ? ' · ' . e($m['company']) : '' ?></span></td>
        <td data-label="Abonare"><span class="chip <?= e($cl) ?>"><?= e($lb) ?></span></td>
        <td data-label="Adăugat"><?= e(fmt_dt($m['added_at'])) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove_member"><input type="hidden" name="list_id" value="<?= (int) $list['id'] ?>"><input type="hidden" name="contact_id" value="<?= (int) $m['id'] ?>"><button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Scoate</button></form></td></tr>
      <?php endforeach; ?></tbody></table></div>
      <?= View::partial('admin/marketing/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
    <?php endif; ?>
  </section>
  <div>
    <section class="adm-card"><h2>Detalii</h2>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="list_id" value="<?= (int) $list['id'] ?>">
        <?= Form::input('name', 'Nume', $values, $errors, ['required' => true, 'maxlength' => 120]) ?>
        <?= Form::input('description', 'Descriere', $values, $errors, ['maxlength' => 255]) ?>
        <button class="adm-btn" type="submit">Salvează</button></form>
    </section>
    <section class="adm-card"><h2>Ștergere</h2><p class="small muted">Contactele rămân în CRM; se șterge doar gruparea.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="list_id" value="<?= (int) $list['id'] ?>">
        <button class="adm-btn adm-btn--danger" type="submit" data-confirm="Lista „<?= e($list['name']) ?>” va fi ștearsă. Contactele rămân în CRM.">Șterge lista</button></form>
    </section>
  </div>
</div>
<?php else: ?>
<div class="adm-grid adm-grid--side">
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>Toate listele</h2></div>
    <?php if (!$lists): ?><div class="empty"><strong>Nicio listă.</strong>Creează prima listă în formularul alăturat.</div>
    <?php else: ?><div class="adm-table-wrap"><table class="adm-table adm-table--stack"><thead><tr><th>Listă</th><th class="num">Membri</th><th class="num">Abonați confirmați</th></tr></thead><tbody>
      <?php foreach ($lists as $l): ?><tr><td data-label="Listă"><a class="rowlink" href="<?= e(url('/admin/marketing/liste?id=' . $l['id'])) ?>"><?= e($l['name']) ?></a><?= $l['description'] ? '<br><span class="small muted">' . e($l['description']) . '</span>' : '' ?></td>
        <td data-label="Membri" class="num"><?= (int) $l['members'] ?></td><td data-label="Abonați" class="num"><?= (int) $l['subscribed'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
  <section class="adm-card"><h2>Listă nouă</h2>
    <?= Form::errorSummary($errors) ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save">
      <?= Form::input('name', 'Nume', $values, $errors, ['required' => true, 'maxlength' => 120]) ?>
      <?= Form::input('description', 'Descriere', $values, $errors, ['maxlength' => 255]) ?>
      <button class="adm-btn" type="submit">Creează lista</button></form>
  </section>
</div>
<?php endif; ?>
