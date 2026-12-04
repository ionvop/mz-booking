<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'Cash';
    case GCash = 'GCash';
    case Card = 'Card';

    /**
     * Get the human-readable label for the payment method.
     */
    public function label(): string
    {
        return $this->value;
    }
}
