<?php defined('RADIANT') || exit; use Radiant\View; ?>
<div class="adm-head">
  <div><h1>Segmente</h1><p>Grupuri definite prin reguli, recalculate la fiecare trimitere. Numărul „pot primi” include doar abonații confirmați și nedezabonați.</p></div>
  <div class="actions"><a class="adm-btn adm-btn--gold" href="<?= e(url('/admin/marketing/segmente?nou=1')) ?>">Segment nou</a></div>
</div>
<?= View::partial('admin/marketing/_tabs', ['tab' => 'segments']) ?>
<section class="adm-card adm-card--flush">
  <?php if (!$segments): ?><div class="empty"><strong>Niciun segment.</strong>Un segment grupează contactele după interese, mărimea firmei, etapă sau sursă.</div>
  <?php else: ?><div class="adm-table-wrap"><table class="adm-table adm-table--stack"><thead><tr><th>Segment</th><th>Reguli</th><th class="num">Contacte</th><th class="num">Pot primi</th></tr></thead><tbody>
    <?php foreach ($segments as $s): ?><tr>
      <td data-label="Segment"><a class="rowlink" href="<?= e(url('/admin/marketing/segmente?id=' . $s['id'])) ?>"><?= e($s['name']) ?></a></td>
      <td data-label="Reguli" class="small"><?= e(implode(' · ', $s['summary'])) ?></td>
      <td data-label="Contacte" class="num"><?= (int) $s['matching'] ?></td>
      <td data-label="Pot primi" class="num"><strong><?= (int) $s['eligible'] ?></strong></td>
    </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
