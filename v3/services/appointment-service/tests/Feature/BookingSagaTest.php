<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\BookAppointment;
use App\Services\BookingStepFault;
use App\Support\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BookingSagaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearFaults();
    }

    protected function tearDown(): void
    {
        $this->clearFaults();
        parent::tearDown();
    }

    public function test_booking_stores_appointment_and_notifies(): void
    {
        $this->fakeRemote(reserveStatus: 200);

        $result = app(BookAppointment::class)->book(1, 1, 1);

        $this->assertSame(
            ['id', 'patient_id', 'doctor_id', 'slot_id', 'status'],
            array_keys($result),
        );
        $this->assertSame(1, $result['patient_id']);
        $this->assertSame(1, $result['doctor_id']);
        $this->assertSame(1, $result['slot_id']);
        $this->assertSame('booked', $result['status']);
        $this->assertGreaterThan(0, $result['id']);
        $this->assertSame(1, DB::table('appointments')->count());
        $this->assertSame('booked', DB::table('appointments')->where('id', $result['id'])->value('status'));

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/internal/notify'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/release'));
    }

    public function test_second_booking_of_a_reserved_slot_conflicts(): void
    {
        $this->fakeRemote(reserveStatus: 409);

        try {
            app(BookAppointment::class)->book(1, 1, 1);
            $this->fail('A reserved slot must be rejected.');
        } catch (ApiException $e) {
            $this->assertSame(409, $e->status);
            $this->assertSame('Slot already reserved', $e->getMessage());
        }

        $this->assertSame(0, DB::table('appointments')->count());
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/release'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/internal/notify'));
    }

    public function test_throw_compensates_by_releasing_the_slot(): void
    {
        $this->fakeRemote(reserveStatus: 200);
        $this->flag('BOOKING_FAULT_BETWEEN_STEPS', 'throw');
        $this->flag('BOOKING_FAULT_NO_COMPENSATION', '0');

        try {
            app(BookAppointment::class)->book(1, 1, 1);
            $this->fail('The booking fault must throw before the appointment is stored.');
        } catch (BookingStepFault) {
        }

        $this->assertSame(0, DB::table('appointments')->count());
        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/internal/slots/1/release')
                && $request['holder'] === 'appointment-service';
        });
    }

    public function test_throw_without_compensation_leaves_the_reservation_and_stores_nothing(): void
    {
        $this->fakeRemote(reserveStatus: 200);
        $this->flag('BOOKING_FAULT_BETWEEN_STEPS', 'throw');
        $this->flag('BOOKING_FAULT_NO_COMPENSATION', '1');

        try {
            app(BookAppointment::class)->book(1, 1, 1);
            $this->fail('The booking fault must throw before the appointment is stored.');
        } catch (BookingStepFault) {
        }

        $this->assertSame(0, DB::table('appointments')->count());
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/release'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/reserve'));
    }

    private function fakeRemote(int $reserveStatus): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($reserveStatus) {
            $url = $request->url();
            if (str_contains($url, '/internal/patients/')) {
                return Http::response([
                    'id' => 1,
                    'first_name' => 'Olta',
                    'last_name' => 'Berisha',
                    'birth_date' => '1976-05-10',
                    'national_id' => 'N00000001',
                ], 200);
            }
            if (str_ends_with($url, '/reserve')) {
                if ($reserveStatus === 409) {
                    return Http::response(['message' => 'Slot already reserved'], 409);
                }

                return Http::response(['reserved' => true, 'already_held' => false], 200);
            }
            if (str_contains($url, '/release')) {
                return Http::response(['reserved' => false], 200);
            }
            if (str_contains($url, '/internal/notify')) {
                return Http::response(['sent' => true], 200);
            }

            return Http::response(['message' => 'Not found'], 404);
        });
    }

    private function flag(string $name, string $value): void
    {
        putenv($name.'='.$value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }

    private function clearFaults(): void
    {
        foreach ([
            storage_path('app/faults/NOTIF_FAULT'),
            storage_path('app/faults/BOOKING_FAULT_BETWEEN_STEPS'),
            storage_path('app/faults/BOOKING_FAULT_NO_COMPENSATION'),
        ] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->flag('BOOKING_FAULT_BETWEEN_STEPS', 'none');
        $this->flag('BOOKING_FAULT_NO_COMPENSATION', '0');
    }
}
