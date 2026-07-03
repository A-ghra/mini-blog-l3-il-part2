<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class ActivityLogService
{
    public function log(
        string $action,
        string $message,
        ?User $user = null,
        string $level = 'info',
        ?string $modelType = null,
        ?int $modelId = null,
        array $context = []
    ): ActivityLog {
        $log = ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'level' => $level,
            'message' => $message,
            'context' => $context,
        ]);

        match ($level) {
            'warning' => Log::warning($message, $context),
            'error' => Log::error($message, $context),
            default => Log::info($message, $context),
        };

        return $log;
    }
}
