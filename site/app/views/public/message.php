<?php defined('RADIANT') || exit; ?>
<section class="section theme-dark error-page">
  <div class="wrap wrap--narrow">
    <h1><?= e(t($title)) ?></h1>
    <p class="lead"><?= e(t($text)) ?></p>
    <?php if (!empty($form)): ?>
      <form method="post" action="<?= e($form['action']) ?>">
        <button class="btn btn--gold" type="submit"><?= e(t($form['label'])) ?></button>
      </form>
    <?php endif; ?>
    <?php if (!empty($link)): ?><p><a class="btn btn--ghost" href="<?= e(url($link[0])) ?>"><?= e(t($link[1])) ?></a></p><?php endif; ?>
  </div>
</section>
