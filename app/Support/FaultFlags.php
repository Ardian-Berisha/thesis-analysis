<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Fault injectors for H3 and H5.
 *
 * A non-empty file wins over the environment variable.
 * Files (relative to the storage directory):
 * - app/faults/NOTIF_FAULT
 * - app/faults/BOOKING_FAULT_BETWEEN_STEPS
 */
final class FaultFlags
{
    public const NOTIFICATION_FILE = 'app/faults/NOTIF_FAULT';

    public const BOOKING_FILE = 'app/faults/BOOKING_FAULT_BETWEEN_STEPS';

    public function notification(): string
    {
        return $this->read(self::NOTIFICATION_FILE, 'NOTIF_FAULT');
    }

    public function booking(): string
    {
        return $this->read(self::BOOKING_FILE, 'BOOKING_FAULT_BETWEEN_STEPS');
    }

    private function read(string $relative, string $envKey): string
    {
        $path = storage_path($relative);
        if (is_file($path)) {
            $contents = file_get_contents($path);
            if ($contents !== false) {
                $trimmed = trim($contents);
                if ($trimmed !== '') {
                    return $trimmed;
                }
            }
        }

        $env = getenv($envKey);
        if ($env === false || trim($env) === '') {
            return 'none';
        }

        return trim($env);
    }
}
