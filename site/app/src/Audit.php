<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Security\Auth;

/**
 * Jurnal de audit pentru operațiuni sensibile. Nu conține parole, tokenuri sau valori financiare.
 */
final class Audit
{
    public static function log(string $action, string $entity = '', ?string $entityId = null, array $details = [], ?int $userId = -1): void
    {
        try {
            $uid = $userId === -1 ? Auth::id() : $userId;
            App::instance()->db()->insert('audit_log', [
                'user_id' => $uid,
                'action' => mb_substr($action, 0, 60),
                'entity' => mb_substr($entity, 0, 40),
                'entity_id' => $entityId,
                'details' => $details ? json_enc(Logger::scrub($details)) : null,
                'ip' => ip_masked(client_ip()),
                'created_at' => now_utc(),
            ]);
        } catch (\Throwable $e) {
            App::instance()->log('error', 'Audit indisponibil: ' . $e->getMessage());
        }
    }
}
