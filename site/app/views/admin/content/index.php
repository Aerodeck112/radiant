<?php defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\View;
$typeLabels = ['page' => 'Pagină', 'service' => 'Serviciu', 'course' => 'Program', 'article' => 'Articol', 'legal' => 'Pagină juridică'];
?>
<div class="adm-head">
  <div><h1>Pagini și articole</h1><p>Modificările se salvează ca ciornă. Vizitatorii văd conținutul nou doar după ce apeși „Publică”.</p></div>
  <details class="cnt-add">
    <summary class="adm-btn adm-btn--gold">Adaugă conținut</summary>
    <ul class="cnt-add-menu">
      <?php foreach (['article' => 'Articol', 'service' => 'Serviciu', 'course' => 'Program sau curs', 'page' => 'Pagină simplă', 'legal' => 'Pagină juridică'] as $t => $l): ?>
        <li><a href="<?= e(url('/admin/continut/nou/' . $t)) ?>"><?= e($l) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </details>
</div>

<nav class="adm-tabs" aria-label="Tip de conținut">
  <a href="<?= e($ctl->qs(['tip' => null, 'pagina' => null])) ?>"<?= $type === '' ? ' aria-current="page"' : '' ?>>Toate <span class="muted small"><?= (int) array_sum($counts) ?></span></a>
  <?php foreach (Pages::TYPES as $t => $l): ?>
    <a href="<?= e($ctl->qs(['tip' => $t, 'pagina' => null])) ?>"<?= $type === $t ? ' aria-current="page"' : '' ?>><?= e($l) ?> <span class="muted small"><?= (int) ($counts[$t] ?? 0) ?></span></a>
  <?php endforeach; ?>
</nav>

<section class="adm-card adm-card--flush">
  <form class="filters" method="get" data-autosubmit>
    <?php if ($type !== ''): ?><input type="hidden" name="tip" value="<?= e($type) ?>"><?php endif; ?>
    <div class="field field--wide"><label for="f-q">Caută după titlu sau adresă</label><input id="f-q" name="q" type="search" value="<?= e($q) ?>" maxlength="80"></div>
    <div class="field"><label for="f-stare">Stare</label>
      <select id="f-stare" name="stare"><option value="">Oricare</option>
        <?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select></div>
    <button class="adm-btn adm-btn--ghost" type="submit">Filtrează</button>
  </form>
  <?php if (!$rows): ?>
    <div class="empty"><strong>Nu am găsit conținut pentru filtrele alese.</strong><?= $q !== '' || $status !== '' ? '<a href="' . e(url('/admin/continut' . ($type ? '?tip=' . $type : ''))) . '">Șterge filtrele</a>' : 'Adaugă primul element din butonul de mai sus.' ?></div>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table adm-table--stack">
      <thead><tr><th>Titlu</th><th>Tip</th><th>Stare</th><th>Actualizat</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
        $changed = $r['status'] === 'published' && $r['published_json'] !== null && $r['published_json'] !== $r['draft_json']; ?>
        <tr>
          <td data-label="Titlu"><a class="rowlink" href="<?= e(url('/admin/continut/' . $r['id'])) ?>"><?= e($r['c']['title'] ?: '(fără titlu)') ?></a>
            <br><span class="small muted mono"><?= e(Pages::path($r)) ?></span><?= $r['system_key'] ? ' <span class="chip chip--plain small" title="Pagină cu adresă fixă, folosită de site">sistem</span>' : '' ?></td>
          <td data-label="Tip"><?= e($typeLabels[$r['type']] ?? $r['type']) ?></td>
          <td data-label="Stare">
            <?php if ($r['status'] === 'published'): ?><span class="chip chip--ok">Publicată</span><?php else: ?><span class="chip">Ciornă</span><?php endif; ?>
            <?php if ($changed): ?><span class="chip chip--warn">Modificări nepublicate</span><?php endif; ?>
            <?php if ($r['type'] === 'legal' && !(int) $r['validated']): ?><span class="chip chip--err">Nevalidată juridic</span><?php endif; ?>
            <?php if ((int) $r['noindex']): ?><span class="chip chip--plain">noindex</span><?php endif; ?>
            <?php $dj = json_dec($r['draft_json'], []); $dj = is_array($dj) ? $dj : [];
              if (!Pages::hasEn($dj)): ?><a class="chip chip--plain" href="<?= e(url('/admin/continut/' . $r['id'] . '?limba=en')) ?>" title="Pagina nu apare pe varianta în engleză a site-ului">EN lipsă</a><?php elseif (!empty($dj['en']['review'])): ?><a class="chip chip--warn" href="<?= e(url('/admin/continut/' . $r['id'] . '?limba=en')) ?>" title="Traducerea trebuie citită și confirmată">EN de verificat</a><?php else: ?><span class="chip chip--ok">EN</span><?php endif; ?>
            <?php if (!empty($dj['meta']['todo'] ?? '')): ?><span class="chip chip--warn" title="Are o notă internă „de completat”">De completat</span><?php endif; ?>
          </td>
          <td data-label="Actualizat" class="nowrap"><?= e(fmt_dt($r['updated_at'])) ?></td>
          <td data-label="Acțiuni" class="nowrap"><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/continut/' . $r['id'])) ?>">Editează</a>
            <a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/continut/' . $r['id'] . '/previzualizare')) ?>" target="_blank" rel="noopener">Previzualizează</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= View::partial('admin/content/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
  <?php endif; ?>
</section>
