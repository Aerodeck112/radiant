<?php
defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\Crm\Contacts;
use Radiant\Form;
use Radiant\Security\FormGuard;
$course = $course ?? null;
$values = $values ?? [];
$errors = $errors ?? [];
$sent = $sent ?? (isset(app()->request?->query['trimis']));
$services = ['' => 'Încă nu știu, vreau o recomandare'];
foreach (Pages::listPublished('service') as $s) {
    $services[$s['slug']] = $s['c']['title'];
}
?>
<div class="form-panel" id="confirmare">
  <?php if ($sent): ?>
    <div class="alert alert--ok" role="status" tabindex="-1" data-focus><strong><?= e(t('Cererea a fost trimisă.')) ?></strong> <?= e(t('Revenim în cel mult două zile lucrătoare cu întrebări sau cu o propunere.')) ?></div>
  <?php endif; ?>
  <?php if (!empty($global)): ?><div class="alert alert--err" role="alert"><?= e(t($global)) ?></div><?php endif; ?>
  <?= Form::errorSummary($errors) ?>
  <form class="form" method="post" action="<?= e(url('/solicita-oferta')) ?>" novalidate data-validate>
    <?= FormGuard::fields('offer') ?>
    <input type="hidden" name="source_page" value="<?= e($course ? Pages::path($course) : '/solicita-oferta') ?>">
    <?php if ($course): ?>
      <input type="hidden" name="course" value="<?= e($course['slug']) ?>">
      <p class="form-note"><?= e(t('Program:')) ?> <strong><?= e($course['c']['title']) ?></strong></p>
    <?php else: ?>
      <?= Form::select('service', 'Pentru ce serviciu ceri oferta?', $services, $values, $errors) ?>
    <?php endif; ?>
    <?= Form::input('name', 'Numele tău', $values, $errors, ['required' => true, 'autocomplete' => 'name', 'maxlength' => 160]) ?>
    <?= Form::input('company', 'Firma', $values, $errors, ['required' => true, 'autocomplete' => 'organization', 'maxlength' => 160]) ?>
    <?= Form::input('job_title', 'Funcția ta', $values, $errors, ['autocomplete' => 'organization-title', 'maxlength' => 120]) ?>
    <?= Form::input('email', 'E-mail', $values, $errors, ['required' => true, 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 190]) ?>
    <?= Form::radios('preferred', 'Cum preferi să te contactăm?', ['email' => 'Prin e-mail', 'telefon' => 'Telefonic'], $values['preferred'] ?? 'email', $errors) ?>
    <?= Form::input('phone', 'Telefon', $values, $errors, ['type' => 'tel', 'autocomplete' => 'tel', 'hint' => 'Necesar dacă alegi să fii sunat.', 'maxlength' => 40]) ?>
    <?= Form::select('company_size', 'Câți oameni lucrează în firmă?', Contacts::SIZES, $values, $errors, ['empty' => 'Alege']) ?>
    <?php if ($course): ?>
      <?= Form::input('participants', 'Câți oameni ar participa?', $values, $errors, ['type' => 'number', 'inputmode' => 'numeric', 'min' => 1, 'max' => 5000]) ?>
      <?= Form::select('format', 'Ce format preferi?', ['sala' => 'La sediul vostru', 'online' => 'Online', 'mixt' => 'Mixt', 'nu_stiu' => 'Vreau o recomandare'], $values, $errors, ['empty' => 'Alege']) ?>
    <?php endif; ?>
    <?= Form::select('timeline', 'Când ai vrea să începem?', ['luna_aceasta' => 'Luna aceasta', '1-3_luni' => 'În 1–3 luni', 'peste_3_luni' => 'Peste 3 luni', 'nu_stiu' => 'Încă nu știu'], $values, $errors, ['empty' => 'Alege']) ?>
    <?= Form::textarea('message', $course ? 'Ce vând oamenii și ce situații vrei să exersați?' : 'Ce vrei să schimbi în firmă?', $values, $errors, ['required' => true,
        'hint' => $course ? 'De exemplu: tipul clienților, valoarea medie a unei vânzări, obiecțiile care apar des.' : 'De exemplu: ce nu funcționează acum, ce ai încercat deja, ce rezultat ar arăta că a meritat.']) ?>
    <?= Form::check('marketing', 'Vreau să primesc și materiale și invitații prin e-mail. Opțional, poți renunța oricând.', (bool) ($values['marketing'] ?? false), [], ['id' => 'f-marketing' . ($course ? '-c' : '')]) ?>
    <p class="form-note"><?= e(t('Folosim datele doar pentru a pregăti oferta și a-ți răspunde. Detalii în')) ?> <a href="<?= e(url('/confidentialitate')) ?>"><?= e(t('politica de confidențialitate')) ?></a>.</p>
    <div><button class="btn btn--gold" type="submit"><?= e(t('Trimite cererea')) ?> <span class="arr" aria-hidden="true"></span></button></div>
  </form>
</div>
