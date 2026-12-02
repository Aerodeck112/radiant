<?php
/** TEST: migrație care eșuează intenționat după ce creează un tabel — verifică restaurarea automată. */
defined('RADIANT') || exit;
return static function (Radiant\Db $db): void {
    $db->pdo->exec($db->sql('CREATE TABLE IF NOT EXISTS {p}test_rollback (id INT PRIMARY KEY)'));
    throw new RuntimeException('Eroare simulată în migrația de test');
};
