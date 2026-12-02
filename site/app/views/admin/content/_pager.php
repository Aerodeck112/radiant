<?php defined('RADIANT') || exit;
/** Paginare: $pg (page, pages, total, per), $ctl */
if ($pg['pages'] <= 1) { return; } ?>
<nav class="pager" aria-label="Paginare">
  <span><?= (int) $pg['total'] ?> rezultate · pagina <?= (int) $pg['page'] ?> din <?= (int) $pg['pages'] ?></span>
  <span class="links">
    <?php if ($pg['page'] > 1): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e($ctl->qs(['pagina' => $pg['page'] - 1])) ?>" rel="prev">Înapoi</a><?php endif; ?>
    <?php if ($pg['page'] < $pg['pages']): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e($ctl->qs(['pagina' => $pg['page'] + 1])) ?>" rel="next">Înainte</a><?php endif; ?>
  </span>
</nav>
