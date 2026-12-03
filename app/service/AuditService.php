<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

final class AuditService
{
    public static function record(?int $userId, string $action, string $entity, ?int $entityId = null, array $details = []): void
    {
        Db::name('audit_logs')->insert([
            'user_id' => $userId, 'action' => $action, 'entity' => $entity, 'entity_id' => $entityId,
            'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
