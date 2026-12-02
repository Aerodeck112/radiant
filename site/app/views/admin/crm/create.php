<?php defined('RADIANT') || exit;
use Radiant\Crm\Contacts;
use Radiant\Form;
?>
<div class="adm-head"><div><p class="crumbs"><a href="<?= e(url('/admin/contacte')) ?>">Contacte</a> /</p><h1>Adaugă un contact</h1>
  <p>Pentru persoane cunoscute pe alte canale: telefon, recomandare, eveniment. Adăugarea manuală nu abonează persoana la materiale.</p></div></div>
<?= Form::errorSummary(array_diff_key($errors, ['email' => 1]) + (isset($errors['email']) && !$existing ? ['email' => $errors['email']] : [])) ?>
<?php if ($existing): ?>
  <div class="adm-flash adm-flash--warn" role="alert">Există deja un contact cu adresa <?= e($values['email']) ?>.
    <a href="<?= e(url('/admin/contacte/' . $existing['id'])) ?>">Deschide fișa lui <?= e($existing['name'] ?: 'contactului') ?></a> și adaugă acolo informațiile noi.</div>
<?php endif; ?>
<form class="adm-card" method="post" action="<?= e(url('/admin/contacte/nou')) ?>" data-dirty novalidate>
  <?= csrf_field() ?>
  <div class="form-grid">
    <?= Form::input('name', 'Nume și prenume', $values, $errors, ['maxlength' => 160, 'autocomplete' => 'off']) ?>
    <?= Form::input('company', 'Firmă', $values, $errors, ['maxlength' => 160]) ?>
    <?= Form::input('email', 'E-mail', $values, $errors, ['type' => 'email', 'maxlength' => 190, 'autocomplete' => 'off']) ?>
    <?= Form::input('phone', 'Telefon', $values, $errors, ['type' => 'tel', 'maxlength' => 40, 'autocomplete' => 'off']) ?>
    <?= Form::input('job_title', 'Funcție', $values, $errors, ['maxlength' => 120]) ?>
    <?= Form::input('industry', 'Domeniu de activitate', $values, $errors, ['maxlength' => 120]) ?>
    <?= Form::select('company_size', 'Număr de angajați', Contacts::SIZES, $values, $errors, ['empty' => 'Nu știu']) ?>
    <div class="span-2"><?= Form::textarea('note', 'Notă internă', $values, $errors, ['rows' => 4, 'hint' => 'Cum ați intrat în legătură și ce s-a discutat. Vizibilă doar echipei.']) ?></div>
  </div>
  <p class="hint">Completează cel puțin numele, e-mailul sau telefonul.</p>
  <div class="sticky-actions"><a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/contacte')) ?>">Renunță</a><button class="adm-btn adm-btn--gold" type="submit">Salvează contactul</button></div>
</form>
