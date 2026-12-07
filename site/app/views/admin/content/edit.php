<?php defined('RADIANT') || exit;
use Radiant\Content\Pages;
use Radiant\Form;

/** Câmp de formular cu nume imbricat (c[...]) — aceleași clase ca Form::input. */
$fld = static function (string $name, string $label, string $value, array $o = []) use ($errors): string {
    $id = $o['id'] ?? 'f-' . trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($name)) ?? '', '-');
    $err = $o['err'] ?? null;
    $hint = $o['hint'] ?? null;
    $desc = trim(($hint ? $id . '-hint ' : '') . ($err ? $id . '-err' : ''));
    $attrs = ($desc ? ' aria-describedby="' . $desc . '"' : '') . ($err ? ' aria-invalid="true"' : '') . (!empty($o['required']) ? ' required' : '')
        . (isset($o['max']) ? ' maxlength="' . (int) $o['max'] . '"' : '') . (!empty($o['counter']) ? ' data-counter="' . (int) $o['counter'] . '"' : '')
        . (!empty($o['rte']) ? ' data-rte' : '') . (!empty($o['code']) ? ' class="code"' : '');
    $kind = $o['kind'] ?? 'text';
    $html = '<div class="field' . (!empty($o['class']) ? ' ' . $o['class'] : '') . '"><label for="' . $id . '">' . e($label) . (empty($o['required']) && empty($o['noopt']) ? ' <span class="muted">(opțional)</span>' : '') . '</label>';
    $html .= $kind === 'textarea'
        ? '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 3) . '"' . $attrs . '>' . e($value) . '</textarea>'
        : '<input id="' . $id . '" name="' . e($name) . '" type="' . e($kind) . '" value="' . e($value) . '"' . $attrs . (isset($o['pattern']) ? ' pattern="' . e($o['pattern']) . '"' : '') . '>';
    return $html . ($hint ? '<p class="hint" id="' . $id . '-hint">' . e($hint) . '</p>' : '') . ($err ? '<p class="err" id="' . $id . '-err">' . e($err) . '</p>' : '') . '</div>';
};
$typeNames = ['page' => 'Pagină', 'service' => 'Serviciu', 'course' => 'Program', 'article' => 'Articol', 'legal' => 'Pagină juridică'];
$blocks = array_values($c['blocks'] ?? []);
$n = count($blocks);
$opBtn = static fn(string $op, string $label, string $cls = 'adm-btn--ghost', string $extra = ''): string =>
    '<button class="adm-btn ' . $cls . ' adm-btn--small" type="submit" name="op" value="' . e($op) . '" formnovalidate' . $extra . '>' . $label . '</button>';
$revLabels = ['create' => 'Creată', 'save' => 'Ciornă salvată', 'publish' => 'Publicată', 'restore' => 'Restaurată'];
$isEn = ($lang ?? 'ro') === 'en';
$q = $isEn ? '?limba=en' : '';
$enPrefix = rtrim((string) \Radiant\Lang::toEn(Pages::prefix($row['type'])), '/') . '/';
$enPath = $system ? \Radiant\Lang::toEn($path) : (($row['slug_en'] ?? '') !== '' ? $enPrefix . $row['slug_en'] : null);
?>
<div class="adm-head">
  <div>
    <p class="crumbs"><a href="<?= e(url('/admin/continut?tip=' . $row['type'])) ?>"><?= e(Pages::TYPES[$row['type']] ?? 'Conținut') ?></a></p>
    <h1><?= e(($isEn ? ($hasEn ? $c['title'] : $roTitle) : $c['title']) ?: 'Pagină fără titlu') ?></h1>
    <p><?= e($typeNames[$row['type']] ?? '') ?> ·
      <?php if ($isEn): ?>
        <?php if ($enPath === null): ?><span class="muted">fără adresă în engleză</span><?php elseif ($row['status'] === 'published' && $hasEn): ?><a href="<?= e(url($enPath, false, 'ro')) ?>" target="_blank" rel="noopener" class="mono"><?= e($enPath) ?></a><?php else: ?><span class="mono"><?= e($enPath) ?></span><?php endif; ?>
      <?php elseif ($row['status'] === 'published'): ?><a href="<?= e(url($path)) ?>" target="_blank" rel="noopener" class="mono"><?= e($path) ?></a><?php else: ?><span class="mono"><?= e($path) ?></span><?php endif; ?>
    </p>
  </div>
  <div class="actions">
    <a class="adm-btn adm-btn--ghost" href="<?= e(url('/admin/continut/' . $row['id'] . '/previzualizare' . $q)) ?>" target="_blank" rel="noopener">Previzualizează ciorna<?= $isEn ? ' (EN)' : '' ?></a>
  </div>
</div>

<nav class="lang-tabs" aria-label="Limba conținutului">
  <a href="<?= e(url('/admin/continut/' . $row['id'])) ?>"<?= $isEn ? '' : ' aria-current="page"' ?>>Română</a>
  <a href="<?= e(url('/admin/continut/' . $row['id'] . '?limba=en')) ?>"<?= $isEn ? ' aria-current="page"' : '' ?>>English
    <?php if (!$hasEn): ?><span class="chip">netradusă</span><?php elseif ($enReview): ?><span class="chip chip--warn">de verificat</span><?php else: ?><span class="chip chip--ok">verificată</span><?php endif; ?>
  </a>
</nav>
<?php if ($isEn && !$hasEn): ?>
  <div class="alert alert--warn">Pagina nu are încă versiune în engleză. Câmpurile de mai jos pornesc de la textul în română; traduce-le și salvează. Până atunci, pagina nu apare pe varianta în engleză a site-ului.</div>
<?php elseif ($isEn && $enReview): ?>
  <div class="alert alert--warn">Traducerea a fost făcută de dezvoltator la lansare și trebuie verificată. După ce o citești și o corectezi, bifează „Traducerea a fost verificată” și publică.</div>
<?php endif; ?>

<?= Form::errorSummary(array_filter($errors, 'is_string')) ?>

<div class="cnt-layout">
<form id="page-form" class="cnt-main" method="post" action="<?= e(url('/admin/continut/' . $row['id'] . $q)) ?>" data-dirty data-multi>
  <?= csrf_field() ?>
  <button class="sr-only" type="submit" name="do" value="save" tabindex="-1" aria-hidden="true">Salvează ciorna</button>
  <section class="adm-card">
    <h2>Titlu și introducere</h2>
    <?= $fld('c[title]', 'Titlu', (string) $c['title'], ['required' => true, 'max' => 200, 'id' => 'f-title', 'err' => $errors['title'] ?? null]) ?>
    <?php if ($row['type'] !== 'legal'): ?>
    <?= $fld('c[title_lines]', 'Titlul împărțit pe rânduri', (string) ($c['title_lines'] ?? ''), ['max' => 240,
      'hint' => 'Opțional. Folosește | acolo unde vrei să înceapă un rând nou în titlul mare. Ex.: Instrumentele|transformării']) ?>
    <?php endif; ?>
    <?= $fld('c[lead]', 'Introducere', (string) $c['lead'], ['kind' => 'textarea', 'rows' => 3, 'max' => 800, 'hint' => 'Fraza de sub titlu. Una sau două propoziții.']) ?>
    <?php if (in_array($row['type'], ['service', 'course', 'article'], true)): ?>
    <?= $fld('c[excerpt]', 'Rezumat pentru liste', (string) $c['excerpt'], ['kind' => 'textarea', 'rows' => 2, 'max' => 400, 'counter' => 200,
      'hint' => 'Apare în listele de pe site și pe prima pagină.']) ?>
    <?php endif; ?>
    <?php if ($isEn && !$system): ?>
    <?= $fld('slug_en', 'Adresa paginii în engleză', (string) ($row['slug_en'] ?? ''), ['max' => 160, 'pattern' => '[a-z0-9]+(-[a-z0-9]+)*', 'id' => 'f-slug-en',
      'err' => $errors['slug_en'] ?? null, 'hint' => 'Apare ca ' . $enPrefix . '… Dacă lași câmpul gol, adresa se formează din titlul în engleză.']) ?>
    <?php elseif (!$system): ?>
    <?= $fld('slug', 'Adresa paginii', (string) $row['slug'], ['required' => true, 'max' => 160, 'pattern' => '[a-z0-9]+(-[a-z0-9]+)*', 'id' => 'f-slug',
      'err' => $errors['slug'] ?? null, 'hint' => 'Apare ca ' . Pages::prefix($row['type']) . '… Dacă o schimbi la o pagină publicată, adresa veche va redirecționa automat.']) ?>
    <?php endif; ?>
  </section>

  <?php if ($meta): ?>
  <section class="adm-card">
    <h2><?= $row['type'] === 'course' ? 'Detaliile programului' : 'Detalii' ?></h2>
    <?php foreach ($meta as $k => [$label, $kind, $hint]):
      $v = $c['meta'][$k] ?? '';
      $v = is_array($v) ? implode("\n", $v) : (string) $v; ?>
      <?= $fld('c[meta][' . $k . ']', $label, $v, ['kind' => $kind === 'text' ? 'text' : 'textarea', 'rows' => $kind === 'list' ? 6 : 3,
        'max' => $kind === 'list' ? 3000 : 1000, 'hint' => $hint ?: null, 'id' => 'f-meta-' . $k]) ?>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <section class="adm-card" id="blocuri">
    <div class="cnt-blocks-head"><h2>Conținutul paginii</h2><span class="muted small"><?= $n ?> <?= $n === 1 ? 'bloc' : 'blocuri' ?></span></div>
    <?php if (!$blocks): ?><div class="empty"><strong>Pagina nu are încă blocuri de conținut.</strong>Adaugă unul de mai jos.</div><?php endif; ?>
    <ol class="cnt-blocks" data-blocks>
    <?php foreach ($blocks as $i => $b): $p = 'c[blocks][' . $i . ']'; $bid = 'b' . $i; ?>
      <li class="cnt-block cnt-block--<?= e($b['type']) ?>" id="bloc-<?= $i ?>" data-block>
        <fieldset>
          <legend><span class="cnt-num" data-num><?= $i + 1 ?></span> <?= e($blockTypes[$b['type']] ?? $b['type']) ?></legend>
          <input type="hidden" name="<?= e($p) ?>[type]" value="<?= e($b['type']) ?>">
          <div class="cnt-block-tools">
            <label class="cnt-pos"><span>Poziție</span><input type="number" name="<?= e($p) ?>[pos]" value="<?= $i + 1 ?>" min="1" max="99" data-pos></label>
            <?= $opBtn('up:' . $i, 'Mută sus', 'adm-btn--ghost', ' data-move="up"' . ($i === 0 ? ' disabled' : '')) ?>
            <?= $opBtn('down:' . $i, 'Mută jos', 'adm-btn--ghost', ' data-move="down"' . ($i === $n - 1 ? ' disabled' : '')) ?>
            <?= $opBtn('del:' . $i, 'Șterge blocul', 'adm-btn--danger', ' data-confirm="Blocul și textul lui vor fi eliminate din ciornă."') ?>
          </div>
          <?php switch ($b['type']):
            case 'section': ?>
              <div class="form-grid">
                <?= $fld($p . '[kicker]', 'Etichetă mică', (string) ($b['kicker'] ?? ''), ['max' => 120, 'id' => 'f-' . $bid . '-kicker']) ?>
                <?= $fld($p . '[heading]', 'Subtitlu', (string) ($b['heading'] ?? ''), ['max' => 200, 'id' => 'f-' . $bid . '-heading']) ?>
              </div>
              <?= $fld($p . '[html]', 'Text', (string) ($b['html'] ?? ''), ['kind' => 'textarea', 'rows' => 9, 'max' => 60000, 'rte' => true, 'noopt' => true,
                'id' => 'f-' . $bid . '-html', 'hint' => 'Etichete permise: <p>, <h3>, <strong>, <em>, <ul>/<ol>/<li>, <a href>, <blockquote>, <table>, <img>. Restul este eliminat automat la salvare.']) ?>
            <?php break;
            case 'steps': $items = $b['items'] ?? []; ?>
              <?= $fld($p . '[heading]', 'Titlul secțiunii', (string) ($b['heading'] ?? ''), ['max' => 200, 'id' => 'f-' . $bid . '-heading']) ?>
              <ol class="cnt-items">
              <?php foreach ($items as $j => $it): $q = $p . '[items][' . $j . ']'; ?>
                <li class="cnt-item">
                  <div class="form-grid">
                    <?= $fld($q . '[title]', 'Pasul ' . ($j + 1), (string) $it['title'], ['max' => 160, 'noopt' => true, 'id' => 'f-' . $bid . '-i' . $j . '-t',
                      'hint' => 'Lasă titlul gol ca să elimini pasul.']) ?>
                    <?= $fld($q . '[en]', 'Denumirea în engleză', (string) ($it['en'] ?? ''), ['max' => 60, 'id' => 'f-' . $bid . '-i' . $j . '-e', 'hint' => 'Opțional, ex.: Understand.']) ?>
                    <?= $fld($q . '[deliverable]', 'Ce rezultă (livrabil)', (string) ($it['deliverable'] ?? ''), ['max' => 300, 'id' => 'f-' . $bid . '-i' . $j . '-d']) ?>
                    <?= $fld($q . '[text]', 'Descriere', (string) ($it['text'] ?? ''), ['kind' => 'textarea', 'rows' => 2, 'max' => 800, 'class' => 'span-2', 'id' => 'f-' . $bid . '-i' . $j . '-x']) ?>
                  </div>
                  <?= $opBtn('delitem:' . $i . ':' . $j, 'Elimină pasul', 'adm-btn--danger') ?>
                </li>
              <?php endforeach; ?>
              </ol>
              <?= $opBtn('additem:' . $i, 'Adaugă un pas') ?>
            <?php break;
            case 'cta': ?>
              <div class="form-grid">
                <?= $fld($p . '[heading]', 'Titlu', (string) ($b['heading'] ?? ''), ['max' => 200, 'id' => 'f-' . $bid . '-heading', 'noopt' => true]) ?>
                <?= $fld($p . '[label]', 'Textul butonului', (string) ($b['label'] ?? ''), ['max' => 80, 'id' => 'f-' . $bid . '-label', 'hint' => 'Implicit: „Discută cu noi”.']) ?>
                <?= $fld($p . '[text]', 'Text', (string) ($b['text'] ?? ''), ['kind' => 'textarea', 'rows' => 2, 'max' => 600, 'class' => 'span-2', 'id' => 'f-' . $bid . '-text']) ?>
                <?= $fld($p . '[url]', 'Legătura butonului', (string) ($b['url'] ?? '/contact'), ['max' => 255, 'id' => 'f-' . $bid . '-url', 'noopt' => true,
                  'hint' => 'O pagină din site (ex.: /contact, /solicita-oferta) sau o adresă https://.']) ?>
              </div>
            <?php break;
            default: ?>
              <?= $fld($p . '[heading]', 'Titlul secțiunii', (string) ($b['heading'] ?? ''), ['max' => 200, 'id' => 'f-' . $bid . '-heading']) ?>
              <p class="hint"><?= $b['type'] === 'tool_sheet' ? 'Afișează exemplul completat al fișei de urmărire a ofertelor.' : 'Afișează îndemnul către Radar, cu textul standard.' ?></p>
          <?php endswitch; ?>
        </fieldset>
      </li>
    <?php endforeach; ?>
    </ol>
    <div class="cnt-addblock">
      <span class="lbl">Adaugă un bloc</span>
      <div class="btn-row">
        <?php foreach ($blockTypes as $t => $l): ?><?= $opBtn('add:' . $t, '+ ' . e($l)) ?><?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="adm-card">
    <h2>Căutare și distribuire</h2>
    <?= $fld('c[seo_title]', 'Titlu pentru motoarele de căutare', (string) $c['seo_title'], ['max' => 120, 'counter' => 60, 'id' => 'f-seo-title',
      'hint' => 'Dacă îl lași gol, se folosește titlul paginii. Ideal sub 60 de caractere.']) ?>
    <?= $fld('c[seo_description]', 'Descriere pentru motoarele de căutare', (string) $c['seo_description'], ['kind' => 'textarea', 'rows' => 2, 'max' => 300,
      'counter' => 155, 'id' => 'f-seo_description', 'err' => $errors['seo_description'] ?? null,
      'hint' => 'Una sau două propoziții care spun concret ce găsește cititorul. Ideal 120–155 de caractere.']) ?>
    <div class="field"><label for="f-og">Imagine la distribuirea pe rețele <span class="muted">(opțional)</span></label>
      <select id="f-og" name="c[og_media_id]" aria-describedby="f-og-hint">
        <option value="0">Imaginea implicită a site-ului</option>
        <?php foreach ($media as $m): ?><option value="<?= (int) $m['id'] ?>"<?= (int) ($c['og_media_id'] ?? 0) === (int) $m['id'] ? ' selected' : '' ?>><?= e(($m['alt'] ?: $m['original_name']) . ($m['width'] ? ' · ' . $m['width'] . ' px' : '')) ?></option><?php endforeach; ?>
      </select>
      <p class="hint" id="f-og-hint">Recomandat: minimum 1200 px lățime. Imaginile se încarcă din <a href="<?= e(url('/admin/media')) ?>">Imagini și logo</a>.</p></div>
    <?php if ($isEn): ?><input type="hidden" name="noindex" value="<?= (int) $row['noindex'] ? '1' : '' ?>"><?php else: ?>
    <?= Form::check('noindex', 'Nu afișa această pagină în rezultatele motoarelor de căutare (noindex)', (int) $row['noindex'] === 1) ?>
    <?php endif; ?>
  </section>

  <?php if ($isEn): ?>
  <section class="adm-card">
    <h2>Verificarea traducerii</h2>
    <?= Form::check('reviewed', 'Traducerea a fost verificată', $hasEn && !$enReview) ?>
    <p class="hint">Cât timp nu e bifată, pagina apare în lista „Traduceri de verificat” din panou. Pe site se afișează oricum, după publicare.</p>
  </section>
  <?php endif; ?>

  <?php if ($row['type'] === 'legal' && !$isEn): ?>
  <section class="adm-card">
    <h2>Validare juridică</h2>
    <?php if ($isAdmin): ?>
      <?= Form::check('validated', 'Textul a fost verificat de un specialist (avocat sau consultant GDPR)', (int) $row['validated'] === 1) ?>
      <p class="hint">Până la bifare, pagina afișează mențiunea că textul este în curs de validare.</p>
    <?php else: ?>
      <p><?= (int) $row['validated'] ? '<span class="chip chip--ok">Validată</span>' : '<span class="chip chip--err">Nevalidată</span>' ?> <span class="muted small">Doar un administrator poate marca pagina ca validată.</span></p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <div class="sticky-actions">
    <span class="muted small cnt-savehint">Ultima salvare: <?= e(fmt_dt($row['updated_at'])) ?></span>
    <button class="adm-btn adm-btn--ghost" type="submit" name="do" value="save">Salvează ciorna</button>
    <button class="adm-btn adm-btn--gold" type="submit" name="do" value="publish"><?= $row['status'] === 'published' ? 'Publică modificările' : 'Publică' ?></button>
  </div>
</form>

<aside class="cnt-side">
  <section class="adm-card">
    <h2>Stare</h2>
    <p>
      <?php if ($row['status'] === 'published'): ?><span class="chip chip--ok">Publicată</span><?php else: ?><span class="chip">Ciornă, nu apare pe site</span><?php endif; ?>
      <?php if ($changed): ?><span class="chip chip--warn">Modificări nepublicate</span><?php endif; ?>
    </p>
    <dl class="dl small">
      <?php if ($row['published_at']): ?><dt>Publicată prima dată</dt><dd><?= e(fmt_dt($row['published_at'])) ?></dd><?php endif; ?>
      <dt>Ultima modificare</dt><dd><?= e(fmt_dt($row['updated_at'])) ?></dd>
    </dl>
    <div class="cnt-side-actions">
      <button class="adm-btn adm-btn--gold" type="submit" form="page-form" name="do" value="publish"><?= $row['status'] === 'published' ? 'Publică modificările' : 'Publică' ?></button>
      <button class="adm-btn adm-btn--ghost" type="submit" form="page-form" name="do" value="save">Salvează ciorna</button>
      <?php if ($changed): ?>
        <form method="post"><?= csrf_field() ?><button class="adm-btn adm-btn--ghost" type="submit" name="do" value="discard" data-confirm="Ciorna revine la versiunea publicată. Modificările nepublicate se pierd (rămân în istoricul reviziilor).">Anulează modificările nepublicate</button></form>
      <?php endif; ?>
      <?php if ($row['status'] === 'published' && !$system): ?>
        <form method="post"><?= csrf_field() ?><button class="adm-btn adm-btn--danger" type="submit" name="do" value="unpublish" data-confirm="Pagina nu va mai fi vizibilă pe site. O poți publica din nou oricând.">Retrage de pe site</button></form>
      <?php endif; ?>
      <?php if ($isEn && $hasEn): ?>
        <form method="post"><?= csrf_field() ?><button class="adm-btn adm-btn--danger" type="submit" name="do" value="delete_en" data-confirm="Textul în engleză al paginii se șterge din ciornă. După publicare, pagina nu mai apare pe varianta în engleză a site-ului.">Șterge versiunea în engleză</button></form>
      <?php endif; ?>
      <?php if (!$system && !$isEn): ?>
        <form method="post"><?= csrf_field() ?><button class="adm-btn adm-btn--danger" type="submit" name="do" value="delete" data-confirm="Pagina și toate reviziile ei vor fi șterse definitiv.">Șterge pagina</button></form>
      <?php elseif ($system): ?>
        <p class="hint">Pagină de sistem: adresa este fixă, iar pagina nu poate fi retrasă sau ștearsă.</p>
      <?php endif; ?>
    </div>
  </section>
  <section class="adm-card">
    <h2>Istoric</h2>
    <?php if (!$revisions): ?><p class="muted small">Nicio revizie salvată încă.</p><?php else: ?>
    <ol class="timeline cnt-revs">
      <?php foreach ($revisions as $k => $rv): ?>
        <li class="<?= $rv['action'] === 'publish' ? '' : 'sys' ?>">
          <time><?= e(fmt_dt($rv['created_at'])) ?></time>
          <?= e($revLabels[$rv['action']] ?? $rv['action']) ?><?= $rv['name'] ? ' · ' . e($rv['name']) : '' ?>
          <?php if ($k > 0): ?>
            <form method="post" class="cnt-inline"><?= csrf_field() ?><input type="hidden" name="rev" value="<?= (int) $rv['id'] ?>">
              <button class="adm-btn adm-btn--ghost adm-btn--small" type="submit" name="do" value="restore" data-confirm="Conținutul acestei revizii înlocuiește ciorna curentă (ciorna actuală rămâne în istoric).">Restaurează</button></form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
</aside>
</div>
