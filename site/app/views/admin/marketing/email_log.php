<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Controllers\Admin\MarketingController as M;
$qv = static fn(string $k) => (string) ($q[$k] ?? '');
$chip = ['queued' => '', 'sending' => 'chip--info', 'sent' => 'chip--ok', 'failed' => 'chip--err', 'skipped' => 'chip--warn', 'cancelled' => ''];
$dchip = ['delivered' => 'chip--ok', 'bounced' => 'chip--err', 'complained' => 'chip--err', 'deferred' => 'chip--warn'];
$dlabel = ['delivered' => 'livrat', 'bounced' => 'respins', 'complained' => 'marcat spam', 'deferred' => 'amânat'];
?>
<div class="adm-head">
  <div><h1>Jurnal e-mailuri</h1>
  <p>„Acceptat de server” înseamnă că serverul SMTP a preluat mesajul. Livrarea în căsuța destinatarului apare separat, doar dacă furnizorul raportează prin webhook<?= $webhook ? '' : ' (momentan neconfigurat)' ?>.</p></div>
</div>
<p class="btn-row small">
  <?php foreach (M::QUEUE_STATUSES as $k => $l): ?><a class="chip <?= e($chip[$k]) ?>" href="<?= e($ctl->qs(['status' => $k, 'pagina' => null])) ?>"><?= e($l) ?>: <?= (int) ($summary[$k] ?? 0) ?></a><?php endforeach; ?>
</p>
<section class="adm-card adm-card--flush">
  <form class="filters" method="get" data-autosubmit>
    <div class="field field--wide"><label for="f-q">Adresă</label><input id="f-q" name="q" type="search" value="<?= e($qv('q')) ?>" placeholder="caută după adresa destinatarului"></div>
    <div class="field"><label for="f-status">Stare</label><select id="f-status" name="status"><option value="">Toate</option><?php foreach (M::QUEUE_STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= $qv('status') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-cat">Categorie</label><select id="f-cat" name="categorie"><option value="">Toate</option><?php foreach (M::CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>"<?= $qv('categorie') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-tip">Tip</label><select id="f-tip" name="tip"><option value="">Toate</option><option value="transactional"<?= $qv('tip') === 'transactional' ? ' selected' : '' ?>>Tranzacțional</option><option value="marketing"<?= $qv('tip') === 'marketing' ? ' selected' : '' ?>>Marketing</option></select></div>
    <button class="adm-btn adm-btn--ghost" type="submit">Caută</button>
  </form>
  <?php if (!$rows): ?><div class="empty"><strong>Niciun mesaj.</strong><?= array_filter($q) ? 'Schimbă filtrele.' : 'Mesajele trimise de site apar aici.' ?></div>
  <?php else: ?>
  <div class="adm-table-wrap"><table class="adm-table adm-table--stack">
    <thead><tr><th>Creat</th><th>Destinatar și subiect</th><th>Stare SMTP</th><th>Eroare</th><th>Livrare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="Creat" class="nowrap"><?= e(fmt_dt($r['created_at'])) ?></td>
        <td data-label="Destinatar"><strong><?= e($r['to_email']) ?></strong><br><span class="small muted"><?= e(str_limit((string) $r['subject'], 80)) ?> · <?= e(M::CATEGORIES[$r['category']] ?? $r['category']) ?></span></td>
        <td data-label="Stare SMTP"><span class="chip <?= e($chip[$r['status']] ?? '') ?>"><?= e(M::QUEUE_STATUSES[$r['status']] ?? $r['status']) ?></span>
          <?php if ($r['sent_at']): ?><br><span class="small muted"><?= e(fmt_dt($r['sent_at'])) ?></span><?php endif; ?>
          <?php if ($r['status'] === 'queued' && (int) $r['attempts'] > 0): ?><br><span class="small muted">încercarea <?= (int) $r['attempts'] + 1 ?> la <?= e(fmt_dt($r['next_attempt_at'])) ?></span><?php endif; ?></td>
        <td data-label="Eroare" class="small"><?= $r['last_error'] ? e($r['last_error']) : '<span class="muted">—</span>' ?></td>
        <td data-label="Livrare"><?= $r['delivery_status'] ? '<span class="chip ' . e($dchip[$r['delivery_status']] ?? '') . '">' . e($dlabel[$r['delivery_status']] ?? $r['delivery_status']) . '</span>' : '<span class="muted small">nu se știe</span>' ?></td>
        <td><?php if ($r['status'] === 'failed'): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="retry"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="adm-btn adm-btn--ghost adm-btn--small" type="submit"<?= ($r['template'] === 'raw' && !(int) $r['has_body']) ? ' disabled title="Conținutul nu se mai păstrează"' : '' ?>>Retrimite</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?= View::partial('admin/marketing/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
  <?php endif; ?>
</section>
