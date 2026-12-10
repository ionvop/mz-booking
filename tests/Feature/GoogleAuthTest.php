<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config()->set('services.google.client_id', 'test-client-id');
    config()->set('services.google.client_secret', 'test-client-secret');
    config()->set('services.google.redirect', 'http://localhost/auth/google/callback');

    Http::preventStrayRequests();
});

function fakeGoogleUser(array $attributes = []): SocialiteUser
{
    return SocialiteUser::fake(array_merge([
        'id' => 'google-123',
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'email_verified' => true,
        'given_name' => 'Jane',
        'avatar' => null,
    ], $attributes));
}

test('google_callback_creates_user_with_unique_username', function () {
    User::factory()->create(['username' => 'jane']);

    Socialite::fake('google', fakeGoogleUser([
        'email' => 'jane.smith@example.com',
        'given_name' => 'Jane',
    ]));

    $this->get(route('google.callback'))
        ->assertRedirect(route('bookings.create'));

    $this->assertAuthenticated();

    $created = User::query()->where('email', 'jane.smith@example.com')->firstOrFail();

    expect($created->username)->toBe('jane1')
        ->and($created->password)->toBeNull()
        ->and($created->email_verified_at)->not->toBeNull()
        ->and($created->full_name)->toBe('Jane Doe')
        ->and($created->role->value)->toBe('member');
});

test('google_callback_links_existing_user_by_email', function () {
    Storage::fake('local');

    $existing = User::factory()->create([
        'email' => 'jane@example.com',
        'full_name' => null,
        'avatar_path' => null,
        'email_verified_at' => null,
    ]);

    Socialite::fake('google', fakeGoogleUser([
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.jpg',
    ]));

    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='),
            200,
            ['Content-Type' => 'image/png']
        ),
    ]);

    $this->get(route('google.callback'))
        ->assertRedirect(route('bookings.create'));

    $this->assertAuthenticatedAs($existing);

    expect(User::query()->count())->toBe(1);

    $existing->refresh();

    expect($existing->full_name)->toBe('Jane Doe')
        ->and($existing->email_verified_at)->not->toBeNull()
        ->and($existing->avatar_path)->toStartWith('avatars/')
        ->and(Storage::disk('local')->exists($existing->avatar_path))->toBeTrue();
});

test('google_callback_preserves_an_existing_avatar', function () {
    Storage::fake('local');

    $existingPath = Storage::disk('local')->putFile('avatars', UploadedFile::fake()->image('manual.png'));

    $existing = User::factory()->create([
        'email' => 'jane@example.com',
        'avatar_path' => $existingPath,
    ]);

    Socialite::fake('google', fakeGoogleUser([
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.jpg',
    ]));

    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='),
            200,
            ['Content-Type' => 'image/png']
        ),
    ]);

    $this->get(route('google.callback'))
        ->assertRedirect(route('bookings.create'));

    $this->assertAuthenticatedAs($existing);

    expect($existing->refresh()->avatar_path)->toBe($existingPath)
        ->and(Storage::disk('local')->allFiles())->toBe([$existingPath]);
});

test('google_redirect_fails_gracefully_when_unconfigured', function () {
    config()->set('services.google.client_id', null);
    config()->set('services.google.client_secret', null);
    config()->set('services.google.redirect', null);

    $this->get(route('google.redirect'))
        ->assertRedirect(route('login.show'))
        ->assertSessionHasErrors('google');

    $this->get(route('google.callback'))
        ->assertRedirect(route('login.show'))
        ->assertSessionHasErrors('google');

    expect(session('errors')->first('google'))
        ->toBe('Google sign-in is not configured. Please use your username and password.');
});

test('google_callback_rejects_unverified_email', function () {
    Socialite::fake('google', fakeGoogleUser([
        'email_verified' => false,
    ]));

    $this->get(route('google.callback'))
        ->assertRedirect(route('login.show'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();

    expect(User::query()->where('email', 'jane@example.com')->exists())->toBeFalse()
        ->and(session('errors')->first('google'))
        ->toBe('Your Google email address is not verified. Please use a verified Google account.');
});

test('google_callback_imports_valid_avatar', function () {
    Socialite::fake('google', fakeGoogleUser([
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.jpg',
    ]));

    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='),
            200,
            ['Content-Type' => 'image/png']
        ),
    ]);

    $this->get(route('google.callback'))
        ->assertRedirect(route('bookings.create'));

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect($user->avatar_path)->toStartWith('avatars/')
        ->and(Storage::disk('local')->exists($user->avatar_path))->toBeTrue();
});

test('google_callback_skips_invalid_avatar', function () {
    Storage::fake('local');

    Socialite::fake('google', fakeGoogleUser([
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.gif',
    ]));

    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response('GIF89a', 200, ['Content-Type' => 'image/gif']),
    ]);

    $this->get(route('google.callback'))
        ->assertRedirect(route('bookings.create'));

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect($user->avatar_path)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});
