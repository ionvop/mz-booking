<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\Carbon;
use Database\Factories\PosSaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $staff_user_id
 * @property string|null $customer_name
 * @property PaymentMethod $payment_method
 * @property string $total
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['staff_user_id', 'customer_name', 'payment_method', 'total'])]
class PosSale extends Model
{
    /** @use HasFactory<PosSaleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'total' => 'decimal:2',
        ];
    }

    /**
     * Get the historical line items for the sale.
     *
     * @return HasMany<PosSaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PosSaleItem::class, 'sale_id');
    }

    /**
     * Get the staff member who recorded the sale, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }
}
