<?php defined('RADIANT') || exit; use Radiant\View;
$qv = static fn(string $k) => (string) ($q[$k] ?? '');
?>
<div class="adm-head"><div><h1>Jurnal de audit</h1><p>Operațiunile sensibile din administrare și de pe site. Nu conține parole, coduri sau valori financiare; IP-urile sunt mascate.</p></div></div>
<?= View::partial('admin/settings/_tabs', ['tab' => 'audit']) ?>
<section class="adm-card adm-card--flush">
  <form class="filters" method="get" data-autosubmit>
    <div class="field"><label for="f-u">Utilizator</label><select id="f-u" name="utilizator"><option value="">Toți</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= $qv('utilizator') === (string) $u['id'] ? ' selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-a">Acțiune</label><select id="f-a" name="actiune"><option value="">Toate</option><?php foreach ($prefixes as $p): ?><option value="<?= e($p) ?>"<?= $qv('actiune') === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-d1">De la</label><input id="f-d1" type="date" name="de_la" value="<?= e($qv('de_la')) ?>"></div>
    <div class="field"><label for="f-d2">Până la</label><input id="f-d2" type="date" name="pana_la" value="<?= e($qv('pana_la')) ?>"></div>
    <noscript><button class="adm-btn adm-btn--ghost" type="submit">Filtrează</button></noscript>
  </form>
  <?php if (!$rows): ?><div class="empty"><strong>Nicio înregistrare.</strong>Schimbă filtrele.</div>
  <?php else: ?>
  <div class="adm-table-wrap"><table class="adm-table adm-table--stack">
    <thead><tr><th>Moment</th><th>Cine</th><th>Acțiune</th><th>Obiect</th><th>Detalii</th><th>IP</th></tr></thead>
    <tbody><?php foreach ($rows as $r): $d = json_dec($r['details'], []); ?>
      <tr><td data-label="Moment" class="nowrap"><?= e(fmt_dt($r['created_at'], 'd.m.Y H:i:s')) ?></td>
        <td data-label="Cine"><?= $r['user_id'] ? e($r['uname'] ?? ('#' . $r['user_id'])) : '<span class="muted">vizitator / sistem</span>' ?></td>
        <td data-label="Acțiune"><code><?= e($r['action']) ?></code></td>
        <td data-label="Obiect"><?= e($r['entity']) ?><?= $r['entity_id'] !== null ? ' #' . e($r['entity_id']) : '' ?></td>
        <td data-label="Detalii" class="small audit-details"><?php if (is_array($d) && $d): foreach ($d as $k => $val): ?><span><?= e($k) ?>: <?= e(is_scalar($val) || $val === null ? var_export($val, true) : json_enc($val)) ?></span> <?php endforeach; else: ?><span class="muted">—</span><?php endif; ?></td>
        <td data-label="IP" class="small"><?= e((string) $r['ip']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?= View::partial('admin/marketing/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
  <?php endif; ?>
</section>
