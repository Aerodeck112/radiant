<?php defined('RADIANT') || exit;
$chip = ['draft' => '', 'published' => 'chip--ok', 'archived' => 'chip--plain'];
$hasDraft = (bool) array_filter($rows, static fn($r) => $r['status'] === 'draft');
$pub = array_values(array_filter($rows, static fn($r) => $r['status'] === 'published'))[0] ?? null;
?>
<div class="adm-head">
  <div><h1>Radarul: întrebări și versiuni</h1>
  <p>Vizitatorii văd întotdeauna versiunea publicată. Modificările se fac într-o ciornă, se verifică în previzualizare și apoi se publică. Rezultatele salvate rămân legate de versiunea cu care au fost obținute.</p></div>
  <?php if ($pub && !$hasDraft): ?>
  <form class="actions" method="post" action="<?= e(url('/admin/diagnostic/' . $pub['id'])) ?>"><?= csrf_field() ?>
    <button class="adm-btn adm-btn--gold" type="submit" name="do" value="clone">Creează o ciornă din versiunea publicată</button></form>
  <?php endif; ?>
</div>
<section class="adm-card adm-card--flush">
  <?php if (!$rows): ?>
    <div class="empty"><strong>Nu există nicio versiune.</strong>Versiunea inițială se creează la instalare.</div>
  <?php else: ?>
  <div class="adm-table-wrap">
  <table class="adm-table adm-table--stack">
    <thead><tr><th>Versiune</th><th>Stare</th><th>Note</th><th class="num">Începute</th><th class="num">Finalizate</th><th class="num">Rezultate salvate</th><th>Publicată</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $s = $stats[(int) $r['id']] ?? []; ?>
      <tr>
        <td data-label="Versiune"><a class="rowlink" href="<?= e(url('/admin/diagnostic/' . $r['id'])) ?>">Versiunea <?= (int) $r['version'] ?></a><br><span class="small muted">creată <?= e(fmt_dt($r['created_at'], 'd.m.Y')) ?><?= $r['author'] ? ' · ' . e($r['author']) : '' ?></span></td>
        <td data-label="Stare"><span class="chip <?= $chip[$r['status']] ?? '' ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span></td>
        <td data-label="Note"><?= e($r['notes'] ?: '—') ?></td>
        <td data-label="Începute" class="num"><?= (int) ($s['started'] ?? 0) ?></td>
        <td data-label="Finalizate" class="num"><?= (int) ($s['completed'] ?? 0) ?></td>
        <td data-label="Rezultate salvate" class="num"><?= (int) ($s['results'] ?? 0) ?></td>
        <td data-label="Publicată" class="nowrap"><?= $r['published_at'] ? e(fmt_dt($r['published_at'], 'd.m.Y')) : '—' ?></td>
        <td data-label="Acțiuni" class="nowrap">
          <a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/diagnostic/' . $r['id'])) ?>"><?= $r['status'] === 'draft' ? 'Editează' : 'Vezi' ?></a>
          <?php if ($r['status'] === 'draft'): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/diagnostic/' . $r['id'] . '/previzualizare')) ?>" target="_blank" rel="noopener">Testează</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<p class="hint">„Începute” și „Finalizate” sunt contoare anonime (fără răspunsuri și fără date personale). „Rezultate salvate” apar doar când vizitatorul cere raportul sau o discuție.</p>
