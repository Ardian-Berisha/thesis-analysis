<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A non-empty fault file wins over the environment variable.
 */
final class FaultFlags
{
    public const NOTIFICATION_FILE = 'app/faults/NOTIF_FAULT';

    public const BOOKING_FILE = 'app/faults/BOOKING_FAULT_BETWEEN_STEPS';

    public const COMPENSATION_FILE = 'app/faults/BOOKING_FAULT_NO_COMPENSATION';

    public function notification(): string
    {
        return $this->read(self::NOTIFICATION_FILE, 'NOTIF_FAULT', 'none');
    }

    public function booking(): string
    {
        return $this->read(self::BOOKING_FILE, 'BOOKING_FAULT_BETWEEN_STEPS', 'none');
    }

    public function skipCompensation(): bool
    {
        return $this->read(self::COMPENSATION_FILE, 'BOOKING_FAULT_NO_COMPENSATION', '0') === '1';
    }

    private function read(string $relative, string $envKey, string $default): string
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
            return $default;
        }

        return trim($env);
    }
}
