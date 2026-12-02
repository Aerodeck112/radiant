<?php defined('RADIANT') || exit;
use Radiant\Form;
use Radiant\View;
?>
<div class="adm-head"><div><h1>Redirecționări</h1><p>Trimit vizitatorii de pe o adresă veche (de exemplu de pe site-ul anterior) pe pagina nouă. Se aplică doar adreselor care nu mai există pe site.</p></div></div>
<section class="adm-card">
  <h2>Adaugă o redirecționare</h2>
  <?= Form::errorSummary($errors) ?>
  <form method="post" action="<?= e(url('/admin/redirectionari')) ?>" class="form-grid cnt-redir-form">
    <?= csrf_field() ?><input type="hidden" name="do" value="create">
    <?= Form::input('source', 'Adresa veche', $values, $errors, ['required' => true, 'maxlength' => 255, 'placeholder' => '/pagina-veche',
      'hint' => 'Calea din site, fără domeniu. Ex.: /servicii-vechi sau /blog/articol']) ?>
    <?= Form::input('target', 'Adresa nouă', $values, $errors, ['required' => true, 'maxlength' => 255, 'placeholder' => '/servicii',
      'hint' => 'O pagină din site (/servicii) sau o adresă completă https://.']) ?>
    <?= Form::select('code', 'Tip', ['301' => 'Permanentă (301) — recomandat', '302' => 'Temporară (302)'], $values, $errors, ['required' => true]) ?>
    <div class="field cnt-redir-submit"><button class="adm-btn adm-btn--gold" type="submit">Adaugă</button></div>
  </form>
</section>
<section class="adm-card adm-card--flush">
  <div class="adm-card-head"><h2>Redirecționări active</h2><span class="muted small"><?= (int) $pg['total'] ?></span></div>
  <?php if (!$rows): ?>
    <div class="empty"><strong>Nicio redirecționare.</strong>Când schimbi adresa unei pagini publicate, redirecționarea se creează automat.</div>
  <?php else: ?>
  <div class="adm-table-wrap">
  <table class="adm-table adm-table--stack">
    <thead><tr><th>Adresa veche</th><th>Adresa nouă</th><th>Tip</th><th class="num">Accesări</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $fid = 'r' . (int) $r['id']; ?>
      <tr>
        <td data-label="Adresa veche"><form method="post" id="<?= $fid ?>"><?= csrf_field() ?><input type="hidden" name="do" value="update"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"></form>
          <label class="sr-only" for="<?= $fid ?>-s">Adresa veche</label><input id="<?= $fid ?>-s" form="<?= $fid ?>" name="source" value="<?= e($r['source']) ?>" maxlength="255" class="mono"></td>
        <td data-label="Adresa nouă"><label class="sr-only" for="<?= $fid ?>-t">Adresa nouă</label><input id="<?= $fid ?>-t" form="<?= $fid ?>" name="target" value="<?= e($r['target']) ?>" maxlength="255" class="mono"></td>
        <td data-label="Tip"><label class="sr-only" for="<?= $fid ?>-c">Tip</label><select id="<?= $fid ?>-c" form="<?= $fid ?>" name="code"><option value="301"<?= (int) $r['code'] === 301 ? ' selected' : '' ?>>301</option><option value="302"<?= (int) $r['code'] === 302 ? ' selected' : '' ?>>302</option></select></td>
        <td data-label="Accesări" class="num"><?= (int) $r['hits'] ?></td>
        <td data-label="Acțiuni" class="nowrap"><button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" form="<?= $fid ?>">Salvează</button>
          <form method="post" class="cnt-inline"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button class="adm-btn adm-btn--danger adm-btn--small" type="submit" data-confirm="Redirecționarea de la <?= e($r['source']) ?> va fi ștearsă.">Șterge</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= View::partial('admin/content/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
  <?php endif; ?>
</section>
