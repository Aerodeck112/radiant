<?php
/**
 * v1.2.0 — Business Lab: Maturity Assessment, Business Simulators și Business Benchmark devin disponibile.
 * Nu schimbă structura bazei de date. Cardurile instrumentelor primesc adresele (vezi Radiant\Upgrade::toV120);
 * textele editate în administrare nu se suprascriu. Idempotentă.
 */
defined('RADIANT') || exit;

return static function (Radiant\Db $db): void {
    (new Radiant\Upgrade($db))->toV120();
};
