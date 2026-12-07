<?php

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateNotificationPreferenceRequest extends FormRequest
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
        return [
            'notifications_enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'notifications_enabled.accepted' => 'Set a valid email in your profile to receive booking notifications.',
        ];
    }

    /**
     * Require a valid profile email before notifications can be enabled.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('notifications_enabled')) {
                    return;
                }

                if (! $this->boolean('notifications_enabled')) {
                    return;
                }

                $email = $this->user()?->email;

                if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $validator->errors()->add(
                        'notifications_enabled',
                        'Set a valid email in your profile to receive booking notifications.'
                    );
                }
            },
        ];
    }
}
