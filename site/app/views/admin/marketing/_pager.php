<?php defined('RADIANT') || exit; /** $pg, $ctl */
if ($pg['pages'] <= 1) { return; } ?>
<div class="pager">
  <span>Pagina <?= (int) $pg['page'] ?> din <?= (int) $pg['pages'] ?> · <?= (int) $pg['total'] ?> rezultate</span>
  <span class="links">
    <?php if ($pg['page'] > 1): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e($ctl->qs(['pagina' => $pg['page'] - 1])) ?>">Înapoi</a><?php endif; ?>
    <?php if ($pg['page'] < $pg['pages']): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e($ctl->qs(['pagina' => $pg['page'] + 1])) ?>">Înainte</a><?php endif; ?>
  </span>
</div>
