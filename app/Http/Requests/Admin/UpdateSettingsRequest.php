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
     * Normalize capitalized sport keys to the lowercase keys used by settings.
     */
    protected function prepareForValidation(): void
    {
        $rates = $this->input('rates');
        $closedCourts = $this->input('closed_courts');

        if (! is_array($rates)) {
            $rates = [];
        }

        if (! is_array($closedCourts)) {
            $closedCourts = [];
        }

        $normalizedRates = [];
        $normalizedClosedCourts = [];

        foreach (Sport::cases() as $sport) {
            $key = strtolower($sport->value);

            if (array_key_exists($key, $rates)) {
                $normalizedRates[$key] = $rates[$key];
            } elseif (array_key_exists($sport->value, $rates)) {
                $normalizedRates[$key] = $rates[$sport->value];
            }

            if (array_key_exists($key, $closedCourts)) {
                $normalizedClosedCourts[$key] = $closedCourts[$key];
            } elseif (array_key_exists($sport->value, $closedCourts)) {
                $normalizedClosedCourts[$key] = $closedCourts[$sport->value];
            }
        }

        $this->merge([
            'rates' => $normalizedRates,
            'closed_courts' => $normalizedClosedCourts,
        ]);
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
