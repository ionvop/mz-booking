<?php

namespace App\Enums;

enum AuditAction: string
{
    case BookingRescheduled = 'BookingRescheduled';
    case BookingStatusChanged = 'BookingStatusChanged';
    case BookingWalkInCreated = 'BookingWalkInCreated';
    case BookingCancelled = 'BookingCancelled';
    case ProductCreated = 'ProductCreated';
    case ProductUpdated = 'ProductUpdated';
    case ProductDeleted = 'ProductDeleted';
    case ProductToggled = 'ProductToggled';
    case SettingsUpdated = 'SettingsUpdated';
    case UserRoleChanged = 'UserRoleChanged';
    case SaleRecorded = 'SaleRecorded';
    case SaleReversed = 'SaleReversed';

    /**
     * Get the human-readable label for the action.
     */
    public function label(): string
    {
        return match ($this) {
            self::BookingRescheduled => 'Booking rescheduled',
            self::BookingStatusChanged => 'Booking status changed',
            self::BookingWalkInCreated => 'Walk-in booking created',
            self::BookingCancelled => 'Booking cancelled',
            self::ProductCreated => 'Product created',
            self::ProductUpdated => 'Product updated',
            self::ProductDeleted => 'Product deleted',
            self::ProductToggled => 'Product visibility toggled',
            self::SettingsUpdated => 'Settings updated',
            self::UserRoleChanged => 'User role changed',
            self::SaleRecorded => 'Sale recorded',
            self::SaleReversed => 'Sale reversed',
        };
    }
}
