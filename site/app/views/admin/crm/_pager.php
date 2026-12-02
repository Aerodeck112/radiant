<?php defined('RADIANT') || exit;
/** Paginare: $pg (page, pages, total, per), $ctl */
if ($pg['total'] === 0) { return; }
$from = ($pg['page'] - 1) * $pg['per'] + 1;
$to = min($pg['total'], $pg['page'] * $pg['per']);
?>
<nav class="pager" aria-label="Paginare">
  <span><?= (int) $from ?>–<?= (int) $to ?> din <?= (int) $pg['total'] ?></span>
  <?php if ($pg['pages'] > 1): ?>
  <span class="links">
    <?php if ($pg['page'] > 1): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e($ctl->qs(['pagina' => $pg['page'] - 1])) ?>" rel="prev">Înapoi</a><?php endif; ?>
    <span class="muted">pagina <?= (int) $pg['page'] ?> din <?= (int) $pg['pages'] ?></span>
    <?php if ($pg['page'] < $pg['pages']): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e($ctl->qs(['pagina' => $pg['page'] + 1])) ?>" rel="next">Înainte</a><?php endif; ?>
  </span>
  <?php endif; ?>
</nav>
