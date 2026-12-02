<?php defined('RADIANT') || exit;
use Radiant\Form;
$titles = ['main' => ['Meniul principal', 'Apare în antet, pe toate paginile. Maximum 9 elemente; pe ecrane mici se mută în meniul pe tot ecranul.'],
    'footer' => ['Meniul din subsol', 'Legături secundare: oferta, instrumente, pagini juridice. Maximum 12 elemente.']];
?>
<div class="adm-head"><div><h1>Meniuri</h1><p>Ordinea se stabilește prin numărul din coloana „Ordine”. Modificările apar pe site imediat după salvare.</p></div></div>
<?= Form::errorSummary($errors) ?>
<form method="post" action="<?= e(url('/admin/meniuri')) ?>" data-dirty>
  <?= csrf_field() ?>
  <div class="adm-grid">
  <?php foreach ($menus as $name => $items): $items[] = ['label' => '', 'url' => '']; $items[] = ['label' => '', 'url' => '']; ?>
    <section class="adm-card adm-card--flush" id="f-m-<?= e($name) ?>">
      <div class="adm-card-head"><div><h2><?= e($titles[$name][0]) ?></h2><p class="small muted"><?= e($titles[$name][1]) ?></p></div></div>
      <?php if (isset($errors['m-' . $name])): ?><p class="err cnt-pad"><?= e($errors['m-' . $name]) ?></p><?php endif; ?>
      <div class="adm-table-wrap">
      <table class="adm-table adm-table--stack cnt-menu" data-menu>
        <thead><tr><th>Ordine</th><th>Etichetă</th><th>Adresă</th><?php if ($name === 'main'): ?><th>Notă mică</th><?php endif; ?><th>Elimină</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i => $it): $p = 'm[' . $name . '][' . $i . ']'; $blank = $it['label'] === '' && $it['url'] === ''; $eid = 'f-m-' . $name . '-' . $i; ?>
          <tr id="<?= e($eid) ?>"<?= $blank ? ' class="cnt-blank"' : '' ?>>
            <td data-label="Ordine"><label class="sr-only" for="<?= e($eid) ?>-o">Ordine</label><input class="cnt-order" id="<?= e($eid) ?>-o" type="number" name="<?= e($p) ?>[order]" value="<?= ($i + 1) * 10 ?>" min="0" max="999" data-order></td>
            <td data-label="Etichetă"><label class="sr-only" for="<?= e($eid) ?>-l">Etichetă</label><input id="<?= e($eid) ?>-l" type="text" name="<?= e($p) ?>[label]" value="<?= e($it['label']) ?>" maxlength="40"<?= $blank ? ' placeholder="Element nou"' : '' ?><?= isset($errors[$eid === '' ? '' : 'm-' . $name . '-' . $i]) ? ' aria-invalid="true"' : '' ?>></td>
            <td data-label="Adresă"><label class="sr-only" for="<?= e($eid) ?>-u">Adresă</label><input id="<?= e($eid) ?>-u" type="text" name="<?= e($p) ?>[url]" value="<?= e($it['url']) ?>" maxlength="255"<?= $blank ? ' placeholder="/pagina"' : '' ?>></td>
            <?php if ($name === 'main'): ?><td data-label="Notă"><label class="sr-only" for="<?= e($eid) ?>-n">Notă mică</label><input id="<?= e($eid) ?>-n" type="text" name="<?= e($p) ?>[note]" value="<?= e($it['note'] ?? '') ?>" maxlength="12" class="cnt-note"<?= $blank ? ' placeholder="ex. 2 min"' : '' ?>></td><?php endif; ?>
            <td data-label="Elimină"><?php if (!$blank): ?><label class="check cnt-del"><input type="checkbox" name="<?= e($p) ?>[del]" value="1"><span class="sr-only">Elimină „<?= e($it['label']) ?>”</span></label><?php endif; ?>
              <span class="cnt-movebtns" data-movebtns></span></td>
          </tr>
          <?php if (isset($errors['m-' . $name . '-' . $i])): ?><tr><td colspan="5"><p class="err"><?= e($errors['m-' . $name . '-' . $i]) ?></p></td></tr><?php endif; ?>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <p class="hint cnt-pad">Rândurile goale se ignoră. Adresele interne încep cu / (ex.: /servicii); cele externe, cu https://. Nota mică (ex.: „2 min”) apare lângă etichetă în antet.</p>
    </section>
  <?php endforeach; ?>
  </div>
  <div class="sticky-actions"><button class="adm-btn adm-btn--gold" type="submit">Salvează meniurile</button></div>
</form>
