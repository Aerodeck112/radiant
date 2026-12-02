<?php defined('RADIANT') || exit;
$tabs = ['index' => ['/admin/marketing', 'Campanii'], 'lists' => ['/admin/marketing/liste', 'Liste'], 'segments' => ['/admin/marketing/segmente', 'Segmente'],
    'templates' => ['/admin/marketing/sabloane', 'Șabloane'], 'import' => ['/admin/marketing/import', 'Import CSV']];
?>
<nav class="adm-tabs" aria-label="Secțiuni e-mail marketing">
  <?php foreach ($tabs as $k => [$u, $l]): ?><a href="<?= e(url($u)) ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>
