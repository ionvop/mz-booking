<?php

namespace App\Enums;

enum Sport: string
{
    case Badminton = 'Badminton';
    case Pickleball = 'Pickleball';

    /**
     * Get the human-readable label for the sport.
     */
    public function label(): string
    {
        return $this->value;
    }

    /**
     * Get the settings key used to store this sport's hourly rate.
     */
    public function rateSettingKey(): string
    {
        return match ($this) {
            self::Badminton => 'rate.badminton',
            self::Pickleball => 'rate.pickleball',
        };
    }

    /**
     * Get the settings key used to store this sport's closed courts.
     */
    public function closedCourtsSettingKey(): string
    {
        return match ($this) {
            self::Badminton => 'closed_courts.badminton',
            self::Pickleball => 'closed_courts.pickleball',
        };
    }

    /**
     * Get the canonical court names for this sport.
     *
     * @return list<string>
     */
    public function courts(): array
    {
        return match ($this) {
            self::Badminton => ['Court 01', 'Court 02', 'Court 03', 'Court 04'],
            self::Pickleball => ['Court 01', 'Court 02'],
        };
    }

    /**
     * Get the default hourly rate for this sport in pesos.
     */
    public function defaultRate(): int
    {
        return match ($this) {
            self::Badminton => 170,
            self::Pickleball => 180,
        };
    }
}
