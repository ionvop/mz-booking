<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingSlotTime;
use App\Models\Booking;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RescheduleBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Authorisation is enforced by BookingService via BookingPolicy.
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
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.court' => ['required', 'string'],
            'slots.*.time' => ['required', 'string', Rule::in(BookingSlotTime::times())],
        ];
    }

    /**
     * Validate each court against the booking's sport court list.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $booking = $this->route('booking');

            if (! $booking instanceof Booking) {
                return;
            }

            $courts = $booking->sport->courts();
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
        ];
    }
}
