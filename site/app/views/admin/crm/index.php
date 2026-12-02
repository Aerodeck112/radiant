<?php defined('RADIANT') || exit;
use Radiant\Controllers\Admin\CrmController;
use Radiant\Crm\Contacts;
/** @var \Radiant\Controllers\Admin\AdminController $ctl */
include __DIR__ . '/_chips.php';
$active = array_filter(array_diff_key($f, ['ordine' => 1, 'de_la' => 1, 'pana_la' => 1]), static fn($v) => $v !== '');
?>
<div class="adm-head">
  <div><h1>Contacte</h1><p>Persoanele care au scris, au cerut o ofertă, au folosit Radarul sau au fost adăugate de echipă.</p></div>
  <div class="actions">
    <?php if ($ctl->can('export')): ?><a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/export')) ?>">Export CSV</a><?php endif; ?>
    <?php if ($ctl->can('crm.stages')): ?><a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/etape')) ?>">Etape</a><?php endif; ?>
    <?php if ($ctl->can('crm.edit')): ?><a class="adm-btn adm-btn--gold" href="<?= e(url('/admin/contacte/nou')) ?>">Adaugă contact</a><?php endif; ?>
  </div>
</div>

<section class="adm-card adm-card--flush">
  <form class="filters" method="get" action="<?= e(url('/admin/contacte')) ?>" data-autosubmit role="search">
    <div class="field field--wide"><label for="f-q">Caută</label><input id="f-q" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="Nume, e-mail, firmă sau telefon" maxlength="100"></div>
    <div class="field"><label for="f-etapa">Etapă</label><select id="f-etapa" name="etapa"><option value="">Toate</option>
      <?php foreach ($stages as $id => $n): ?><option value="<?= (int) $id ?>"<?= (string) $id === $f['etapa'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-responsabil">Responsabil</label><select id="f-responsabil" name="responsabil"><option value="">Oricine</option>
      <option value="niciunul"<?= $f['responsabil'] === 'niciunul' ? ' selected' : '' ?>>Nealocat</option>
      <?php foreach ($owners as $id => $n): ?><option value="<?= (int) $id ?>"<?= (string) $id === $f['responsabil'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-tip">A trimis</label><select id="f-tip" name="tip"><option value="">Orice solicitare</option>
      <?php foreach (Contacts::REQUEST_TYPES as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $f['tip'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-sursa">Sursă</label><select id="f-sursa" name="sursa"><option value="">Toate</option>
      <?php foreach ($sources as $s): ?><option value="<?= e($s['source']) ?>"<?= $s['source'] === $f['sursa'] ? ' selected' : '' ?>><?= e(Contacts::REQUEST_TYPES[$s['source']] ?? ($s['source'] === 'diagnostic' ? 'Radarul Radiant' : $s['source'])) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-marketing">Marketing</label><select id="f-marketing" name="marketing"><option value="">Oricare</option>
      <?php foreach (CrmController::MARKETING as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $f['marketing'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-termen">Următorul pas</label><select id="f-termen" name="termen"><option value="">Oricare</option>
      <?php foreach (['intarziat' => 'Întârziat', 'saptamana' => 'În următoarele 7 zile', 'fara' => 'Fără pas stabilit'] as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $f['termen'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-ordine">Ordonare</label><select id="f-ordine" name="ordine">
      <?php foreach (['activitate' => 'Activitate recentă', 'noi' => 'Cele mai noi', 'nume' => 'Nume (A–Z)', 'termen' => 'Termen apropiat'] as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $f['ordine'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div class="btn-row"><button class="adm-btn adm-btn--ghost" type="submit">Filtrează</button>
      <?php if ($active): ?><a class="small" href="<?= e(url('/admin/contacte')) ?>">Șterge filtrele</a><?php endif; ?></div>
  </form>

  <?php if (!$rows): ?>
    <div class="empty">
      <?php if ($active): ?><strong>Niciun contact nu corespunde filtrelor.</strong>Încearcă o căutare mai largă sau <a href="<?= e(url('/admin/contacte')) ?>">șterge filtrele</a>.
      <?php else: ?><strong>Încă nu ai contacte.</strong>Apar aici automat din formularele site-ului și din Radar. Poți adăuga și manual.<?php endif; ?>
    </div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table adm-table--stack crm-list">
      <thead><tr><th scope="col">Contact</th><th scope="col">Etapă</th><th scope="col">Responsabil</th><th scope="col">Următorul pas</th><th scope="col">Ultima activitate</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="Contact"><div><a class="rowlink" href="<?= e(url('/admin/contacte/' . $r['id'])) ?>"><?= e($crmWho($r)) ?></a>
            <span class="crm-sub"><?= e(implode(' · ', array_filter([$r['company'], trim((string) $r['name']) !== '' ? $r['email'] : '', $r['phone']]))) ?></span>
            <?php if ($r['marketing_status'] === 'subscribed'): ?><span class="chip chip--ok chip--plain crm-mini">abonat</span><?php endif; ?></div></td>
          <td data-label="Etapă"><?= $crmStageChip($r['stage_name'], $r['stage_kind']) ?></td>
          <td data-label="Responsabil"><?= $r['owner_name'] ? e($r['owner_name']) : '<span class="muted">nealocat</span>' ?></td>
          <td data-label="Următorul pas"><div><?php if ($r['next_action'] !== ''): ?><span class="crm-next"><?= e($r['next_action']) ?></span> <?= $crmDue($r['next_action_due'], $today) ?><?php else: ?><span class="muted">—</span><?php endif; ?></div></td>
          <td data-label="Activitate" class="nowrap"><?= e(fmt_dt($r['last_activity_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?php include __DIR__ . '/_pager.php'; ?>
</section>
