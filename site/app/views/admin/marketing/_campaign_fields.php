<?php defined('RADIANT') || exit; use Radiant\Form;
/** Câmpurile comune ale campaniei: $values, $errors, $lists, $segments, $count */
$aud = $values['audience'] ?? [];
$selL = array_map('intval', (array) ($aud['lists'] ?? []));
$selS = array_map('intval', (array) ($aud['segments'] ?? []));
?>
<div class="adm-grid adm-grid--side">
  <section class="adm-card">
    <h2>Mesaj</h2>
    <div class="form-grid">
      <?= Form::input('name', 'Nume intern', $values, $errors, ['required' => true, 'maxlength' => 160, 'hint' => 'Doar pentru tine; destinatarii nu îl văd.']) ?>
      <?= Form::input('subject', 'Subiect', $values, $errors, ['required' => true, 'maxlength' => 190]) ?>
      <div class="span-2"><?= Form::input('preheader', 'Text de previzualizare', $values, $errors, ['maxlength' => 190, 'hint' => 'Apare lângă subiect în căsuța de e-mail.']) ?></div>
    </div>
    <?= str_replace('<textarea ', '<textarea class="code" ', Form::textarea('body_html', 'Conținut (HTML simplu)', $values, $errors, ['required' => true, 'rows' => 16, 'maxlength' => 100000,
        'hint' => 'Variabile: {{prenume}}, {{companie}}. Antetul, subsolul cu datele firmei și linkul de dezabonare se adaugă automat.'])) ?>
  </section>
  <aside>
    <section class="adm-card">
      <h2>Destinatari</h2>
      <fieldset><legend>Liste</legend>
        <?php if (!$lists): ?><p class="small muted">Nicio listă.</p><?php endif; ?>
        <?php foreach ($lists as $l): ?><label class="check" for="aud-l<?= (int) $l['id'] ?>"><input type="checkbox" id="aud-l<?= (int) $l['id'] ?>" name="lists[]" value="<?= (int) $l['id'] ?>"<?= in_array((int) $l['id'], $selL, true) ? ' checked' : '' ?>><span><?= e($l['name']) ?></span></label><?php endforeach; ?>
      </fieldset>
      <fieldset><legend>Segmente</legend>
        <?php if (!$segments): ?><p class="small muted">Niciun segment.</p><?php endif; ?>
        <?php foreach ($segments as $s): ?><label class="check" for="aud-s<?= (int) $s['id'] ?>"><input type="checkbox" id="aud-s<?= (int) $s['id'] ?>" name="segments[]" value="<?= (int) $s['id'] ?>"<?= in_array((int) $s['id'], $selS, true) ? ' checked' : '' ?>><span><?= e($s['name']) ?></span></label><?php endforeach; ?>
      </fieldset>
      <label class="check" for="aud-all"><input type="checkbox" id="aud-all" name="all_subscribers" value="1"<?= !empty($aud['all_subscribers']) ? ' checked' : '' ?>><span>Toți abonații confirmați</span></label>
      <div class="count-card adm-card--dark" aria-live="polite">
        <p class="small">Destinatari eligibili acum</p>
        <p class="big-count" data-aud-count><?= (int) $count ?></p>
        <p class="small">Doar persoanele cu abonare confirmată, fără dezabonare. Lista se recalculează la trimitere.</p>
      </div>
    </section>
  </aside>
</div>
