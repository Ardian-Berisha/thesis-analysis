<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class BenchmarkSeedCommand extends Command
{
    protected $signature = 'benchmark:seed';

    protected $description = 'Truncate notifications. This service has no CSV of its own.';

    public function handle(): int
    {
        DB::disableQueryLog();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::table('notifications')->truncate();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->info('seeded notifications=0');

        return self::SUCCESS;
    }
}
