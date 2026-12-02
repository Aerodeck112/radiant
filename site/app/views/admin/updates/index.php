<?php defined('RADIANT') || exit;
$statusLabel = ['success' => ['chip--ok', 'reușită'], 'rolled_back' => ['chip--warn', 'anulată, restaurat automat'], 'failed' => ['chip--err', 'eșuată'],
    'rejected' => ['chip--err', 'respinsă'], 'restored' => ['chip--info', 'restaurare manuală']];
$kb = static fn(int $b): string => $b >= 1048576 ? fmt_num($b / 1048576, 1) . ' MB' : fmt_num($b / 1024, 0) . ' KB';
?>
<div class="adm-head">
  <div><h1>Actualizări</h1>
  <p>Încarci arhiva primită de la dezvoltator. Sistemul verifică semnătura, face backup la fișiere și la baza de date, aplică actualizarea și revine automat dacă ceva nu merge.</p></div>
</div>

<div class="upd-version adm-card adm-card--dark">
  <div><span class="upd-label">Versiunea instalată</span><span class="upd-num" data-version><?= e($version) ?></span></div>
  <div class="upd-facts">
    <span class="chip <?= $keyOk ? 'chip--ok' : 'chip--err' ?>"><?= $keyOk ? 'Cheia de verificare este instalată' : 'Lipsește cheia de verificare' ?></span>
    <?php if ($maintenance): ?><span class="chip chip--warn">Site în mentenanță</span><?php endif; ?>
  </div>
</div>

<?php if ($notes): ?>
<section class="adm-card upd-notes" data-release-notes>
  <h2><?= e($notes['title'] ?? 'Ce este nou') ?></h2>
  <ul><?php foreach ((array) ($notes['items'] ?? []) as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>

<?php if ($result): ?>
<section class="adm-card upd-result <?= $result['ok'] ? 'upd-result--ok' : 'upd-result--err' ?>" id="rezultat">
  <h2><?= $result['ok'] ? (!empty($result['restore']) ? 'Restaurare încheiată' : 'Actualizare încheiată') : 'Actualizarea nu a fost aplicată' ?></h2>
  <p><?= e($result['message']) ?></p>
  <?php if (!empty($result['log'])): ?>
  <ol class="upd-log"><?php foreach ($result['log'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ol>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($pending): $s = $pending['summary']; ?>
<section class="adm-card upd-verify" id="verificare">
  <div class="upd-verify-head">
    <span class="upd-seal" aria-hidden="true"></span>
    <div><h2>Pachet verificat: versiunea <?= e($s['version']) ?></h2>
    <p class="muted small">Semnătură Ed25519 validă · toate fișierele corespund sumelor de control · <?= e($pending['file']) ?></p></div>
  </div>
  <dl class="dl">
    <dt>Trecere</dt><dd><?= e($version) ?> → <strong><?= e($s['version']) ?></strong></dd>
    <dt>Versiune minimă cerută</dt><dd><?= e($s['min_version'] ?: '—') ?></dd>
    <dt>Creat la</dt><dd><?= e($s['created_at'] ? fmt_dt(gmdate('Y-m-d H:i:s', strtotime($s['created_at']))) : '—') ?></dd>
    <dt>Fișiere</dt><dd><?= (int) $s['files'] ?> noi sau modificate<?= $s['delete'] ? ', ' . (int) $s['delete'] . ' eliminate' : '' ?></dd>
    <dt>Modificări în baza de date</dt><dd><?= $s['migrations'] ? e(implode(', ', $s['migrations'])) : 'niciuna' ?></dd>
    <dt>Amprenta arhivei</dt><dd><code class="small"><?= e(substr($s['sha256'], 0, 16)) ?>…</code></dd>
  </dl>
  <?php if ($s['changelog']): ?>
  <h3>Ce aduce</h3>
  <ul><?php foreach ($s['changelog'] as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <form method="post" action="<?= e(url('/admin/actualizari/aplica')) ?>" data-apply>
    <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($pending['token']) ?>">
    <label class="check"><input type="checkbox" name="confirm_backup" value="1" required><span>Am înțeles: site-ul intră în mentenanță 1–2 minute. Se face backup automat, iar dacă apare o eroare revine singur la versiunea <?= e($version) ?>.</span></label>
    <div class="btn-row">
      <button class="adm-btn adm-btn--gold" type="submit" data-confirm="Aplici actualizarea la versiunea <?= e($s['version']) ?>?">Aplică actualizarea</button>
    </div>
  </form>
  <form method="post" action="<?= e(url('/admin/actualizari/renunta')) ?>" class="upd-discard"><?= csrf_field() ?><button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Renunță la acest pachet</button></form>
  <div class="upd-progress" hidden data-progress aria-live="polite">
    <p><strong>Actualizarea rulează.</strong> Nu închide pagina.</p>
    <ol>
      <li>Verificare semnătură</li><li>Backup fișiere și bază de date</li><li>Mentenanță și copiere</li><li>Migrații</li><li>Verificare de sănătate</li>
    </ol>
  </div>
</section>
<?php else: ?>
<section class="adm-card">
  <h2>Încarcă un pachet</h2>
  <form method="post" enctype="multipart/form-data" action="<?= e(url('/admin/actualizari')) ?>" class="upd-upload" data-upload>
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <label class="upd-drop" for="f-package">
      <span class="upd-drop-title">Alege arhiva <code>radiant-consulting-update-v….zip</code></span>
      <span class="muted small" data-file-label>Limita serverului: <?= e($limits['effective']) ?> (upload_max_filesize <?= e($limits['upload']) ?>, post_max_size <?= e($limits['post']) ?>)</span>
      <input id="f-package" name="package" type="file" accept=".zip,application/zip" required data-max="<?= (int) $limits['bytes'] ?>">
    </label>
    <button class="adm-btn" type="submit">Verifică pachetul</button>
  </form>
  <p class="hint">Pachetul nu se aplică încă: întâi vezi rezultatul verificării și confirmi. Se acceptă doar pachete semnate de dezvoltator, cu versiune mai nouă decât <?= e($version) ?>.</p>
</section>
<?php endif; ?>

<div class="adm-grid adm-grid--side">
  <section class="adm-card adm-card--flush">
    <div class="adm-card-head"><h2>Istoric</h2></div>
    <?php if (!$history): ?><div class="empty"><strong>Nicio actualizare până acum.</strong>Versiunea curentă este cea de la instalare.</div>
    <?php else: ?><div class="adm-table-wrap"><table class="adm-table adm-table--stack">
      <thead><tr><th>Data</th><th>Versiuni</th><th>Rezultat</th><th>Detalii</th></tr></thead><tbody>
      <?php foreach ($history as $h): [$cls, $lbl] = $statusLabel[$h['status']] ?? ['', $h['status']]; ?>
        <tr><td data-label="Data" class="nowrap"><?= e(fmt_dt($h['created_at'])) ?></td>
        <td data-label="Versiuni" class="nowrap"><?= e($h['from_version']) ?> → <?= e($h['to_version']) ?></td>
        <td data-label="Rezultat"><span class="chip <?= e($cls) ?>"><?= e($lbl) ?></span></td>
        <td data-label="Detalii" class="small"><?= e(mb_strimwidth((string) $h['message'], 0, 220, '…')) ?><?= $h['user_name'] ? '<br><span class="muted">' . e($h['user_name']) . '</span>' : '' ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <section class="adm-card">
    <h2>Recuperare de urgență</h2>
    <p class="small">Dacă panoul de administrare nu se mai deschide după o actualizare, mergi la <a href="<?= e(url('/recover/')) ?>"><?= e(url('/recover/')) ?></a> și introdu codul de recuperare.</p>
    <details class="upd-code"><summary>Arată codul de recuperare</summary>
      <p class="secret" id="recovery-code"><?= e($recoveryCode) ?></p>
      <p class="hint">Codul se află și în fișierul <code>recovery-code.php</code> din directorul privat <code><?= e(basename($storage)) ?></code> (în cPanel → File Manager, lângă <code>public_html</code>). Notează-l într-un loc sigur.</p>
      <button type="button" class="adm-btn adm-btn--ghost adm-btn--small" data-copy="#recovery-code">Copiază codul</button>
    </details>
  </section>
</div>

<section class="adm-card adm-card--flush">
  <div class="adm-card-head"><h2>Backupuri</h2>
    <form method="post" class="upd-keep"><?= csrf_field() ?><input type="hidden" name="action" value="keep">
      <label for="f-keep" class="small">Păstrează ultimele</label>
      <select id="f-keep" name="keep_backups"><?php foreach ([1, 2, 3, 5, 10] as $k): ?><option value="<?= $k ?>"<?= $k === $keep ? ' selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select>
      <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Salvează</button>
    </form>
  </div>
  <?php if (!$backups): ?><div class="empty"><strong>Niciun backup încă.</strong>Se creează automat înainte de fiecare actualizare.</div>
  <?php else: ?><div class="adm-table-wrap"><table class="adm-table adm-table--stack">
    <thead><tr><th>Backup</th><th>Conține</th><th>Mărime</th><th>Restaurare</th></tr></thead><tbody>
    <?php foreach ($backups as $b): $m = $b['meta']; ?>
      <tr><td data-label="Backup"><strong><?= e(fmt_dt(gmdate('Y-m-d H:i:s', strtotime((string) ($m['created_at'] ?? 'now'))))) ?></strong><br><span class="small muted"><?= e($m['reason'] ?? '') ?> · <?= e(($m['from_version'] ?? '?') . ' → ' . ($m['to_version'] ?? '?')) ?></span></td>
      <td data-label="Conține" class="small"><?= count((array) ($m['files'] ?? [])) ?> fișiere<?= !empty($m['db']) ? ', bază de date (' . (int) ($m['db_rows'] ?? 0) . ' rânduri)' : '' ?></td>
      <td data-label="Mărime" class="nowrap small"><?= e($kb((int) $b['size'])) ?></td>
      <td data-label="Restaurare">
        <form method="post" action="<?= e(url('/admin/actualizari/restaurare')) ?>" class="upd-restore"><?= csrf_field() ?>
          <input type="hidden" name="backup" value="<?= e($b['name']) ?>">
          <label class="check small"><input type="checkbox" name="with_db" value="1" checked><span>și baza de date</span></label>
          <button class="adm-btn adm-btn--danger adm-btn--small" type="submit" data-confirm="Readuci site-ul la starea de dinaintea acestei actualizări (versiunea <?= e($m['from_version'] ?? '?') ?>). Dacă restaurezi și baza de date, mesajele și contactele primite după backup se pierd. Starea actuală se salvează întâi într-un backup nou.">Restaurează</button>
        </form>
      </td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
