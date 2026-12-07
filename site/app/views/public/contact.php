<?php
defined('RADIANT') || exit;
use Radiant\Content\Site;
use Radiant\Form;
use Radiant\Security\FormGuard;
use Radiant\View;
$c = $p['c'] ?? ['title' => 'Contact', 'lead' => '', 'blocks' => []];
$name = Site::firstName();
?>
<section class="page-hero theme-dark">
  <div class="wrap">
    <nav class="breadcrumbs" aria-label="<?= e(t('Fir de navigare')) ?>"><ol><li><a href="<?= e(url('/')) ?>"><?= e(t('Acasă')) ?></a></li><li aria-current="page"><?= e(t('Contact')) ?></li></ol></nav>
    <h1><?= e($c['title']) ?></h1>
    <?php if ($c['lead'] !== ''): ?><p class="lead"><?= e($c['lead']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section theme-ivory">
  <div class="wrap split">
    <div>
      <h2 class="h3"><?= e(t('Ce se întâmplă după ce scrii')) ?></h2>
      <ol class="prose">
        <li><?= e(t('Citim mesajul și îți răspundem în cel mult două zile lucrătoare, pe canalul pe care îl alegi.')) ?></li>
        <li><?= e(t('Stabilim o discuție de 30–45 de minute despre situația concretă din firmă.')) ?></li>
        <li><?= e(t('Dacă are sens să lucrăm împreună, îți propunem un plan scris, cu pași și durată.')) ?></li>
      </ol>
      <div class="facts">
        <?php if (Site::contactEmail() !== ''): ?><div class="fact"><b><?= e(t('E-mail')) ?></b><a href="mailto:<?= e(Site::contactEmail()) ?>"><?= e(Site::contactEmail()) ?></a></div><?php endif; ?>
        <?php if (Site::contactPhone() !== ''): ?><div class="fact"><b><?= e(t('Telefon')) ?></b><a href="tel:<?= e(preg_replace('~[^0-9+]~', '', Site::contactPhone())) ?>"><?= e(Site::contactPhone()) ?></a></div><?php endif; ?>
        <?php if (Site::s('contact', 'hours', '') !== ''): ?><div class="fact"><b><?= e(t('Program')) ?></b><?= e(Site::s('contact', 'hours')) ?></div><?php endif; ?>
      </div>
      <p class="muted"><?= e(t('Ai nevoie de o propunere pentru un proiect sau pentru un curs? Folosește')) ?> <a href="<?= e(url('/solicita-oferta')) ?>"><?= e(t('formularul de cerere de ofertă')) ?></a><?= e(t(', care îți cere detaliile necesare dintr-o dată.')) ?></p>
    </div>
    <div class="form-panel" id="confirmare">
      <?php if ($sent): ?>
        <div class="alert alert--ok" role="status" tabindex="-1" data-focus>
          <strong><?= e(t('Mesajul a fost trimis.')) ?></strong> <?= e(t('Îți răspundem în cel mult două zile lucrătoare. Dacă ai bifat abonarea, verifică și e-mailul de confirmare.')) ?>
        </div>
      <?php endif; ?>
      <?php if ($global !== ''): ?><div class="alert alert--err" role="alert"><?= e(t($global)) ?></div><?php endif; ?>
      <?= Form::errorSummary($errors) ?>
      <form class="form" method="post" action="<?= e(url('/contact')) ?>" novalidate data-validate>
        <h2 class="h3"><?= e(t('Discută cu {nume}', ['{nume}' => $name])) ?></h2>
        <?= FormGuard::fields('contact') ?>
        <input type="hidden" name="source_page" value="/contact">
        <?= Form::input('name', 'Numele tău', $values, $errors, ['required' => true, 'autocomplete' => 'name', 'maxlength' => 160]) ?>
        <?= Form::input('email', 'E-mail', $values, $errors, ['required' => true, 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => 190]) ?>
        <?= Form::radios('preferred', 'Cum preferi să te contactăm?', ['email' => 'Prin e-mail', 'telefon' => 'Telefonic'], $values['preferred'] ?? 'email', $errors) ?>
        <?= Form::input('phone', 'Telefon', $values, $errors, ['type' => 'tel', 'autocomplete' => 'tel', 'hint' => 'Necesar doar dacă vrei să te sunăm.', 'maxlength' => 40]) ?>
        <?= Form::input('company', 'Firma', $values, $errors, ['autocomplete' => 'organization', 'maxlength' => 160]) ?>
        <?= Form::input('job_title', 'Funcția ta', $values, $errors, ['autocomplete' => 'organization-title', 'maxlength' => 120]) ?>
        <?= Form::textarea('message', 'Ce se întâmplă în firmă?', $values, $errors, ['required' => true, 'hint' => 'De exemplu: ce s-a blocat ultima dată, ce ai încercat, ce ar trebui să fie diferit peste trei luni.']) ?>
        <?= Form::check('marketing', 'Vreau să primesc și materiale și invitații prin e-mail. Opțional, poți renunța oricând.', (bool) ($values['marketing'] ?? false)) ?>
        <p class="form-note"><?= e(t('Folosim datele doar pentru a-ți răspunde la acest mesaj. Detalii în')) ?> <a href="<?= e(url('/confidentialitate')) ?>"><?= e(t('politica de confidențialitate')) ?></a>.</p>
        <div><button class="btn btn--gold" type="submit"><?= e(t('Trimite mesajul')) ?> <span class="arr" aria-hidden="true"></span></button></div>
      </form>
    </div>
  </div>
</section>
<?php if (!empty($c['blocks'])): ?>
<section class="section theme-ivory2"><div class="wrap"><?= View::partial('partials/blocks', ['blocks' => $c['blocks']]) ?></div></section>
<?php endif; ?>
