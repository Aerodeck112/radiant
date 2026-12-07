<?php
/**
 * v1.0.1 — index pentru rapoartele pe perioade (solicitări după dată) și setarea implicită pentru backupuri.
 * Idempotentă: poate rula de mai multe ori fără efect secundar.
 */
defined('RADIANT') || exit;

return static function (Radiant\Db $db): void {
    $t = $db->table('requests');
    $has = $db->value("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND INDEX_NAME = 'idx_created'", ['t' => $t]);
    if (!(int) $has) {
        $db->pdo->exec('ALTER TABLE `' . $t . '` ADD INDEX idx_created (created_at)');
    }
    $exists = $db->value("SELECT COUNT(*) FROM {p}settings WHERE name = 'updates'");
    if (!(int) $exists) {
        $db->insert('settings', ['name' => 'updates', 'value' => json_encode(['keep_backups' => 3]), 'updated_at' => gmdate('Y-m-d H:i:s')]);
    }
};
