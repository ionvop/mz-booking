<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * List recorded admin and staff actions, newest first.
     */
    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        Gate::forUser($actor)->authorize('viewAny', AuditLog::class);

        $filters = $request->validate([
            'action' => ['nullable', Rule::enum(AuditAction::class)],
            'actor' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        /** @var AuditAction|null $action */
        $action = isset($filters['action']) ? AuditAction::from($filters['action']) : null;
        /** @var int|null $actorId */
        $actorId = $filters['actor'] ?? null;
        /** @var string|null $from */
        $from = $filters['from'] ?? null;
        /** @var string|null $to */
        $to = $filters['to'] ?? null;

        $logs = AuditLog::query()
            ->with('actor:id,username,full_name,role')
            ->when($action !== null, fn ($query) => $query->forAction($action))
            ->when($actorId !== null, fn ($query) => $query->forActor($actorId))
            ->when($from !== null || $to !== null, fn ($query) => $query->forDateRange($from, $to))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'audit_page')
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action->value,
                'action_label' => $log->action->label(),
                'actor' => $log->actor === null ? null : [
                    'id' => $log->actor->id,
                    'username' => $log->actor->username,
                    'full_name' => $log->actor->full_name,
                    'role' => $log->actor->role->value,
                ],
                'actor_name' => $log->actor_name,
                'subject_type' => $log->subject_type === null ? null : class_basename($log->subject_type),
                'subject_id' => $log->subject_id,
                'before' => $log->before,
                'after' => $log->after,
                'reason' => $log->reason,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'created_at' => $log->created_at?->toISOString(),
            ]);

        $actions = array_map(fn (AuditAction $item): array => [
            'value' => $item->value,
            'label' => $item->label(),
        ], AuditAction::cases());

        $actors = User::query()
            ->whereIn('role', [UserRole::Staff->value, UserRole::Admin->value])
            ->orderBy('username')
            ->get(['id', 'username', 'full_name'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'username' => $user->username,
                'full_name' => $user->full_name,
            ])
            ->all();

        return Inertia::render('admin/AuditLog/Index', [
            'logs' => $logs,
            'actions' => $actions,
            'actors' => $actors,
            'filters' => [
                'action' => $action === null ? '' : $action->value,
                'actor' => $actorId === null ? '' : (string) $actorId,
                'from' => $from ?? '',
                'to' => $to ?? '',
            ],
        ]);
    }
}
