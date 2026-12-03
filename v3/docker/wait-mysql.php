<?php

declare(strict_types=1);

$host = getenv('DB_HOST') ?: 'mysql';
$port = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_DATABASE') ?: 'thesis';
$username = getenv('DB_USERNAME') ?: 'thesis';
$password = getenv('DB_PASSWORD') ?: 'thesis';

try {
    new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s', $host, $port, $database),
        $username,
        $password,
        [PDO::ATTR_TIMEOUT => 2],
    );
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
