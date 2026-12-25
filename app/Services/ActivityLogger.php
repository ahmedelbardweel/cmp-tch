<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogger
{
    public static function log(
        string $category,
        string $action,
        string $description,
        ?User $actor = null,
        ?Model $target = null,
        array $metadata = [],
        ?Request $request = null,
    ): ActivityLog {
        $req = $request ?? request();

        $log = ActivityLog::create([
            'actor_id' => $actor?->id,
            'category' => $category,
            'action' => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'description' => $description,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);

        EmailNotificationService::notifyForActivity($log, $actor, $target, $metadata);

        return $log;
    }
}
