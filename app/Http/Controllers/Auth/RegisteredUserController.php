<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration form.
     */
    public function create(): Response
    {
        return Inertia::render('auth/Register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $username = (string) $request->validated('username');
        $password = (string) $request->validated('password');

        $user = User::query()->create([
            'username' => $username,
            'password' => Hash::make($password),
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('bookings.create');
    }
}
