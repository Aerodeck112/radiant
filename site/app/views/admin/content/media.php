<?php defined('RADIANT') || exit;
use Radiant\Content\Media;
use Radiant\Form;
use Radiant\View;
$sel = static function (string $name, string $label, array $all, int $cur, bool $svg, string $hint) use ($errors): string {
    $h = '<div class="field"><label for="f-' . $name . '">' . e($label) . '</label><select id="f-' . $name . '" name="' . $name . '" aria-describedby="f-' . $name . '-hint"'
        . (isset($errors[$name]) ? ' aria-invalid="true"' : '') . '><option value="0">— Niciuna (se folosește varianta implicită) —</option>';
    foreach ($all as $m) {
        if (!$svg && $m['mime'] === 'image/svg+xml') { continue; }
        $h .= '<option value="' . (int) $m['id'] . '"' . ($cur === (int) $m['id'] ? ' selected' : '') . '>' . e($m['original_name'] . ($m['width'] ? ' · ' . $m['width'] . ' px' : ' · SVG')) . '</option>';
    }
    return $h . '</select><p class="hint" id="f-' . $name . '-hint">' . e($hint) . '</p>' . (isset($errors[$name]) ? '<p class="err">' . e($errors[$name]) . '</p>' : '') . '</div>';
};
$kb = static fn(int $b): string => $b >= 1048576 ? fmt_num($b / 1048576, 1) . ' MB' : fmt_num($b / 1024, 0) . ' KB';
?>
<div class="adm-head"><div><h1>Imagini și logo</h1><p>Fișierele se verifică și se re-salvează la încărcare (fără metadate). Pentru fiecare imagine se creează automat variante mai mici, pentru telefoane.</p></div></div>
<?= Form::errorSummary(array_intersect_key($errors, ['file' => 1, 'alt' => 1])) ?>
<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <h2>Încarcă o imagine</h2>
    <form method="post" enctype="multipart/form-data" action="<?= e(url('/admin/media')) ?>">
      <?= csrf_field() ?><input type="hidden" name="do" value="upload">
      <div class="field"><label for="f-file">Fișier</label>
        <input id="f-file" name="file" type="file" accept="image/jpeg,image/png,image/webp,image/svg+xml" required aria-describedby="f-file-hint"<?= isset($errors['file']) ? ' aria-invalid="true"' : '' ?> data-preview="#media-preview">
        <p class="hint" id="f-file-hint">JPG, PNG sau WebP, maximum <?= e($maxUpload) ?>. SVG doar pentru logo.</p>
        <?php if (isset($errors['file'])): ?><p class="err" id="f-file-err"><?= e($errors['file']) ?></p><?php endif; ?></div>
      <div class="cnt-upload-preview" id="media-preview" hidden></div>
      <?= Form::input('alt', 'Descrierea imaginii (text alternativ)', $values, $errors, ['required' => true, 'maxlength' => 255,
        'hint' => 'Ce se vede în imagine, în câteva cuvinte. Ex.: „Fișa de urmărire a ofertelor, completată”. Pentru logo: numele firmei.']) ?>
      <?= Form::check('logo', 'Este un logo (permite și fișiere SVG)', false) ?>
      <button class="adm-btn adm-btn--gold" type="submit">Încarcă</button>
    </form>
  </section>
  <?php if ($canBrand): ?>
  <section class="adm-card">
    <h2>Logo și imagine de distribuire</h2>
    <form method="post" action="<?= e(url('/admin/media')) ?>">
      <?= csrf_field() ?><input type="hidden" name="do" value="brand">
      <?= $sel('logo_dark', 'Logo pentru fundal închis (antet)', $all, (int) ($site['logo_dark'] ?? 0), true, 'Înlocuiește logoul oficial Radiant Consulting (inclus în site) în antetul și subsolul site-ului. Lasă necompletat ca să rămână logoul inclus.') ?>
      <?= $sel('logo_light', 'Logo pentru fundal deschis', $all, (int) ($site['logo_light'] ?? 0), true, 'Momentan nu este afișat pe site: e-mailurile și pagina de autentificare folosesc logoul oficial inclus.') ?>
      <?= $sel('og_image', 'Imagine implicită la distribuirea pe rețele', $all, (int) ($site['og_image'] ?? 0), false, 'Recomandat 1200 × 630 px. Se folosește când o pagină nu are imagine proprie.') ?>
      <button class="adm-btn" type="submit">Salvează</button>
    </form>
  </section>
  <?php endif; ?>
</div>

<section class="adm-card adm-card--flush">
  <div class="adm-card-head"><h2>Biblioteca de imagini</h2><span class="muted small"><?= (int) $pg['total'] ?> fișiere</span></div>
  <?php if (!$rows): ?>
    <div class="empty"><strong>Nicio imagine încărcată încă.</strong>Folosește formularul de mai sus. Site-ul funcționează și fără imagini: folosește logoul oficial inclus și ilustrațiile proprii.</div>
  <?php else: ?>
  <ul class="cnt-media">
    <?php foreach ($rows as $m): $isSvg = $m['mime'] === 'image/svg+xml'; ?>
    <li class="cnt-media-item" id="m-<?= (int) $m['id'] ?>">
      <a class="cnt-thumb<?= $isSvg ? ' cnt-thumb--svg' : '' ?>" href="<?= e(Media::url($m)) ?>" target="_blank" rel="noopener"><img src="<?= e(Media::url($m, 480)) ?>" alt="<?= e($m['alt']) ?>" loading="lazy" decoding="async"></a>
      <div class="cnt-media-meta">
        <p class="small"><strong><?= e($m['original_name']) ?></strong><br>
          <span class="muted"><?= $isSvg ? 'SVG' : (int) $m['width'] . ' × ' . (int) $m['height'] . ' px' ?> · <?= e($kb((int) $m['size'])) ?> · <?= e(fmt_dt($m['created_at'], 'd.m.Y')) ?></span></p>
        <form method="post" class="cnt-alt"><?= csrf_field() ?><input type="hidden" name="do" value="alt"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="pagina" value="<?= (int) $pg['page'] ?>">
          <label class="sr-only" for="alt-<?= (int) $m['id'] ?>">Text alternativ</label>
          <input id="alt-<?= (int) $m['id'] ?>" name="alt" type="text" value="<?= e($m['alt']) ?>" maxlength="255" required>
          <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Salvează</button></form>
        <div class="btn-row">
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--small" data-copy-text="<?= e(Media::url($m)) ?>" data-copy>Copiază adresa</button>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="adm-btn adm-btn--danger adm-btn--small" type="submit" data-confirm="Imaginea „<?= e($m['original_name']) ?>” va fi ștearsă definitiv, cu toate variantele ei.">Șterge</button></form>
        </div>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= View::partial('admin/content/_pager', ['pg' => $pg, 'ctl' => $ctl]) ?>
  <?php endif; ?>
</section>
