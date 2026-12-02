<?php defined('RADIANT') || exit;
/** @var \Radiant\Controllers\Admin\AdminController $ctl */
$pct = static fn(int $a, int $b): string => $b > 0 ? fmt_num($a / $b * 100, 0) . '%' : '—';
$max = max(1, ...array_values($daily));
$hour = (int) (new DateTimeImmutable('now', new DateTimeZone('Europe/Bucharest')))->format('G');
$greet = $hour < 11 ? 'Bună dimineața' : ($hour < 18 ? 'Bună ziua' : 'Bună seara');
?>
<div class="adm-head">
  <div><h1><?= e($greet) ?>, <?= e(explode(' ', (string) $user['name'])[0]) ?></h1>
  <p>Ce s-a întâmplat pe site în <?= e(mb_strtolower($periods[$days])) ?>.</p></div>
  <form class="actions" method="get" data-autosubmit>
    <label class="sr-only" for="f-perioada">Perioada</label>
    <select id="f-perioada" name="perioada"><?php foreach ($periods as $k => $l): ?><option value="<?= e($k) ?>"<?= (string) $k === $days ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <noscript><button class="adm-btn adm-btn--ghost" type="submit">Aplică</button></noscript>
  </form>
</div>

<?php foreach ($notices as [$lvl, $text, $link, $label]): ?>
  <div class="adm-flash adm-flash--<?= e($lvl) ?>"><?= e($text) ?> <a href="<?= e(url($link)) ?>"><?= e($label) ?></a></div>
<?php endforeach; ?>

<div class="adm-stats">
  <div class="stat"><div class="k">Solicitări noi</div><div class="v" data-count="<?= (int) $requestsTotal ?>"><?= (int) $requestsTotal ?></div><div class="d">contact, ofertă, rapoarte, discuții</div></div>
  <div class="stat"><div class="k">Radar început</div><div class="v" data-count="<?= (int) $started ?>"><?= (int) $started ?></div><div class="d">anonim, fără date personale</div></div>
  <div class="stat"><div class="k">Radar finalizat</div><div class="v" data-count="<?= (int) $completed ?>"><?= (int) $completed ?></div><div class="d"><?= $started ? e($pct($completed, $started)) . ' din cei ' . (int) $started . ' care au început' : 'încă nicio pornire' ?></div></div>
  <div class="stat"><div class="k">Contacte noi</div><div class="v" data-count="<?= (int) $newContacts ?>"><?= (int) $newContacts ?></div><div class="d"><?= (int) $subscribers ?> abonați confirmați în total</div></div>
</div>

<div class="adm-grid adm-grid--side">
  <section class="adm-card">
    <h2>Solicitări pe zile</h2>
    <?php if (array_sum($daily) === 0): ?>
      <div class="empty"><strong>Nicio solicitare în această perioadă.</strong>Când cineva completează un formular, apare aici.</div>
    <?php else: ?>
      <div class="bars" role="img" aria-label="Solicitări pe zile, maximum <?= (int) $max ?> pe zi">
        <?php foreach ($daily as $d => $n): ?><span class="<?= $n ? '' : 'zero' ?>" data-h="<?= (int) round($n / $max * 100) ?>" title="<?= e(fmt_date($d)) ?>: <?= (int) $n ?>"></span><?php endforeach; ?>
      </div>
      <p class="small muted"><?= e(fmt_date(array_key_first($daily))) ?> – <?= e(fmt_date(array_key_last($daily))) ?> · maximum <?= (int) $max ?> pe zi</p>
    <?php endif; ?>
    <?php if ($byType): ?>
      <table class="adm-table"><thead><tr><th>Tip solicitare</th><th class="num">Număr</th></tr></thead><tbody>
      <?php foreach ($byType as $t => $n): ?><tr><td><?= e($types[$t] ?? $t) ?></td><td class="num"><?= (int) $n ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
  <section class="adm-card">
    <h2>Drumul prin Radar</h2>
    <?php if ($started === 0): ?>
      <div class="empty"><strong>Încă nu există date.</strong>Procentele apar după primele diagnostice.</div>
    <?php else: ?>
      <div class="funnel">
        <?php foreach ([['Au început', $started], ['Au finalizat', $completed], ['Au cerut raportul', $reports], ['Au cerut o discuție', $discussions]] as [$l, $n]): ?>
          <div class="row"><span><?= e($l) ?></span><span class="track"><span class="fill" data-w="<?= (int) round($n / max(1, $started) * 100) ?>"></span></span><span class="num mono"><?= (int) $n ?></span></div>
        <?php endforeach; ?>
      </div>
      <p class="small muted">Procentele se calculează față de cei <?= (int) $started ?> care au început. Finalizat → discuție: <?= e($pct($discussions, $completed)) ?> (<?= (int) $discussions ?> din <?= (int) $completed ?>).</p>
    <?php endif; ?>
    <?php if ($mail): ?>
      <h3>E-mailuri</h3>
      <p class="small"><span class="chip chip--ok"><?= (int) $mail['sent'] ?> acceptate de server</span> <span class="chip"><?= (int) $mail['queued'] ?> în coadă</span>
      <?php if ($mail['failed']): ?><a class="chip chip--err" href="<?= e(url('/admin/email-uri?status=failed')) ?>"><?= (int) $mail['failed'] ?> eșuate</a><?php endif; ?></p>
    <?php endif; ?>
  </section>
</div>

<?php if ($ctl->can('crm.view')): ?>
<div class="adm-grid adm-grid--2">
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>De făcut</h2><span class="muted small">următoarele 7 zile</span></div>
    <?php if (!$tasks): ?><div class="empty"><strong>Nimic programat.</strong>Setează „următorul pas” pe fișa unui contact.</div>
    <?php else: ?><table class="adm-table adm-table--flow"><tbody>
      <?php foreach ($tasks as $t): $late = $t['next_action_due'] < $today; ?>
        <tr><td><a class="rowlink" href="<?= e(url('/admin/contacte/' . $t['id'])) ?>"><?= e($t['name'] ?: ($t['email'] ?: 'Fără nume')) ?></a><br><span class="small muted"><?= e($t['next_action']) ?></span></td>
        <td class="num"><span class="chip <?= $late ? 'chip--err' : ($t['next_action_due'] === $today ? 'chip--warn' : '') ?>"><?= $late ? 'întârziat · ' : '' ?><?= e(fmt_date($t['next_action_due'])) ?></span></td></tr>
      <?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>Ultimele solicitări</h2><a class="small" href="<?= e(url('/admin/solicitari')) ?>">Toate<?= !empty($unhandled) ? ' · ' . (int) $unhandled . ' neprelucrate' : '' ?></a></div>
    <?php if (!$recent): ?><div class="empty"><strong>Încă nu ai solicitări.</strong>Formularele de pe site le aduc aici automat.</div>
    <?php else: ?><table class="adm-table adm-table--flow"><tbody>
      <?php foreach ($recent as $r): ?>
        <tr><td><a class="rowlink" href="<?= e(url('/admin/contacte/' . $r['cid'])) ?>"><?= e($r['name'] ?: ($r['email'] ?: 'Fără nume')) ?></a><?= $r['company'] ? '<br><span class="small muted">' . e($r['company']) . '</span>' : '' ?></td>
        <td><?= e($types[$r['type']] ?? $r['type']) ?><br><span class="small muted"><?= e(fmt_dt($r['created_at'])) ?></span></td>
        <td><?= $r['status'] === 'new' ? '<span class="chip chip--gold">nouă</span>' : '<span class="chip">' . e(mb_strtolower(\Radiant\Crm\Contacts::REQUEST_STATUSES[$r['status']] ?? $r['status'])) . '</span>' ?></td></tr>
      <?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
</div>
<?php endif; ?>
