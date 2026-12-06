<?php

namespace App\Exceptions;

use RuntimeException;

class BookingConflictException extends RuntimeException
{
    /**
     * @param  string  $field  The form field that should receive the error message.
     */
    public function __construct(string $message, public readonly string $field = 'slots')
    {
        parent::__construct($message);
    }
}
