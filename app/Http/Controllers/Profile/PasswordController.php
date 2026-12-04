<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    /**
     * Update the authenticated user's password.
     */
    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $password = (string) $request->validated('password');

        $request->user()->update([
            'password' => Hash::make($password),
        ]);

        $request->session()->regenerateToken();

        return back()->with('password.updated', 'Password updated successfully.');
    }
}
