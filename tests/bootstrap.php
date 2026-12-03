<?php

declare(strict_types=1);

/**
 * PHPUnit's force="true" updates putenv() and $_ENV, but not $_SERVER.
 * Laravel reads $_SERVER first, and the app container already has DB_DATABASE=thesis.
 * Set every variable in all three places so tests use the testing database.
 */

$overrides = [
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:oyqJLKqgWyQwb8P9WwL/Mf5Sh+7v2FjsmvJFkaa5Kx8=',
    'APP_MAINTENANCE_DRIVER' => 'file',
    'BCRYPT_ROUNDS' => '12',
    'BROADCAST_CONNECTION' => 'null',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => 'mysql',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'testing',
    'DB_USERNAME' => 'thesis',
    'DB_PASSWORD' => 'thesis',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
    'NOTIF_FAULT' => 'none',
    'BOOKING_FAULT_BETWEEN_STEPS' => 'none',
];

foreach ($overrides as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

putenv('DB_URL');
unset($_ENV['DB_URL'], $_SERVER['DB_URL']);

require dirname(__DIR__).'/vendor/autoload.php';
