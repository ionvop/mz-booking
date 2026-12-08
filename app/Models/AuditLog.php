<?php

namespace App\Models;

use App\Enums\AuditAction;
use Carbon\Carbon;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $actor_id
 * @property string|null $actor_name
 * @property AuditAction $action
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string|null $reason
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $actor
 */
#[Fillable(['actor_id', 'actor_name', 'action', 'subject_type', 'subject_id', 'before', 'after', 'reason', 'ip_address', 'user_agent'])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'before' => 'array',
            'after' => 'array',
        ];
    }

    /**
     * Get the staff member who performed the action.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Restrict the query to a single action type.
     *
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    #[Scope]
    protected function forAction(Builder $query, AuditAction $action): Builder
    {
        return $query->where('action', $action->value);
    }

    /**
     * Restrict the query to a single actor.
     *
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    #[Scope]
    protected function forActor(Builder $query, int $actorId): Builder
    {
        return $query->where('actor_id', $actorId);
    }

    /**
     * Restrict the query to an inclusive date range.
     *
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    #[Scope]
    protected function forDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from !== null, fn (Builder $builder): Builder => $builder->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $builder): Builder => $builder->whereDate('created_at', '<=', $to));
    }
}
