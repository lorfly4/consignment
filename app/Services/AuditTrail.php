<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditTrail
{
    public function record(string $action, Model $entity, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->getKey(),
            'before_data' => $before,
            'after_data' => $after,
            'reason' => $reason,
        ]);
    }
}
