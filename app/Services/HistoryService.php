<?php

namespace App\Services;

use App\Models\History;
use App\Models\User;

class HistoryService
{
    public function record(
        User $user,
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $metadata = null
    ): History {
        return History::create([
            'user_id' => $user->id,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
