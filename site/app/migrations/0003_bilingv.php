<?php
/**
 * v1.1.0 — site bilingv (română / engleză) și mod de mentenanță.
 *  - pages.slug_en: adresa paginii sub /en/;
 *  - contacts.lang: limba în care i se scrie contactului (e-mailuri de confirmare, raportul Radarului);
 *  - conținutul: traducerile în engleză și, pentru site-urile instalate înainte de structura nouă,
 *    paginile și prima pagină noi (vezi Radiant\Upgrade). Conținutul editat în administrare nu se suprascrie.
 * Idempotentă: poate rula de mai multe ori fără efect secundar.
 */
defined('RADIANT') || exit;

return static function (Radiant\Db $db): void {
    $col = static fn(string $table, string $name): bool => (bool) (int) $db->value(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c',
        ['t' => $db->table($table), 'c' => $name]
    );
    if (!$col('pages', 'slug_en')) {
        $db->pdo->exec('ALTER TABLE `' . $db->table('pages') . '` ADD COLUMN slug_en VARCHAR(160) NULL AFTER slug, ADD UNIQUE KEY type_slug_en (type, slug_en)');
    }
    if (!$col('contacts', 'lang')) {
        $db->pdo->exec('ALTER TABLE `' . $db->table('contacts') . "` ADD COLUMN lang VARCHAR(2) NOT NULL DEFAULT 'ro' AFTER interests");
    }
    (new Radiant\Upgrade($db))->toV110();
};
