<?php

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $currentPasswordRules = $user instanceof User && $user->password === null
            ? ['nullable']
            : ['required', 'current_password'];

        return [
            'current_password' => $currentPasswordRules,
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
