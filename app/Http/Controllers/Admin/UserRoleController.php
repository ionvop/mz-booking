<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserRoleController extends Controller
{
    public function __construct(public AuditService $audit) {}

    /**
     * Change a user's role (FR-17, BR-15).
     *
     * UserPolicy::changeRole is the single source of truth for both the
     * admin-only check and the last-admin guard rail. A denial is surfaced as
     * a field error so the admin UI can display it next to the role selector.
     */
    public function update(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $newRole = UserRole::from($request->string('role')->toString());

        if (! Gate::forUser($actor)->allows('changeRole', [$user, $newRole])) {
            throw ValidationException::withMessages([
                'role' => 'The last admin cannot be demoted.',
            ]);
        }

        $before = ['role' => $user->role->value];
        $user->update(['role' => $newRole]);

        $this->audit->record(
            AuditAction::UserRoleChanged,
            $actor,
            $user,
            before: $before,
            after: ['role' => $newRole->value],
        );

        return back()->with('user.role_updated', 'The user role has been updated.');
    }
}
