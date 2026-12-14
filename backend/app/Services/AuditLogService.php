<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\AuditLogRepository;

class AuditLogService
{
    public function __construct(private readonly AuditLogRepository $auditLogs)
    {
    }

    public function record(
        ?User $user,
        string $operation,
        string $entityType,
        ?int $entityId,
        ?array $previousState,
        ?array $newState,
        ?string $justification = null,
    ): void {
        $this->auditLogs->create([
            'user_id' => $user?->id,
            'operation' => $operation,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'previous_state' => $previousState,
            'new_state' => $newState,
            'justification' => $justification,
            'occurred_at' => now(),
        ]);
    }
}
