<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Application;

use RuntimeException;

/**
 * Thrown between reserving a slot and inserting the appointment.
 * The surrounding database transaction rolls this back.
 */
final class BookingStepFault extends RuntimeException
{
}
