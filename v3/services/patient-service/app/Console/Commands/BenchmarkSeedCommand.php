<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class BenchmarkSeedCommand extends Command
{
    protected $signature = 'benchmark:seed';

    protected $description = 'Truncate this service tables and reload its benchmark CSV columns';

    private const CHUNK = 1000;

    public function handle(): int
    {
        DB::disableQueryLog();
        $dir = $this->csvDir();
        $path = $dir.'/patients.csv';
        if (! is_file($path)) {
            throw new RuntimeException('Missing CSV: '.$path);
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::table('patients')->truncate();
            $count = $this->load($path, 'patients', function (array $row): array {
                return [
                    'id' => (int) $row['id'],
                    'user_id' => (int) $row['user_id'],
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'birth_date' => $row['birth_date'],
                    'national_id' => $row['national_id'],
                ];
            });
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->info('seeded patients='.$count);

        return self::SUCCESS;
    }

    private function csvDir(): string
    {
        $configured = getenv('BENCHMARK_CSV_DIR');

        return rtrim(($configured === false || $configured === '') ? '/var/www/csv' : $configured, '/');
    }

    /**
     * @param callable(array<string, string>): array<string, int|string> $map
     */
    private function load(string $path, string $table, callable $map): int
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Cannot read '.$path);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new RuntimeException('Empty CSV '.$path);
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];

        $batch = [];
        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || (count($row) === 1 && ($row[0] === null || $row[0] === ''))) {
                continue;
            }

            $assoc = array_combine($header, $row);
            if ($assoc === false) {
                fclose($handle);
                throw new RuntimeException('CSV column mismatch in '.$path);
            }

            $batch[] = $map($assoc);
            $count++;
            if (count($batch) >= self::CHUNK) {
                DB::table($table)->insert($batch);
                $batch = [];
            }
        }

        fclose($handle);

        if ($batch !== []) {
            DB::table($table)->insert($batch);
        }

        return $count;
    }
}
