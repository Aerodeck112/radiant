<?php defined('RADIANT') || exit; use Radiant\View; use Radiant\Form;
$c = $campaign; $st = $c['status']; $s = $stats;
$id = (int) $c['id']; $base = '/admin/marketing/campanii/' . $id;
$total = array_sum(array_intersect_key($s, array_flip(['queued', 'sending', 'sent', 'failed', 'skipped', 'cancelled'])));
$act = static fn(string $a, string $label, string $cls = 'adm-btn--ghost', string $confirm = '') =>
    '<form method="post" action="' . e(url($base)) . '">' . csrf_field() . '<input type="hidden" name="action" value="' . e($a) . '"><button class="adm-btn ' . e($cls) . '" type="submit"'
    . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . e($label) . '</button></form>';
?>
<div class="adm-head">
  <div><p class="crumbs"><a href="<?= e(url('/admin/marketing')) ?>">E-mail marketing</a></p>
  <h1><?= e($c['name']) ?></h1>
  <p><?= View::partial('admin/marketing/_status', ['status' => $st]) ?>
    <?php if ($c['scheduled_at'] && $st === 'scheduled'): ?> Pleacă la <?= e(fmt_dt($c['scheduled_at'])) ?> (ora României).<?php endif; ?>
    <?php if ($c['completed_at']): ?> Încheiată la <?= e(fmt_dt($c['completed_at'])) ?>.<?php endif; ?></p></div>
  <div class="actions btn-row">
    <a class="adm-btn adm-btn--ghost" href="<?= e(url($base . '/previzualizare')) ?>" target="_blank" rel="noopener">Deschide previzualizarea</a>
    <?= $act('duplicate', 'Duplică') ?>
  </div>
</div>

<?php if ($st !== 'draft'): ?>
<div class="adm-stats">
  <div class="stat"><div class="k">Acceptate de server</div><div class="v" data-count="<?= (int) $s['sent'] ?>"><?= (int) $s['sent'] ?></div><div class="d">din <?= (int) $total ?> mesaje generate</div></div>
  <div class="stat"><div class="k">În coadă</div><div class="v" data-count="<?= (int) ($s['queued'] + $s['sending']) ?>"><?= (int) ($s['queued'] + $s['sending']) ?></div><div class="d">se trimit în loturi, prin cron</div></div>
  <div class="stat"><div class="k">Eșuate</div><div class="v" data-count="<?= (int) $s['failed'] ?>"><?= (int) $s['failed'] ?></div><div class="d"><a href="<?= e(url('/admin/email-uri?status=failed&categorie=campaign')) ?>">vezi erorile</a></div></div>
  <div class="stat"><div class="k">Omise</div><div class="v" data-count="<?= (int) ($s['skipped'] + $s['cancelled']) ?>"><?= (int) ($s['skipped'] + $s['cancelled']) ?></div><div class="d">dezabonați între timp sau campanie oprită</div></div>
  <div class="stat"><div class="k">Dezabonări</div><div class="v" data-count="<?= (int) $unsubs ?>"><?= (int) $unsubs ?></div><div class="d">după primirea acestei campanii</div></div>
</div>
<?php if ($total > 0): ?><div class="progress progress--campaign" aria-hidden="true"><span data-w="<?= (int) round(($s['sent'] + $s['failed'] + $s['skipped'] + $s['cancelled']) / $total * 100) ?>"></span></div><?php endif; ?>
<section class="adm-card">
  <h2>Livrare raportată de furnizor</h2>
  <?php if (!$webhook): ?>
    <p class="small muted">„Acceptat de server” înseamnă că serverul SMTP a preluat mesajul, nu că a ajuns în căsuța destinatarului. Confirmările de livrare apar aici doar dacă furnizorul de e-mail trimite evenimente către webhook-ul configurat în <a href="<?= e(url('/admin/setari/email')) ?>">Setări → E-mail</a>. Momentan nu este configurat.</p>
  <?php else: ?>
    <p><span class="chip chip--ok"><?= (int) $delivery['delivered'] ?> livrate</span> <span class="chip chip--err"><?= (int) $delivery['bounced'] ?> respinse</span>
      <span class="chip chip--warn"><?= (int) $delivery['complained'] ?> marcate ca spam</span> <span class="chip"><?= (int) $delivery['deferred'] ?> amânate</span></p>
    <p class="small muted">Cifrele depind de evenimentele trimise de furnizor; mesajele fără eveniment nu sunt incluse.</p>
  <?php endif; ?>
</section>
<?php endif; ?>

<div class="adm-grid adm-grid--side">
  <div>
    <?php if ($st === 'draft'): ?>
      <?= Form::errorSummary(array_diff_key($errors, ['test_email' => 1, 'scheduled_at' => 1])) ?>
      <form method="post" action="<?= e(url($base)) ?>" data-campaign-form data-count-url="<?= e(url('/admin/marketing/campanii/nou?numara=1')) ?>" data-dirty>
        <?= csrf_field() ?><input type="hidden" name="action" value="save">
        <?= View::partial('admin/marketing/_campaign_fields', ['values' => $values, 'errors' => $errors, 'lists' => $lists, 'segments' => $segments, 'count' => $count]) ?>
        <div class="sticky-actions"><button class="adm-btn" type="submit">Salvează modificările</button></div>
      </form>
    <?php else: ?>
      <section class="adm-card"><h2>Mesaj</h2>
        <dl class="dl"><dt>Subiect</dt><dd><?= e($c['subject']) ?></dd><dt>Previzualizare</dt><dd><?= e($c['preheader'] ?: '—') ?></dd>
          <dt>Destinatari</dt><dd><?= e(implode('; ', $audienceSummary) ?: '—') ?></dd></dl>
      </section>
    <?php endif; ?>
    <section class="adm-card adm-card--flush"><div class="adm-card-head"><h2>Previzualizare</h2><span class="small muted">Destinatar de exemplu: Maria Exemplu</span></div>
      <iframe class="preview-frame" src="<?= e(url($base . '/previzualizare')) ?>" title="Previzualizarea e-mailului" sandbox loading="lazy"></iframe>
    </section>
  </div>
  <aside>
    <section class="adm-card"><h2>Trimite un test</h2>
      <p class="small muted">Subiectul primește prefixul [TEST]. Testul nu se trimite nimănui din listă.</p>
      <form method="post" action="<?= e(url($base)) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="test">
        <?= Form::input('test_email', 'Adresa pentru test', ['test_email' => $testEmail], $errors, ['type' => 'email', 'required' => true, 'maxlength' => 190]) ?>
        <button class="adm-btn adm-btn--ghost" type="submit">Trimite testul</button></form>
    </section>
    <?php if ($st === 'draft'): ?>
    <section class="adm-card"><h2>Trimitere</h2>
      <p class="small">Destinatari eligibili acum: <strong><?= (int) $count ?></strong></p>
      <form method="post" action="<?= e(url($base)) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="schedule">
        <?= Form::input('scheduled_at', 'Programează pentru (ora României)', ['scheduled_at' => $scheduledAt], $errors, ['type' => 'datetime-local', 'required' => true]) ?>
        <button class="adm-btn" type="submit">Programează</button></form>
      <hr>
      <?= $act('send_now', 'Trimite acum', 'adm-btn--gold', 'Campania pleacă acum către ' . (int) $count . ' destinatari eligibili. Mesajele trimise nu pot fi retrase.') ?>
    </section>
    <section class="adm-card"><?= $act('delete', 'Șterge ciorna', 'adm-btn--danger', 'Ciorna va fi ștearsă definitiv.') ?></section>
    <?php elseif ($st === 'scheduled'): ?>
    <section class="adm-card"><h2>Programare</h2><div class="btn-row">
      <?= $act('unschedule', 'Anulează programarea') ?>
      <?= $act('cancel', 'Oprește campania', 'adm-btn--danger', 'Campania va fi oprită definitiv. O poți duplica mai târziu.') ?></div></section>
    <?php elseif ($st === 'sending'): ?>
    <section class="adm-card"><h2>Trimitere în curs</h2><div class="btn-row">
      <?= $act('pause', 'Pune pe pauză') ?>
      <?= $act('cancel', 'Oprește campania', 'adm-btn--danger', 'Mesajele rămase în coadă vor fi anulate. Cele deja trimise nu pot fi retrase.') ?></div></section>
    <?php elseif ($st === 'paused'): ?>
    <section class="adm-card"><h2>În pauză</h2><div class="btn-row">
      <?= $act('resume', 'Reia trimiterea', 'adm-btn--gold') ?>
      <?= $act('cancel', 'Oprește campania', 'adm-btn--danger', 'Mesajele rămase în coadă vor fi anulate.') ?></div></section>
    <?php endif; ?>
  </aside>
</div>
