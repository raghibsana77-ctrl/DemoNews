<?php

declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(string $action, string $entityType = '', ?int $entityId = null, array $meta = []): void
    {
        try {
            $user = Auth::user();
            $stmt = Database::pdo()->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, meta, ip_hash, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $user['id'] ?? null,
                mb_substr($action, 0, 100),
                mb_substr($entityType, 0, 50),
                $entityId,
                $meta === [] ? '' : json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                Security::hashIp(),
                now(),
            ]);
        } catch (\Throwable) {
            // Audit logging must never break the request.
        }
    }
}
