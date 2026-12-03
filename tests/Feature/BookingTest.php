<?php

declare(strict_types=1);

namespace Tests\Feature;

use Src\Modules\Appointment\Application\BookAppointment;
use Src\Modules\Appointment\Application\BookingStepFault;
use Src\Shared\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearFaults();
        $this->seedFixture();
    }

    protected function tearDown(): void
    {
        $this->clearFaults();
        parent::tearDown();
    }

    public function test_booking_reserves_slot_stores_appointment_and_writes_notification(): void
    {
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

        $this->assertSame(1, (int) DB::table('slots')->where('id', 1)->value('is_reserved'));
        $this->assertSame(1, DB::table('appointments')->count());
        $this->assertSame('booked', DB::table('appointments')->where('id', $result['id'])->value('status'));
        $this->assertSame(1, DB::table('notifications')->where('appointment_id', $result['id'])->count());
    }

    public function test_second_booking_of_the_same_slot_conflicts(): void
    {
        $service = app(BookAppointment::class);
        $service->book(1, 1, 1);

        try {
            $service->book(1, 1, 1);
            $this->fail('A second booking of the same slot must be rejected.');
        } catch (ApiException $e) {
            $this->assertSame(409, $e->status);
            $this->assertSame('Slot already reserved', $e->getMessage());
        }

        $this->assertSame(1, DB::table('appointments')->count());
        $this->assertSame(1, (int) DB::table('slots')->where('id', 1)->value('is_reserved'));
    }

    public function test_booking_fault_between_steps_rolls_back_reservation_and_appointment(): void
    {
        putenv('BOOKING_FAULT_BETWEEN_STEPS=throw');
        $_ENV['BOOKING_FAULT_BETWEEN_STEPS'] = 'throw';
        $_SERVER['BOOKING_FAULT_BETWEEN_STEPS'] = 'throw';

        try {
            app(BookAppointment::class)->book(1, 1, 1);
            $this->fail('The booking fault must throw before the appointment is stored.');
        } catch (BookingStepFault) {
        }

        $this->assertSame(0, (int) DB::table('slots')->where('id', 1)->value('is_reserved'));
        $this->assertSame(0, DB::table('appointments')->count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    private function seedFixture(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'email' => 'patient0001@example.test',
                'password_hash' => 'x',
                'role' => 'patient',
            ],
            [
                'id' => 5001,
                'email' => 'doctor0001@example.test',
                'password_hash' => 'x',
                'role' => 'doctor',
            ],
        ]);
        DB::table('patients')->insert([
            'id' => 1,
            'user_id' => 1,
            'first_name' => 'Arta',
            'last_name' => 'Hoxha',
            'birth_date' => '1990-01-01',
            'national_id' => 'N00000001',
        ]);
        DB::table('doctors')->insert([
            'id' => 1,
            'user_id' => 5001,
            'first_name' => 'Besnik',
            'last_name' => 'Krasniqi',
            'specialty' => 'general',
        ]);
        DB::table('slots')->insert([
            'id' => 1,
            'doctor_id' => 1,
            'slot_date' => '2026-01-05',
            'starts_at' => '08:00:00',
            'ends_at' => '08:30:00',
            'is_reserved' => 0,
        ]);
    }

    private function clearFaults(): void
    {
        foreach ([
            storage_path('app/faults/NOTIF_FAULT'),
            storage_path('app/faults/BOOKING_FAULT_BETWEEN_STEPS'),
        ] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        putenv('NOTIF_FAULT=none');
        putenv('BOOKING_FAULT_BETWEEN_STEPS=none');
        $_ENV['NOTIF_FAULT'] = 'none';
        $_ENV['BOOKING_FAULT_BETWEEN_STEPS'] = 'none';
        $_SERVER['NOTIF_FAULT'] = 'none';
        $_SERVER['BOOKING_FAULT_BETWEEN_STEPS'] = 'none';
    }
}
