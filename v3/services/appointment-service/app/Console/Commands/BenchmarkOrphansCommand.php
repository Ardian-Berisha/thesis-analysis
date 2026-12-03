<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use JsonException;

final class BenchmarkOrphansCommand extends Command
{
    protected $signature = 'benchmark:orphans';

    protected $description = 'List reserved slots with no appointment and appointments whose slot is not reserved';

    public function handle(): int
    {
        $base = getenv('DOCTOR_SERVICE_URL');
        $root = rtrim(($base === false || $base === '') ? 'http://doctor-service' : $base, '/');
        $response = Http::timeout(2)->connectTimeout(2)->acceptJson()->get($root.'/internal/slots/reserved');
        if (! $response->successful()) {
            $this->error('doctor reserved list failed with status '.$response->status());

            return self::FAILURE;
        }

        $reservedIds = [];
        foreach ($response->json('slot_ids') ?? [] as $id) {
            $reservedIds[] = (int) $id;
        }
        $reservedLookup = array_fill_keys($reservedIds, true);

        $appointmentSlots = [];
        $orphanAppointments = [];
        $rows = DB::table('appointments')->select(['id', 'slot_id'])->orderBy('id')->get();
        foreach ($rows as $row) {
            $slotId = (int) $row->slot_id;
            $appointmentSlots[$slotId] = true;
            if (! isset($reservedLookup[$slotId])) {
                $orphanAppointments[] = [
                    'id' => (int) $row->id,
                    'slot_id' => $slotId,
                ];
            }
        }

        $orphanReservations = [];
        foreach ($reservedIds as $slotId) {
            if (! isset($appointmentSlots[$slotId])) {
                $orphanReservations[] = $slotId;
            }
        }

        try {
            $json = json_encode([
                'orphan_reservations' => $orphanReservations,
                'orphan_appointments' => $orphanAppointments,
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        fwrite(STDOUT, $json.PHP_EOL);

        return self::SUCCESS;
    }
}
