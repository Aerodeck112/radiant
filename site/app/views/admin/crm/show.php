<?php defined('RADIANT') || exit;
use Radiant\Controllers\Admin\CrmController;
use Radiant\Crm\Contacts;
use Radiant\Form;
/** @var \Radiant\Controllers\Admin\AdminController $ctl */
include __DIR__ . '/_chips.php';
$edit = $ctl->can('crm.edit');
$dataLabels = ['preferred' => 'Preferă contact prin', 'company_size' => 'Mărime firmă', 'participants' => 'Participanți', 'format' => 'Format',
    'timeline' => 'Când', 'service' => 'Serviciu', 'course' => 'Program', 'finance_included' => 'Cifre financiare incluse'];
$fmtData = static function ($k, $v): string {
    if (is_bool($v) || $k === 'finance_included') { return $v ? 'da' : 'nu'; }
    if (is_array($v)) { return implode(', ', array_map('strval', $v)); }
    return (string) $v;
};
$v = $values;
?>
<div class="adm-head">
  <div>
    <p class="crumbs"><a href="<?= e(url('/admin/contacte')) ?>">Contacte</a> /</p>
    <h1><?= e($crmWho($c)) ?></h1>
    <p><?= e(implode(' · ', array_filter([$c['job_title'], $c['company']]))) ?: 'Contact #' . (int) $c['id'] ?></p>
    <p class="btn-row crm-chips"><?= $crmStageChip($c['stage_name'], $c['stage_kind']) ?> <?= $crmMarketingChip((string) $c['marketing_status']) ?>
      <?php foreach ($interests as $i): ?><span class="chip chip--plain"><?= e($i) ?></span><?php endforeach; ?></p>
  </div>
  <div class="actions">
    <?php if ($c['email']): ?><a class="adm-btn adm-btn--ghost" href="mailto:<?= e($c['email']) ?>">Scrie e-mail</a><?php endif; ?>
    <?php if ($c['phone']): ?><a class="adm-btn adm-btn--ghost" href="tel:<?= e($c['phone']) ?>">Sună</a><?php endif; ?>
  </div>
</div>
<?php if (isset($errors['confirm_word'])): ?><div class="adm-flash adm-flash--err" role="alert"><?= e($errors['confirm_word']) ?></div><?php endif; ?>

<div class="adm-grid adm-grid--side">
  <div>
    <section class="adm-card crm-pipeline">
      <h2>Etapă și următorul pas</h2>
      <?php if ($edit): ?>
      <form method="post" action="<?= e(url('/admin/contacte/' . $c['id'])) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="pipeline">
        <div class="form-grid">
          <?= Form::select('stage_id', 'Etapă', $stages, $v, $errors, ['required' => true]) ?>
          <?= Form::select('owner_id', 'Responsabil', $owners, $v, $errors, ['empty' => 'Nealocat']) ?>
          <?= Form::input('next_action', 'Următorul pas', $v, $errors, ['maxlength' => 255, 'placeholder' => 'de ex. Sun pentru a programa discuția']) ?>
          <?= Form::input('next_action_due', 'Până la', $v, $errors, ['type' => 'date']) ?>
        </div>
        <button class="adm-btn" type="submit">Salvează</button>
        <?php if ($c['next_action'] !== ''): ?> <span class="small muted">Acum: <?= e($c['next_action']) ?> <?= $crmDue($c['next_action_due'], $today) ?></span><?php endif; ?>
      </form>
      <?php else: ?>
        <dl class="dl"><dt>Etapă</dt><dd><?= e($c['stage_name'] ?? '—') ?></dd><dt>Responsabil</dt><dd><?= e($c['owner_name'] ?? 'nealocat') ?></dd>
        <dt>Următorul pas</dt><dd><?= e($c['next_action'] ?: '—') ?> <?= $crmDue($c['next_action_due'], $today) ?></dd></dl>
      <?php endif; ?>
    </section>

    <section class="adm-card" id="solicitari">
      <h2>Solicitări <span class="muted small">(<?= count($requests) ?>)</span></h2>
      <?php if (!$requests): ?><p class="muted">Nicio solicitare.</p><?php endif; ?>
      <?php foreach ($requests as $r): $data = json_dec($r['data'], []); ?>
        <article class="crm-request">
          <header><strong><?= e(Contacts::REQUEST_TYPES[$r['type']] ?? $r['type']) ?></strong> <?= $crmRequestChip((string) $r['status']) ?>
            <time class="small muted" datetime="<?= e($r['created_at']) ?>Z"><?= e(fmt_dt($r['created_at'])) ?></time></header>
          <?php if ($r['subject'] !== ''): ?><p class="small"><?= e($r['subject']) ?></p><?php endif; ?>
          <?php if ((string) $r['message'] !== ''): ?><blockquote class="crm-msg"><?= nl2br(e((string) $r['message'])) ?></blockquote><?php endif; ?>
          <?php if ($data): ?><dl class="dl small"><?php foreach ($data as $k => $val): ?><dt><?= e($dataLabels[$k] ?? $k) ?></dt><dd><?= e($fmtData($k, $val)) ?></dd><?php endforeach; ?></dl><?php endif; ?>
          <div class="btn-row">
            <?php if ($r['diagnostic_result_id']): ?><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/diagnostice/' . $r['diagnostic_result_id'])) ?>">Vezi rezultatul Radarului</a><?php endif; ?>
            <?php if ($r['source_page'] !== ''): ?><span class="small muted">trimis din <?= e($r['source_page']) ?></span><?php endif; ?>
            <?php if ($edit): ?>
            <form class="crm-status" method="post" action="<?= e(url('/admin/solicitari/' . $r['id'] . '/stare')) ?>">
              <?= csrf_field() ?><input type="hidden" name="back" value="/admin/contacte/<?= (int) $c['id'] ?>#solicitari">
              <label class="sr-only" for="st-<?= (int) $r['id'] ?>">Starea solicitării</label>
              <select id="st-<?= (int) $r['id'] ?>" name="status"><?php foreach (Contacts::REQUEST_STATUSES as $k => $n): ?><option value="<?= e($k) ?>"<?= $k === $r['status'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
              <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Schimbă</button>
            </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="adm-card" id="istoric">
      <h2>Istoric</h2>
      <?php if ($edit): ?>
      <form class="crm-note" method="post" action="<?= e(url('/admin/contacte/' . $c['id'])) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="note">
        <?= Form::textarea('body', 'Adaugă o notă', $v + ['body' => $v['body'] ?? ''], $errors, ['rows' => 3, 'maxlength' => 5000]) ?>
        <div class="btn-row">
          <label class="sr-only" for="f-kind">Tip</label>
          <select id="f-kind" name="kind"><?php foreach (['note' => 'Notă', 'call' => 'Apel', 'meeting' => 'Întâlnire', 'email' => 'E-mail'] as $k => $n): ?><option value="<?= e($k) ?>"><?= e($n) ?></option><?php endforeach; ?></select>
          <button class="adm-btn" type="submit">Adaugă</button>
        </div>
      </form>
      <?php endif; ?>
      <?php if (!$timeline): ?><p class="muted">Încă nu există activitate.</p><?php else: ?>
      <ol class="timeline">
        <?php foreach ($timeline as $t): ?>
          <li class="<?= $t['sys'] ? 'sys' : '' ?> tl-<?= e($t['k']) ?>"><time datetime="<?= e($t['t']) ?>Z"><?= e(fmt_dt($t['t'])) ?></time>
            <strong><?= e($t['title']) ?></strong><?php if ($t['body'] !== ''): ?><div class="tl-body"><?= nl2br(e($t['body'])) ?></div><?php endif; ?></li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </section>
  </div>

  <div>
    <section class="adm-card">
      <h2>Date de contact</h2>
      <?php if ($edit): ?>
      <form method="post" action="<?= e(url('/admin/contacte/' . $c['id'])) ?>" data-dirty>
        <?= csrf_field() ?><input type="hidden" name="action" value="details">
        <?= Form::input('name', 'Nume', $v, $errors, ['maxlength' => 160]) ?>
        <?= Form::input('email', 'E-mail', $v, $errors, ['type' => 'email', 'maxlength' => 190, 'hint' => $c['marketing_status'] !== 'none' ? 'Dacă schimbi adresa, acordul de marketing nu se transferă la adresa nouă.' : null]) ?>
        <?= Form::input('phone', 'Telefon', $v, $errors, ['type' => 'tel', 'maxlength' => 40]) ?>
        <?= Form::input('company', 'Firmă', $v, $errors, ['maxlength' => 160]) ?>
        <?= Form::input('job_title', 'Funcție', $v, $errors, ['maxlength' => 120]) ?>
        <?= Form::input('industry', 'Domeniu', $v, $errors, ['maxlength' => 120]) ?>
        <?= Form::select('company_size', 'Număr de angajați', Contacts::SIZES, $v, $errors, ['empty' => 'Nu știu']) ?>
        <button class="adm-btn" type="submit">Salvează datele</button>
      </form>
      <?php else: ?>
        <dl class="dl"><?php foreach (['email' => 'E-mail', 'phone' => 'Telefon', 'company' => 'Firmă', 'job_title' => 'Funcție', 'industry' => 'Domeniu'] as $k => $l): ?><dt><?= e($l) ?></dt><dd><?= e($c[$k] ?: '—') ?></dd><?php endforeach; ?>
        <dt>Angajați</dt><dd><?= e(Contacts::SIZES[$c['company_size']] ?? '—') ?></dd></dl>
      <?php endif; ?>
      <dl class="dl"><dt>Limbă</dt><dd><?= ($c['lang'] ?? 'ro') === 'en' ? 'engleză (e-mailurile automate pleacă în engleză)' : 'română' ?></dd></dl>
      <p class="small muted">Creat la <?= e(fmt_dt($c['created_at'])) ?> · sursa: <?= e(Contacts::REQUEST_TYPES[$c['source']] ?? ($c['source'] === 'diagnostic' ? 'Radarul Radiant' : ($c['source'] ?: '—'))) ?></p>
    </section>

    <?php if ($results): ?>
    <section class="adm-card">
      <h2>Rezultate Radar</h2>
      <ul class="crm-links"><?php foreach ($results as $r): ?><li><a href="<?= e(url('/admin/diagnostice/' . $r['id'])) ?>">Rezultat din <?= e(fmt_dt($r['created_at'])) ?></a></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <section class="adm-card">
      <h2>Materiale pe e-mail</h2>
      <p><?= $crmMarketingChip((string) $c['marketing_status']) ?><?= $suppressed ? ' <span class="chip chip--plain">pe lista de excludere</span>' : '' ?></p>
      <p class="small muted">Statusul se schimbă doar prin dubla confirmare făcută de persoană sau prin dezabonare. Nu poate fi setat manual pe „abonat”.</p>
      <?php if ($lists): ?><p class="small">Liste: <?= e(implode(', ', array_column($lists, 'name'))) ?></p><?php endif; ?>
      <?php if ($consents): ?>
        <details class="crm-consents"><summary>Istoricul acordului (<?= count($consents) ?>)</summary>
          <ul class="small"><?php foreach ($consents as $k): ?><li><?= e(fmt_dt($k['created_at'])) ?> — <?= e(CrmController::CONSENT_ACTIONS[$k['action']] ?? $k['action']) ?><?= $k['source'] ? ' · ' . e($k['source']) : '' ?><?= $k['text_version'] ? ' · text v' . (int) $k['text_version'] : '' ?><?= $k['ip'] ? ' · IP ' . e(ip_masked($k['ip'])) : '' ?></li><?php endforeach; ?></ul>
        </details>
      <?php endif; ?>
      <?php if ($edit && $c['email']): ?>
        <?php if (in_array($c['marketing_status'], ['subscribed', 'pending'], true)): ?>
        <form method="post" action="<?= e(url('/admin/contacte/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="withdraw">
          <div class="field"><label for="f-reason">Motiv (opțional)</label><input id="f-reason" name="reason" maxlength="120" placeholder="de ex. cerut la telefon"></div>
          <button class="adm-btn adm-btn--danger adm-btn--small" type="submit" data-confirm="Persoana nu va mai primi materiale. Se poate reabona doar singură, de pe site.">Înregistrează dezabonarea</button>
        </form>
        <?php elseif (!$suppressed): ?>
        <form method="post" action="<?= e(url('/admin/contacte/' . $c['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="optin">
          <label class="check" for="f-asked"><input type="checkbox" id="f-asked" name="confirm_asked" value="1" required><span>Persoana a cerut explicit să primească materialele.</span></label>
          <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit">Trimite e-mailul de confirmare</button>
        </form>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <section class="adm-card">
      <h2>E-mailuri trimise</h2>
      <?php if (!$emails): ?><p class="muted small">Niciun e-mail către acest contact.</p><?php else: ?>
      <ul class="crm-mails small"><?php foreach (array_slice($emails, 0, 10) as $m): ?>
        <li><strong><?= e($m['subject']) ?></strong><br><span class="muted"><?= e(fmt_dt($m['created_at'])) ?> · <?= e(CrmController::emailStatus($m)) ?></span></li>
      <?php endforeach; ?></ul>
      <?php if (count($emails) > 10): ?><p class="small muted">Se afișează ultimele 10 din <?= count($emails) ?>. Restul apar în istoric.</p><?php endif; ?>
      <?php endif; ?>
    </section>

    <?php if ($edit): ?>
    <section class="adm-card crm-privacy">
      <h2>Date personale</h2>
      <p class="small">La cererea persoanei (GDPR): exportă toate datele într-un fișier sau șterge-le definitiv.</p>
      <p><a class="adm-btn adm-btn--ghost adm-btn--small" href="<?= e(url('/admin/contacte/' . $c['id'] . '/export')) ?>">Descarcă datele (JSON)</a></p>
      <details<?= isset($errors['confirm_word']) ? ' open' : '' ?>><summary>Ștergere definitivă</summary>
        <form method="post" action="<?= e(url('/admin/contacte/' . $c['id'] . '/sterge')) ?>">
          <?= csrf_field() ?>
          <p class="small">Se șterg contactul, solicitările, notele, rezultatele Radarului și istoricul acordului. Operațiunea nu poate fi anulată.</p>
          <?= Form::input('reason', 'Motiv', [], [], ['maxlength' => 120, 'placeholder' => 'de ex. cerere de ștergere primită pe e-mail', 'id' => 'f-erase-reason']) ?>
          <?= Form::input('confirm_word', 'Scrie ȘTERGE pentru a confirma', [], $errors, ['required' => true, 'autocomplete' => 'off', 'maxlength' => 20]) ?>
          <button class="adm-btn adm-btn--danger" type="submit" data-confirm="Datele acestei persoane vor fi șterse definitiv.">Șterge definitiv</button>
        </form>
      </details>
    </section>
    <?php endif; ?>
  </div>
</div>
