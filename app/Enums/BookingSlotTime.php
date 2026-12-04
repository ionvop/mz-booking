<?php

namespace App\Enums;

enum BookingSlotTime: string
{
    case H08 = '08:00';
    case H09 = '09:00';
    case H10 = '10:00';
    case H11 = '11:00';
    case H12 = '12:00';
    case H13 = '13:00';
    case H14 = '14:00';
    case H15 = '15:00';
    case H16 = '16:00';
    case H17 = '17:00';
    case H18 = '18:00';
    case H19 = '19:00';
    case H20 = '20:00';
    case H21 = '21:00';
    case H22 = '22:00';
    case H23 = '23:00';

    /**
     * Get all hourly slot times in chronological order.
     *
     * @return list<string>
     */
    public static function times(): array
    {
        return array_column(self::cases(), 'value');
    }
}
