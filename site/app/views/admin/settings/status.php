<?php defined('RADIANT') || exit; use Radiant\View;
$done = count(array_filter($checklist, static fn($c) => $c[1]));
$total = count($checklist);
$ok = static fn(?bool $b) => $b === null ? '<span class="chip">nu s-a putut verifica</span>' : ($b ? '<span class="chip chip--ok">în regulă</span>' : '<span class="chip chip--err">problemă</span>');
?>
<div class="adm-head">
  <div><h1>Stare sistem</h1><p>Versiunea <?= e($version) ?> · PHP <?= e($php) ?> · <?= e($db) ?><?= $installedAt ? ' · instalat la ' . e(fmt_dt($installedAt)) : '' ?></p></div>
  <form class="actions" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cron"><button class="adm-btn adm-btn--ghost" type="submit">Rulează acum sarcinile programate</button></form>
</div>
<?= View::partial('admin/settings/_tabs', ['tab' => 'status']) ?>
<?php if ($maintenance): ?><div class="adm-flash adm-flash--warn">Modul de mentenanță este activ: vizitatorii văd pagina de mentenanță.</div><?php endif; ?>

<section class="adm-card launch">
  <div class="launch-head">
    <div class="launch-ring" data-launch="<?= (int) round($done / max(1, $total) * 100) ?>" role="img" aria-label="<?= (int) $done ?> din <?= (int) $total ?> verificări îndeplinite">
      <svg viewBox="0 0 120 120" aria-hidden="true"><circle class="ring-bg" cx="60" cy="60" r="52"/><circle class="ring-fg" cx="60" cy="60" r="52" pathLength="100"/></svg>
      <span><b><?= (int) $done ?></b>/<?= (int) $total ?></span>
    </div>
    <div><h2>Lista de verificare pentru lansare</h2><p class="small muted">Se actualizează automat la fiecare deschidere a paginii.</p></div>
  </div>
  <ul class="checklist">
    <?php foreach ($checklist as [$label, $pass, $hint, $link]): ?>
      <li class="<?= $pass ? 'is-ok' : 'is-todo' ?>"><span class="mark" aria-hidden="true"></span>
        <span><strong><?= e($label) ?></strong><span class="sr-only"><?= $pass ? ' — îndeplinit' : ' — de făcut' ?></span>
        <?php if (!$pass): ?><br><span class="small muted"><?= e($hint) ?></span><?php if ($link): ?> <a class="small" href="<?= e(url($link)) ?>">Rezolvă</a><?php endif; ?><?php endif; ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <h2>Sarcini programate (cron)</h2>
    <p class="small">Ultima rulare reușită: <?= $lastOk ? '<strong>' . e(fmt_dt($lastOk)) . '</strong>' : '<strong>niciodată</strong>' ?>.</p>
    <p class="lbl">Comanda pentru cPanel → Cron Jobs (la fiecare 5 minute)</p>
    <p class="secret small" id="cron-cmd"><?= e($cronCommand) ?></p>
    <button type="button" class="adm-btn adm-btn--ghost adm-btn--small" data-copy="#cron-cmd">Copiază comanda</button>
    <?php if ($cronUrl): ?>
      <details class="smtp-log"><summary>Variantă dacă găzduirea nu permite PHP în cron</summary>
        <p class="small">Comandă care apelează o adresă secretă (cel mult o dată pe minut). Nu publica adresa.</p>
        <p class="secret small" id="cron-url">*/5 * * * * wget -q -O /dev/null "<?= e($cronUrl) ?>"</p>
        <button type="button" class="adm-btn adm-btn--ghost adm-btn--small" data-copy="#cron-url">Copiază</button></details>
    <?php endif; ?>
    <?php if ($cronRuns): ?>
    <div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Început</th><th>Stare</th><th>Rezumat</th></tr></thead><tbody>
      <?php foreach ($cronRuns as $c): ?><tr><td class="nowrap"><?= e(fmt_dt($c['started_at'], 'd.m H:i')) ?></td>
        <td><span class="chip <?= $c['status'] === 'ok' ? 'chip--ok' : ($c['status'] === 'running' ? 'chip--info' : 'chip--err') ?>"><?= e($c['status'] === 'ok' ? 'ok' : ($c['status'] === 'running' ? 'rulează' : 'eroare')) ?></span></td>
        <td class="small"><?= e(str_limit((string) $c['summary'], 160)) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
  <section class="adm-card">
    <h2>Coada de e-mail</h2>
    <dl class="dl"><dt>În așteptare</dt><dd><?= (int) (($queue['queued'] ?? 0) + ($queue['sending'] ?? 0)) ?><?= $oldest ? ' · cel mai vechi din ' . e(fmt_dt($oldest)) : '' ?></dd>
      <dt>Eșuate definitiv</dt><dd><?= (int) ($queue['failed'] ?? 0) ?> <a class="small" href="<?= e(url('/admin/email-uri?status=failed')) ?>">vezi</a></dd></dl>
    <h2>Stocare privată</h2>
    <p class="secret small"><?= e($storage) ?></p>
    <p class="small"><?= $storageInside ? '<span class="chip chip--warn">în directorul public</span> Protejată prin .htaccess; verificarea de mai jos confirmă dacă nu poate fi descărcată.' : '<span class="chip chip--ok">în afara directorului public</span>' ?></p>
    <ul class="dirs"><?php foreach ($dirs as $d => $w): ?><li><span class="chip <?= $w ? 'chip--ok' : 'chip--err' ?>"><?= e($d) ?></span></li><?php endforeach; ?></ul>
    <p class="small muted">Copii de siguranță găsite: <?= (int) $backups ?>.</p>
  </section>
</div>

<section class="adm-card adm-card--flush">
  <div class="adm-card-head"><h2>Fișiere protejate</h2><span class="small muted">cereri reale către propriul site</span></div>
  <div class="adm-table-wrap"><table class="adm-table adm-table--stack"><thead><tr><th>Ce verificăm</th><th>Adresa</th><th>Răspuns</th><th>Rezultat</th></tr></thead><tbody>
    <?php foreach ($paths as $p): ?><tr><td data-label="Ce"><?= e($p['label']) ?></td><td data-label="Adresa"><code><?= e($p['url']) ?></code></td>
      <td data-label="Răspuns"><?= $p['status'] === null ? '—' : 'HTTP ' . (int) $p['status'] ?></td><td data-label="Rezultat"><?= $ok($p['ok']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>

<section class="adm-card adm-card--flush">
  <div class="adm-card-head"><h2>Cerințe server</h2></div>
  <div class="adm-table-wrap"><table class="adm-table adm-table--stack"><thead><tr><th>Cerință</th><th>Detalii</th><th>Stare</th></tr></thead><tbody>
    <?php foreach ($requirements as $r): ?><tr><td data-label="Cerință"><?= e($r['label']) ?><?= $r['required'] ? '' : ' <span class="muted small">(opțional)</span>' ?></td>
      <td data-label="Detalii" class="small"><?= e($r['detail']) ?></td>
      <td data-label="Stare"><?= $r['ok'] ? '<span class="chip chip--ok">da</span>' : '<span class="chip ' . ($r['required'] ? 'chip--err' : 'chip--warn') . '">nu</span>' ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
