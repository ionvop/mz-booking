<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    /**
     * Record an admin or staff action.
     *
     * The write is deliberately synchronous: an audit record is a compliance
     * artefact, so callers run it inside the same transaction as the change
     * it describes. A failure must roll back the business change too.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        AuditAction $action,
        ?User $actor,
        ?Model $subject,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): AuditLog {
        $request = request();

        return AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor === null ? null : ($actor->full_name ?? $actor->username),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
