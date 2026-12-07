<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingSlotTime;
use App\Enums\Sport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWalkInBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorisation is enforced by the staff middleware and BookingPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Walk-in bookings require no receipt (BR-10).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'sport' => ['required', 'string', Rule::enum(Sport::class)],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'court' => ['required', 'string'],
            'time' => ['required', 'string', Rule::in(BookingSlotTime::times())],
        ];
    }

    /**
     * Validate the court against the selected sport's court list.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['sport', 'court'])) {
                return;
            }

            $sportValue = $this->input('sport');
            $sport = is_string($sportValue) ? Sport::tryFrom($sportValue) : null;
            $court = $this->input('court');

            if ($sport !== null && is_string($court) && ! in_array($court, $sport->courts(), true)) {
                $validator->errors()->add(
                    'court',
                    'The selected court is not available for this sport.'
                );
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Bookings can only be made for today or a future date.',
        ];
    }
}
