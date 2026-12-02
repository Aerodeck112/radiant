<?php defined('RADIANT') || exit;
$tabs = ['index' => ['/admin/setari', 'Generale'], 'email' => ['/admin/setari/email', 'E-mail'], 'privacy' => ['/admin/setari/confidentialitate', 'Confidențialitate'],
    'status' => ['/admin/stare-sistem', 'Stare sistem'], 'audit' => ['/admin/audit', 'Jurnal de audit']];
?>
<nav class="adm-tabs" aria-label="Secțiuni setări">
  <?php foreach ($tabs as $k => [$u, $l]): ?><a href="<?= e(url($u)) ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>
