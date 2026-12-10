<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's authentication screen.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        if (! $this->isConfigured()) {
            return $this->configurationError();
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the OAuth callback from Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return $this->configurationError();
        }

        try {
            /** @var SocialiteUser $socialiteUser */
            $socialiteUser = Socialite::driver('google')->user();

            $email = $socialiteUser->getEmail();

            if ($email === null || $email === '' || ! $this->hasVerifiedEmail($socialiteUser)) {
                Log::warning('Google sign-in rejected because the email is missing or unverified.');

                return redirect()->route('login.show')
                    ->withErrors(['google' => 'Your Google email address is not verified. Please use a verified Google account.']);
            }

            $user = User::query()->where('email', $email)->first();

            $avatarPath = $user?->avatar_path === null
                ? $this->importAvatar($socialiteUser->getAvatar())
                : null;

            if ($user instanceof User) {
                $this->linkExistingUser($user, $socialiteUser, $avatarPath);
            } else {
                $user = $this->createUser($socialiteUser, $email, $avatarPath);
            }

            Auth::login($user);

            $request->session()->regenerate();

            return redirect()->intended(route('bookings.create'));
        } catch (Throwable $exception) {
            Log::warning('Google sign-in failed.', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('login.show')
                ->withErrors(['google' => 'Google sign-in could not be completed. Please try again.']);
        }
    }

    /**
     * Determine whether the Google OAuth credentials are configured.
     */
    private function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    /**
     * Redirect to login with a message explaining that Google sign-in is disabled.
     */
    private function configurationError(): RedirectResponse
    {
        return redirect()->route('login.show')
            ->withErrors(['google' => 'Google sign-in is not configured. Please use your username and password.']);
    }

    /**
     * Determine whether Google reports the email address as verified.
     */
    private function hasVerifiedEmail(SocialiteUser $socialiteUser): bool
    {
        $raw = $socialiteUser->getRaw();

        $verified = Arr::get($raw, 'email_verified', Arr::get($raw, 'verified_email'));

        return filter_var($verified, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Link an existing account by verified email, filling in missing profile data.
     */
    private function linkExistingUser(User $user, SocialiteUser $socialiteUser, ?string $avatarPath): void
    {
        $updates = [];

        if (($user->full_name === null || $user->full_name === '') && $socialiteUser->getName() !== null) {
            $updates['full_name'] = $socialiteUser->getName();
        }

        if ($user->email_verified_at === null) {
            $updates['email_verified_at'] = now();
        }

        if ($avatarPath !== null) {
            $updates['avatar_path'] = $avatarPath;
        }

        if ($updates !== []) {
            $user->update($updates);
        }
    }

    /**
     * Create a new account for a first-time Google user.
     */
    private function createUser(SocialiteUser $socialiteUser, string $email, ?string $avatarPath): User
    {
        return User::query()->create([
            'username' => $this->deriveUsername($socialiteUser),
            'full_name' => $socialiteUser->getName(),
            'email' => $email,
            'avatar_path' => $avatarPath,
            'role' => UserRole::Member,
            'email_verified_at' => now(),
            'password' => null,
        ]);
    }

    /**
     * Derive a unique username from the Google profile, appending a suffix on collision.
     */
    private function deriveUsername(SocialiteUser $socialiteUser): string
    {
        $raw = $socialiteUser->getRaw();

        $source = Arr::get($raw, 'given_name')
            ?? $socialiteUser->getNickname()
            ?? $socialiteUser->getName()
            ?? 'member';

        $base = Str::lower(trim((string) $source));
        $base = (string) preg_replace('/\s+/', '-', $base);
        $base = (string) preg_replace('/[^a-z0-9._-]+/', '-', $base);
        $base = trim($base, '-._');

        if ($base === '') {
            $base = 'member';
        }

        $candidate = $base;
        $suffix = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = $base.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Import a Google avatar subject to the same constraints as manual uploads.
     */
    private function importAvatar(?string $url): ?string
    {
        if ($url === null || $url === '' || ! $this->isGoogleAvatarUrl($url)) {
            return null;
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'google-avatar-');

        if ($tempPath === false) {
            Log::warning('Google sign-in could not create a temporary avatar file.');

            return null;
        }

        try {
            $response = Http::timeout(10)->get($url);

            if (! $response->successful()) {
                Log::warning('Google avatar download failed.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            if (file_put_contents($tempPath, $response->body()) === false) {
                Log::warning('Google sign-in could not write the downloaded avatar.');

                return null;
            }

            $avatar = new UploadedFile($tempPath, 'avatar', null, null, true);

            $validator = Validator::make(
                ['avatar' => $avatar],
                ['avatar' => ['file', 'mimes:jpg,jpeg,png', 'max:2048']]
            );

            if ($validator->fails()) {
                Log::warning('Google avatar failed validation.', [
                    'errors' => $validator->errors()->all(),
                ]);

                return null;
            }

            $path = Storage::disk('local')->putFile('avatars', $avatar);

            if ($path === false) {
                Log::warning('Google sign-in could not store the downloaded avatar.');

                return null;
            }

            return $path;
        } catch (Throwable $exception) {
            Log::warning('Google avatar import failed.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        } finally {
            if (is_file($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    /**
     * Determine whether the URL points to a Google user-content host.
     */
    private function isGoogleAvatarUrl(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        if (strtolower($parts['scheme']) !== 'https') {
            return false;
        }

        $host = strtolower($parts['host']);

        return $host === 'googleusercontent.com' || str_ends_with($host, '.googleusercontent.com');
    }
}
