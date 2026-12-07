<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form;
$v = $values;
$in = static fn(string $k, string $label, array $o = []) => Form::input($k, $label, $v, $errors, $o);
$mediaOpts = ['0' => '— nicio fotografie —'];
foreach ($media as $m) { $mediaOpts[(string) $m['id']] = '#' . $m['id'] . ' · ' . ($m['alt'] ?: $m['original_name']); }
?>
<div class="adm-head"><div><h1>Setări</h1><p>Datele afișate pe site și în e-mailuri. Câmpurile goale nu apar public; nu completa nimic ce nu este confirmat.</p></div></div>
<?= View::partial('admin/settings/_tabs', ['tab' => 'index']) ?>
<?= Form::errorSummary($errors) ?>
<form method="post" action="<?= e(url('/admin/setari')) ?>" data-dirty><?= csrf_field() ?>
<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <h2>Firma</h2>
    <?= $in('company__name', 'Denumire', ['required' => true, 'maxlength' => 160]) ?>
    <?= $in('company__representative', 'Reprezentant legal (intern)', ['maxlength' => 120, 'hint' => 'Nu apare pe site. Pe site, butoanele spun „Discută cu un reprezentant Radiant Consulting”.']) ?>
    <div class="form-grid">
      <?= $in('company__cui', 'CUI', ['maxlength' => 20]) ?>
      <?= $in('company__reg_com', 'Nr. Registrul Comerțului', ['maxlength' => 40]) ?>
    </div>
    <?= $in('company__address', 'Sediu social', ['maxlength' => 255]) ?>
    <?= $in('company__capital', 'Capital social', ['maxlength' => 60, 'hint' => 'Opțional; apare doar pe pagina Date societate.']) ?>
  </section>
  <section class="adm-card">
    <h2>Contact public</h2>
    <?= $in('contact__email', 'E-mail', ['type' => 'email', 'maxlength' => 190]) ?>
    <?= $in('contact__phone', 'Telefon', ['type' => 'tel', 'maxlength' => 40]) ?>
    <?= $in('contact__hours', 'Program', ['maxlength' => 120, 'hint' => 'De exemplu: luni–vineri, 9–17.']) ?>
    <?= $in('contact__linkedin', 'Pagina LinkedIn', ['type' => 'url', 'maxlength' => 255, 'hint' => 'Opțional. Dacă o completezi, linkul apare în subsolul site-ului.']) ?>
    <h2>Notificări</h2>
    <?= Form::textarea('notify__emails', 'Cine primește solicitările noi', $v, $errors, ['rows' => 3, 'maxlength' => 2000,
        'hint' => 'O adresă pe rând. Notificarea conține doar tipul solicitării și un link către administrare, fără date financiare sau răspunsuri.']) ?>
  </section>
  <section class="adm-card">
    <h2>Site și căutare</h2>
    <div class="form-grid">
      <?= $in('site__brand_name', 'Numele afișat', ['maxlength' => 120]) ?>
      <?= $in('site__working_name', 'Denumire scurtă', ['maxlength' => 120]) ?>
    </div>
    <?= $in('seo__home_title', 'Titlul primei pagini în Google', ['maxlength' => 120, 'hint' => 'Ideal sub 60 de caractere.']) ?>
    <?= Form::textarea('seo__home_description', 'Descrierea primei pagini în Google', $v, $errors, ['rows' => 3, 'maxlength' => 320, 'hint' => 'Ideal între 120 și 160 de caractere.']) ?>
    <?= $in('seo__home_title_en', 'Titlul primei pagini în Google, în engleză', ['maxlength' => 120, 'lang' => 'en']) ?>
    <?= Form::textarea('seo__home_description_en', 'Descrierea primei pagini în Google, în engleză', $v, $errors, ['rows' => 3, 'maxlength' => 320, 'lang' => 'en']) ?>
    <?= $in('seo__title_suffix', 'Sufixul titlurilor', ['maxlength' => 80, 'hint' => 'Se adaugă după titlul fiecărei pagini, de exemplu „ | Radiant Advanced Consulting”.']) ?>
    <p class="small muted">Logo-ul și imaginea pentru distribuire se aleg din <a href="<?= e(url('/admin/media')) ?>">Imagini și logo</a>.</p>
  </section>
  <section class="adm-card">
    <h2>Pagina Despre</h2>
    <p class="small muted">Pe site nu apare numele unei persoane: textul vorbește despre firmă și despre echipă.</p>
    <?= Form::check('about__bio_enabled', 'Afișează textul de prezentare', (bool) $v['about__bio_enabled']) ?>
    <?= $in('about__bio_title', 'Titlu', ['maxlength' => 120]) ?>
    <?= Form::textarea('about__bio', 'Text de prezentare', $v, $errors, ['rows' => 6, 'maxlength' => 3000, 'hint' => 'Doar informații verificate (experiență, proiecte). Paragrafele se separă printr-un rând liber.']) ?>
    <?= $in('about__bio_title_en', 'Titlu, în engleză', ['maxlength' => 120, 'lang' => 'en']) ?>
    <?= Form::textarea('about__bio_en', 'Text de prezentare, în engleză', $v, $errors, ['rows' => 6, 'maxlength' => 3000, 'lang' => 'en', 'hint' => 'Apare pe pagina /en/about. Dacă rămâne gol, varianta în engleză nu afișează textul de prezentare.']) ?>
    <?= Form::check('about__photo_enabled', 'Afișează fotografia', (bool) $v['about__photo_enabled']) ?>
    <?= Form::select('about__photo_media_id', 'Fotografie', $mediaOpts, $v, $errors, ['hint' => $media ? 'Imaginile încărcate în Imagini și logo.' : 'Încarcă mai întâi fotografia în Imagini și logo.']) ?>
  </section>
  <section class="adm-card">
    <h2>Securitate</h2>
    <?= Form::check('security__hsts', 'Forțează HTTPS în browser (HSTS, un an)', (bool) $v['security__hsts']) ?>
    <p class="small muted"><?= $https ? 'Activează doar după ce certificatul SSL funcționează pe toate adresele domeniului (cu și fără www).' : 'Disponibil după ce administrarea este deschisă prin HTTPS.' ?></p>
  </section>
</div>
<div class="sticky-actions"><button class="adm-btn adm-btn--gold" type="submit">Salvează setările</button></div>
</form>
