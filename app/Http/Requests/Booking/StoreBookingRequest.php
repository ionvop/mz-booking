<?php

namespace App\Http\Requests\Booking;

use App\Enums\BookingSlotTime;
use App\Enums\Sport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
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
     * Receipts are capped at 5 MB (5120 KB): the SRS does not specify a
     * receipt size limit, so this is a documented project default.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sport' => ['required', 'string', Rule::enum(Sport::class)],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.court' => ['required', 'string'],
            'slots.*.time' => ['required', 'string', Rule::in(BookingSlotTime::times())],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * Validate each court against the selected sport's court list.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $sportValue = $this->input('sport');

            if (! is_string($sportValue) || Sport::tryFrom($sportValue) === null) {
                return;
            }

            $courts = Sport::from($sportValue)->courts();
            $slots = $this->input('slots');

            if (! is_array($slots)) {
                return;
            }

            foreach ($slots as $index => $slot) {
                $court = is_array($slot) ? ($slot['court'] ?? null) : null;

                if (is_string($court) && ! in_array($court, $courts, true)) {
                    $validator->errors()->add(
                        "slots.{$index}.court",
                        'The selected court is not available for this sport.'
                    );
                }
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
            'booking_date.after_or_equal' => 'Bookings can only be made for today or a future date.',
            'receipt.mimes' => 'The receipt must be a JPG, PNG, or PDF file.',
            'receipt.max' => 'The receipt may not be larger than 5 MB.',
        ];
    }
}
