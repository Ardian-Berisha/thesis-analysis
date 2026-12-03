<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Thrown between reserving a slot and inserting the appointment.
 * The surrounding database transaction rolls this back in v1.
 */
final class BookingStepFault extends RuntimeException
{
}
