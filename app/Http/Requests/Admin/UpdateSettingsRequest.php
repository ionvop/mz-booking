<?php

namespace App\Http\Requests\Admin;

use App\Enums\Sport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorisation is enforced by the admin middleware on the route.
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
            'rates.badminton' => ['required', 'numeric', 'min:0'],
            'rates.pickleball' => ['required', 'numeric', 'min:0'],
            'closed_courts.badminton' => ['present', 'array'],
            'closed_courts.badminton.*' => ['string', Rule::in(Sport::Badminton->courts())],
            'closed_courts.pickleball' => ['present', 'array'],
            'closed_courts.pickleball.*' => ['string', Rule::in(Sport::Pickleball->courts())],
        ];
    }
}
