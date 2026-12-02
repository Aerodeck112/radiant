<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Marketing\Campaigns; ?>
<div class="adm-head">
  <div><h1>E-mail marketing</h1><p>Campaniile ajung doar la persoanele care și-au confirmat abonarea prin e-mail și nu s-au dezabonat.</p></div>
  <div class="actions"><a class="adm-btn adm-btn--gold" href="<?= e(url('/admin/marketing/campanii/nou')) ?>">Campanie nouă</a></div>
</div>
<?= View::partial('admin/marketing/_tabs', ['tab' => 'index']) ?>
<div class="adm-stats">
  <div class="stat"><div class="k">Abonați confirmați</div><div class="v" data-count="<?= (int) $counts['subscribed'] ?>"><?= (int) $counts['subscribed'] ?></div><div class="d"><?= (int) $confirmedMonth ?> confirmări în ultimele 30 de zile</div></div>
  <div class="stat"><div class="k">Așteaptă confirmarea</div><div class="v" data-count="<?= (int) $counts['pending'] ?>"><?= (int) $counts['pending'] ?></div><div class="d">au primit linkul, nu au confirmat încă</div></div>
  <div class="stat"><div class="k">Dezabonați</div><div class="v" data-count="<?= (int) $counts['unsubscribed'] ?>"><?= (int) $counts['unsubscribed'] ?></div><div class="d"><?= (int) $suppressed ?> adrese în lista de suprimare</div></div>
</div>
<section class="adm-card adm-card--flush">
  <div class="adm-card-head"><h2>Campanii</h2>
    <form method="get" data-autosubmit><label class="sr-only" for="f-st">Stare</label>
      <select id="f-st" name="status"><option value="">Toate stările</option><?php foreach (Campaigns::STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $status ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <noscript><button class="adm-btn adm-btn--ghost adm-btn--small">Filtrează</button></noscript></form>
  </div>
  <?php if (!$campaigns): ?>
    <div class="empty"><strong><?= $status ? 'Nicio campanie cu această stare.' : 'Încă nu ai nicio campanie.' ?></strong>Pornește de la un șablon sau scrie direct mesajul.</div>
  <?php else: ?>
  <div class="adm-table-wrap"><table class="adm-table adm-table--stack">
    <thead><tr><th>Campanie</th><th>Stare</th><th>Programare</th><th class="num">Acceptate</th><th class="num">Eșuate</th><th class="num">În coadă</th></tr></thead>
    <tbody><?php foreach ($campaigns as $c): $s = $c['stats']; ?>
      <tr>
        <td data-label="Campanie"><a class="rowlink" href="<?= e(url('/admin/marketing/campanii/' . $c['id'])) ?>"><?= e($c['name']) ?></a><br><span class="small muted"><?= e($c['subject']) ?></span></td>
        <td data-label="Stare"><?= View::partial('admin/marketing/_status', ['status' => $c['status']]) ?></td>
        <td data-label="Programare"><?= $c['scheduled_at'] ? e(fmt_dt($c['scheduled_at'])) : '<span class="muted">—</span>' ?></td>
        <td data-label="Acceptate" class="num"><?= (int) $s['sent'] ?></td>
        <td data-label="Eșuate" class="num"><?= (int) $s['failed'] ?></td>
        <td data-label="În coadă" class="num"><?= (int) ($s['queued'] + $s['sending']) ?></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?= View::partial('admin/marketing/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
  <?php endif; ?>
</section>
