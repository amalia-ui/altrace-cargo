<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public static function log(
        ?User $actor,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $old = null,
        ?array $new = null,
        ?string $description = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $actor?->id,
            'user_email' => $actor?->email,
            'action' => strtoupper($action),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'user_agent' => Request::userAgent() ?? 'System',
            'description' => $description ?? "{$action} on {$entityType} #{$entityId}",
            'created_at' => now(),
        ]);
    }
}
