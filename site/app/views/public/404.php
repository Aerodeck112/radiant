<?php defined('RADIANT') || exit; ?>
<section class="section theme-dark error-page">
  <div class="wrap">
    <p class="eyebrow">Eroare 404</p>
    <h1><span class="line">Pagina aceasta</span> <span class="line">nu există sau a fost mutată.</span></h1>
    <p class="lead">Poate te ajută unul dintre locurile de mai jos.</p>
    <div class="btn-row">
      <a class="btn btn--gold" href="<?= e(url('/')) ?>">Pagina principală</a>
      <a class="btn btn--ghost" href="<?= e(url('/consultanta')) ?>">Consultanță</a>
      <a class="btn btn--ghost" href="<?= e(url('/radar')) ?>">Radarul Radiant</a>
      <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>">Contact</a>
    </div>
  </div>
</section>
