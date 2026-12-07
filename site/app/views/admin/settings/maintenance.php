<?php defined('RADIANT') || exit; use Radiant\Form;
$on = (bool) $values['enabled'];
$v = ['title' => $values['title'], 'message' => $values['message'], 'title_en' => $values['title_en'], 'message_en' => $values['message_en'], 'retry_minutes' => (string) $values['retry_minutes']];
?>
<div class="adm-head"><div><h1>Mod de mentenanță</h1><p>Închide temporar site-ul public, de exemplu cât timp actualizezi texte sau verifici o modificare. Administrarea rămâne disponibilă, iar utilizatorii autentificați văd site-ul normal.</p></div></div>
<div class="adm-grid adm-grid--side">
  <section class="adm-card">
    <h2>Stare</h2>
    <?php if ($on): ?>
      <p><span class="chip chip--warn">Pornit</span> din <?= e(fmt_dt($values['since'])) ?><?= $by ? ' · de ' . e($by) : '' ?></p>
      <p class="small muted">Vizitatorii primesc pagina de mentenanță cu codul 503 („indisponibil temporar”), așa că motoarele de căutare nu scot paginile din index dacă oprirea e scurtă.</p>
    <?php else: ?>
      <p><span class="chip chip--ok">Oprit</span> Site-ul este public.</p>
    <?php endif; ?>
    <?php if ($updating): ?>
      <p class="adm-flash adm-flash--info">O actualizare este în curs; în timpul ei site-ul intră automat în mentenanță, independent de această setare.</p>
    <?php endif; ?>
    <?= Form::errorSummary($errors) ?>
    <form method="post" action="<?= e(url('/admin/mentenanta')) ?>"><?= csrf_field() ?>
      <h3>Pagina văzută de vizitatori</h3>
      <div class="form-grid">
        <?= Form::input('title', 'Titlu (română)', $v, $errors, ['required' => true, 'maxlength' => 120]) ?>
        <?= Form::input('title_en', 'Titlu (engleză)', $v, $errors, ['maxlength' => 120, 'hint' => 'Pentru vizitatorii paginilor /en/.']) ?>
        <?= Form::textarea('message', 'Mesaj (română)', $v, $errors, ['required' => true, 'rows' => 3, 'maxlength' => 600]) ?>
        <?= Form::textarea('message_en', 'Mesaj (engleză)', $v, $errors, ['rows' => 3, 'maxlength' => 600]) ?>
        <?= Form::input('retry_minutes', 'Durata estimată (minute)', $v, $errors, ['type' => 'number', 'min' => 5, 'max' => 1440, 'required' => true, 'hint' => 'Le spune motoarelor de căutare când să revină. Nu se afișează vizitatorilor.']) ?>
      </div>
      <?= Form::check('show_contact', 'Afișează adresa de e-mail și telefonul publice pe pagina de mentenanță', (bool) $values['show_contact']) ?>
      <div class="btn-row">
        <?php /* „Salvează” este primul buton: Enter într-un câmp doar salvează textele, nu schimbă starea. */ ?>
        <button class="adm-btn adm-btn--ghost" type="submit" name="action" value="save">Salvează textele</button>
        <?php if ($on): ?>
          <button class="adm-btn" type="submit" name="action" value="off">Oprește mentenanța și redeschide site-ul</button>
        <?php else: ?>
          <button class="adm-btn" type="submit" name="action" value="on" data-confirm="Site-ul public se închide pentru vizitatori până oprești mentenanța. Continui?">Pornește mentenanța</button>
        <?php endif; ?>
      </div>
    </form>
  </section>
  <aside>
    <section class="adm-card">
      <h2>Ce rămâne disponibil</h2>
      <ul class="small">
        <li>Administrarea, pentru toate rolurile.</li>
        <li>Site-ul complet, pentru utilizatorii autentificați (cu o bandă care amintește că mentenanța e pornită).</li>
        <li>Sarcinile programate (cron), linkurile de dezabonare și verificările tehnice.</li>
      </ul>
      <p class="small muted">Pentru a vedea ce văd vizitatorii, deschide site-ul într-o fereastră privată.</p>
    </section>
  </aside>
</div>
