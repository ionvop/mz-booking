<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\Sport;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $customer_name
 * @property string|null $customer_email
 * @property Sport $sport
 * @property Carbon $booking_date
 * @property string $amount
 * @property BookingStatus $status
 * @property string|null $receipt_path
 * @property string|null $receipt_name
 * @property string|null $block_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'customer_name',
    'customer_email',
    'sport',
    'booking_date',
    'amount',
    'status',
    'receipt_path',
    'receipt_name',
    'block_reason',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sport' => Sport::class,
            'booking_date' => 'date',
            'amount' => 'decimal:2',
            'status' => BookingStatus::class,
        ];
    }

    /**
     * Get the user who made the booking, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the reserved court/time slots for the booking.
     *
     * @return HasMany<BookingSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /**
     * Restrict to bookings that block availability.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    #[Scope]
    protected function pendingOrConfirmed(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BookingStatus::Pending->value,
            BookingStatus::Confirmed->value,
        ]);
    }

    /**
     * Restrict to bookings whose date falls within the inclusive range.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    #[Scope]
    protected function forDateRange(Builder $query, CarbonInterface|string $start, CarbonInterface|string $end): Builder
    {
        return $query->whereDate('booking_date', '>=', $start)
            ->whereDate('booking_date', '<=', $end);
    }
}
