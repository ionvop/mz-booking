<?php

namespace App\Http\Controllers\Profile;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateNotificationPreferenceRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Show the authenticated user's profile and booking summary.
     */
    public function show(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $bookings = Booking::query()->where('user_id', $user->id);

        $confirmed = (clone $bookings)
            ->where('status', BookingStatus::Confirmed)
            ->count();

        $recentBookings = (clone $bookings)
            ->with('slots')
            ->orderByDesc('booking_date')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'sport' => $booking->sport->value,
                'booking_date' => $booking->booking_date->toDateString(),
                'status' => $booking->status->value,
                'amount' => (float) $booking->amount,
                'slots' => $booking->slots->map(fn ($slot): array => [
                    'court' => $slot->court,
                    'time' => $slot->time,
                ])->all(),
            ])
            ->all();

        return Inertia::render('profile/Show', [
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->avatar_path
                    ? route('media.avatar', $user)
                    : null,
                'has_password' => $user->password !== null,
                'role' => $user->role->value,
                'notifications_enabled' => $user->notifications_enabled,
                'created_at' => $user->created_at?->toISOString(),
            ],
            'statistics' => [
                'total_bookings' => (clone $bookings)->count(),
                'confirmed_bookings' => $confirmed,
                'total_spend' => (float) (clone $bookings)
                    ->where('status', BookingStatus::Confirmed)
                    ->sum('amount'),
            ],
            'recent_bookings' => $recentBookings,
        ]);
    }

    /**
     * Update the authenticated user's profile details and avatar.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->update(Arr::only($request->validated(), ['full_name', 'email', 'phone']));

        $avatar = $request->file('avatar');

        if ($avatar !== null) {
            $path = Storage::disk('local')->putFile('avatars', $avatar);

            abort_if($path === false, 500, 'The avatar could not be stored.');

            $previousPath = $user->avatar_path;

            $user->update(['avatar_path' => $path]);

            if ($previousPath !== null && $this->isStoredAvatarPath($previousPath)) {
                Storage::disk('local')->delete($previousPath);
            }
        }

        return back()->with('profile.updated', 'Profile updated successfully.');
    }

    /**
     * Update the authenticated user's booking notification preference.
     */
    public function updateNotifications(UpdateNotificationPreferenceRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->update([
            'notifications_enabled' => $request->boolean('notifications_enabled'),
        ]);

        return back()->with('profile.notifications.updated', 'Notification preference updated successfully.');
    }

    /**
     * Stream an avatar to its owner or a staff/admin user.
     */
    public function avatar(Request $request, User $user): StreamedResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();

        abort_unless($viewer->can('viewAvatar', $user), 403);

        $path = $user->avatar_path;

        abort_unless(
            $path !== null && $this->isStoredAvatarPath($path) && Storage::disk('local')->exists($path),
            404
        );

        return Storage::disk('local')->response($path);
    }

    /**
     * Determine whether a path is one of our own stored avatar paths.
     */
    private function isStoredAvatarPath(string $path): bool
    {
        return str_starts_with($path, 'avatars/')
            && ! str_contains($path, '..')
            && ! str_contains($path, "\0");
    }
}
