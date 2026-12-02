<?php defined('RADIANT') || exit;
use Radiant\Controllers\Admin\CrmController;
use Radiant\Form;
$n = count($rows);
$vName = is_array($values['name'] ?? null) ? $values['name'] : [];
$vKind = is_array($values['kind'] ?? null) ? $values['kind'] : [];
?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/contacte')) ?>">Contacte</a> /</p><h1>Etapele CRM</h1>
  <p>Drumul unui contact de la prima solicitare până la rezultat. Solicitările noi intră în prima etapă activă de tip „În lucru”. Un contact închis care revine cu o solicitare nouă trece automat înapoi în prima etapă.</p></div>
</div>
<?php if (isset($errors['general'])): ?><div class="adm-flash adm-flash--err" role="alert"><?= e($errors['general']) ?></div><?php endif; ?>

<form class="adm-card adm-card--flush" method="post" action="<?= e(url('/admin/etape')) ?>" id="stages-form">
  <?= csrf_field() ?><input type="hidden" name="action" value="save">
  <div class="adm-table-wrap">
  <table class="adm-table adm-table--stack crm-stages">
    <thead><tr><th scope="col">Ordine</th><th scope="col">Nume</th><th scope="col">Tip</th><th scope="col">Activă</th><th scope="col" class="num">Contacte</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $s): $id = (int) $s['id']; $err = $errors['name_' . $id] ?? null; ?>
      <tr>
        <td data-label="Ordine"><input type="hidden" name="sort[<?= $id ?>]" value="<?= (int) $s['sort'] ?>">
          <span class="btn-row crm-move">
            <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" form="mv-<?= $id ?>-up"<?= $i === 0 ? ' disabled' : '' ?> aria-label="Mută „<?= e($s['name']) ?>” mai sus">↑</button>
            <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" form="mv-<?= $id ?>-down"<?= $i === $n - 1 ? ' disabled' : '' ?> aria-label="Mută „<?= e($s['name']) ?>” mai jos">↓</button>
          </span></td>
        <td data-label="Nume"><label class="sr-only" for="st-name-<?= $id ?>">Numele etapei</label>
          <input id="st-name-<?= $id ?>" name="name[<?= $id ?>]" value="<?= e($vName[$id] ?? $s['name']) ?>" maxlength="60" required<?= $err ? ' aria-invalid="true" aria-describedby="st-err-' . $id . '"' : '' ?>>
          <?php if ($err): ?><p class="err" id="st-err-<?= $id ?>"><?= e($err) ?></p><?php endif; ?></td>
        <td data-label="Tip"><label class="sr-only" for="st-kind-<?= $id ?>">Tip</label>
          <select id="st-kind-<?= $id ?>" name="kind[<?= $id ?>]"><?php foreach (CrmController::KINDS as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === ($vKind[$id] ?? $s['kind']) ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
        <td data-label="Activă"><label class="check" for="st-act-<?= $id ?>"><input type="checkbox" id="st-act-<?= $id ?>" name="active[<?= $id ?>]" value="1"<?= (int) $s['active'] ? ' checked' : '' ?>><span class="sr-only">Etapă activă</span></label></td>
        <td data-label="Contacte" class="num"><?= (int) $s['used'] ?>
          <?php if ((int) $s['used'] === 0): ?><button class="adm-btn adm-btn--danger adm-btn--small" type="submit" form="del-<?= $id ?>" data-confirm="Etapa „<?= e($s['name']) ?>” va fi ștearsă.">Șterge</button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="pager"><span class="small">Etapele inactive nu mai pot fi alese, dar contactele existente rămân în ele.</span><button class="adm-btn" type="submit">Salvează etapele</button></div>
</form>
<?php foreach ($rows as $s): $id = (int) $s['id']; ?>
  <form id="mv-<?= $id ?>-up" method="post" action="<?= e(url('/admin/etape')) ?>" hidden><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="dir" value="up"></form>
  <form id="mv-<?= $id ?>-down" method="post" action="<?= e(url('/admin/etape')) ?>" hidden><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="dir" value="down"></form>
  <?php if ((int) $s['used'] === 0): ?><form id="del-<?= $id ?>" method="post" action="<?= e(url('/admin/etape')) ?>" hidden><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>"></form><?php endif; ?>
<?php endforeach; ?>

<section class="adm-card">
  <h2>Etapă nouă</h2>
  <form method="post" action="<?= e(url('/admin/etape')) ?>" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <?= Form::input('name', 'Nume', ($values['action'] ?? '') === 'add' ? $values : [], $errors, ['required' => true, 'maxlength' => 60, 'id' => 'f-new-name']) ?>
    <?= Form::select('kind', 'Tip', CrmController::KINDS, [], [], ['id' => 'f-new-kind']) ?>
    <div class="span-2"><button class="adm-btn" type="submit">Adaugă etapa</button></div>
  </form>
</section>
