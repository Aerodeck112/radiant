<?php defined('RADIANT') || exit;
use Radiant\Crm\Contacts;
/** @var \Radiant\Controllers\Admin\AdminController $ctl */
include __DIR__ . '/_chips.php';
$edit = $ctl->can('crm.edit');
?>
<div class="adm-head">
  <div><h1>Solicitări</h1><p>Tot ce a venit prin formularele site-ului și prin Radar, în ordinea sosirii.</p></div>
</div>
<nav class="adm-tabs" aria-label="Stare">
  <a href="<?= e($ctl->qs(['stare' => null, 'pagina' => null])) ?>"<?= $f['stare'] === '' ? ' aria-current="page"' : '' ?>>Active</a>
  <?php foreach (Contacts::REQUEST_STATUSES as $k => $n): ?>
    <a href="<?= e($ctl->qs(['stare' => $k, 'pagina' => null])) ?>"<?= $f['stare'] === $k ? ' aria-current="page"' : '' ?>><?= e($n) ?> <span class="muted">(<?= (int) ($counts[$k] ?? 0) ?>)</span></a>
  <?php endforeach; ?>
</nav>
<section class="adm-card adm-card--flush">
  <form class="filters" method="get" action="<?= e(url('/admin/solicitari')) ?>" data-autosubmit role="search">
    <?php if ($f['stare'] !== ''): ?><input type="hidden" name="stare" value="<?= e($f['stare']) ?>"><?php endif; ?>
    <div class="field field--wide"><label for="f-q">Caută</label><input id="f-q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Nume, e-mail, firmă sau subiect" maxlength="100"></div>
    <div class="field"><label for="f-tip">Tip</label><select id="f-tip" name="tip"><option value="">Toate tipurile</option>
      <?php foreach (Contacts::REQUEST_TYPES as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $f['tip'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="btn-row"><button class="adm-btn adm-btn--ghost" type="submit">Filtrează</button></div>
  </form>
  <?php if (!$rows): ?>
    <div class="empty"><strong><?= $f['q'] !== '' || $f['tip'] !== '' ? 'Nicio solicitare nu corespunde filtrelor.' : 'Nicio solicitare aici.' ?></strong>Solicitările noi apar automat când cineva completează un formular.</div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table adm-table--stack crm-list">
      <thead><tr><th scope="col">Primită</th><th scope="col">De la</th><th scope="col">Tip</th><th scope="col">Stare</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Primită" class="nowrap"><?= e(fmt_dt($r['created_at'])) ?></td>
          <td data-label="De la"><div><a class="rowlink" href="<?= e(url('/admin/contacte/' . $r['contact_id'] . '#solicitari')) ?>"><?= e($crmWho($r)) ?></a>
            <span class="crm-sub"><?= e(implode(' · ', array_filter([$r['company'], $r['subject']]))) ?></span>
            <?php if ((string) $r['message'] !== ''): ?><span class="crm-sub crm-excerpt"><?= e(mb_strimwidth((string) $r['message'], 0, 140, '…')) ?></span><?php endif; ?></div></td>
          <td data-label="Tip"><div><?= e(Contacts::REQUEST_TYPES[$r['type']] ?? $r['type']) ?>
            <?php if ($r['diagnostic_result_id']): ?><br><a class="small" href="<?= e(url('/admin/diagnostice/' . $r['diagnostic_result_id'])) ?>">rezultatul Radarului</a><?php endif; ?></div></td>
          <td data-label="Stare">
            <?php if ($edit): ?>
            <form class="crm-status" method="post" action="<?= e(url('/admin/solicitari/' . $r['id'] . '/stare')) ?>">
              <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
              <label class="sr-only" for="st-<?= (int) $r['id'] ?>">Starea solicitării</label>
              <select id="st-<?= (int) $r['id'] ?>" name="status"><?php foreach (Contacts::REQUEST_STATUSES as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $r['status'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
              <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Salvează</button>
            </form>
            <?php else: ?><?= $crmRequestChip((string) $r['status']) ?><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?php include __DIR__ . '/_pager.php'; ?>
</section>
