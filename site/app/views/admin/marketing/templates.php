<?php defined('RADIANT') || exit; use Radiant\View; ?>
<div class="adm-head">
  <div><h1>Șabloane</h1><p>Mesaje de pornire pentru campanii. Poți folosi <code>{{prenume}}</code> și <code>{{companie}}</code>.</p></div>
  <div class="actions"><a class="adm-btn adm-btn--gold" href="<?= e(url('/admin/marketing/sabloane?nou=1')) ?>">Șablon nou</a></div>
</div>
<?= View::partial('admin/marketing/_tabs', ['tab' => 'templates']) ?>
<section class="adm-card adm-card--flush">
  <?php if (!$templates): ?><div class="empty"><strong>Niciun șablon.</strong>Creează unul pentru tipurile de mesaje pe care le trimiți des.</div>
  <?php else: ?><div class="adm-table-wrap"><table class="adm-table adm-table--stack"><thead><tr><th>Șablon</th><th>Modificat</th><th><span class="sr-only">Acțiuni</span></th></tr></thead><tbody>
    <?php foreach ($templates as $t): ?><tr>
      <td data-label="Șablon"><a class="rowlink" href="<?= e(url('/admin/marketing/sabloane?id=' . $t['id'])) ?>"><?= e($t['name']) ?></a><br><span class="small muted"><?= e($t['subject']) ?></span></td>
      <td data-label="Modificat"><?= e(fmt_dt($t['updated_at'])) ?></td>
      <td><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/marketing/campanii/nou?sablon=' . $t['id'])) ?>">Folosește în campanie</a></td>
    </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
