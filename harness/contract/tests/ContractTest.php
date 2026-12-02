<?php

declare(strict_types=1);

namespace Thesis\Contract;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;

final class ContractTest extends TestCase
{
    private const PATIENT_ID = 1;

    private const DOCTOR_ID = 1;

    private const SLOT_ID = 1;

    private const SLOT_DATE = '2026-01-05';

    private static function client(): ApiClient
    {
        $base = getenv('BASE_URL');
        if ($base === false || $base === '') {
            $base = 'http://127.0.0.1:8088';
        }

        return new ApiClient($base);
    }

    private static function email(): string
    {
        $email = getenv('CONTRACT_EMAIL');

        return ($email === false || $email === '') ? 'patient0001@example.test' : $email;
    }

    private static function password(): string
    {
        $password = getenv('CONTRACT_PASSWORD');

        return ($password === false || $password === '') ? 'benchmark-password' : $password;
    }

    public function test_login_returns_token(): string
    {
        $response = self::client()->request('POST', '/api/v1/auth/login', [
            'email' => self::email(),
            'password' => self::password(),
        ]);

        $this->assertSame(200, $response['status']);
        $this->assertIsArray($response['body']);
        $this->assertSame(['token'], array_keys($response['body']));
        $this->assertIsString($response['body']['token']);
        $this->assertNotSame('', $response['body']['token']);

        return $response['body']['token'];
    }

    public function test_login_rejects_bad_password(): void
    {
        $response = self::client()->request('POST', '/api/v1/auth/login', [
            'email' => self::email(),
            'password' => 'not-the-password',
        ]);

        $this->assertSame(401, $response['status']);
        $this->assertSame(['message'], array_keys($response['body']));
        $this->assertSame('Unauthorized', $response['body']['message']);
    }

    public function test_patient_requires_token(): void
    {
        $response = self::client()->request('GET', '/api/v1/patients/' . self::PATIENT_ID);
        $this->assertSame(401, $response['status']);
        $this->assertSame('Unauthorized', $response['body']['message']);
    }

    public function test_schedule_requires_token(): void
    {
        $response = self::client()->request(
            'GET',
            '/api/v1/doctors/schedules?doctor_id=' . self::DOCTOR_ID . '&date=' . self::SLOT_DATE
        );
        $this->assertSame(401, $response['status']);
    }

    public function test_booking_requires_token(): void
    {
        $response = self::client()->request('POST', '/api/v1/appointments', [
            'patient_id' => self::PATIENT_ID,
            'doctor_id' => self::DOCTOR_ID,
            'slot_id' => self::SLOT_ID,
        ]);
        $this->assertSame(401, $response['status']);
    }

    #[Depends('test_login_returns_token')]
    public function test_unknown_patient_is_404(string $token): void
    {
        $response = self::client()->request(
            'GET',
            '/api/v1/patients/999999',
            null,
            ApiClient::bearer($token)
        );

        $this->assertSame(404, $response['status']);
        $this->assertSame(['message'], array_keys($response['body']));
        $this->assertSame('Not found', $response['body']['message']);
    }

    #[Depends('test_login_returns_token')]
    public function test_patient_json_shape(string $token): void
    {
        $response = self::client()->request(
            'GET',
            '/api/v1/patients/' . self::PATIENT_ID,
            null,
            ApiClient::bearer($token)
        );

        $this->assertSame(200, $response['status']);
        $this->assertSame(
            ['id', 'first_name', 'last_name', 'birth_date', 'national_id'],
            array_keys($response['body'])
        );
        $this->assertSame(self::PATIENT_ID, $response['body']['id']);
        $this->assertIsString($response['body']['first_name']);
        $this->assertIsString($response['body']['last_name']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $response['body']['birth_date']);
        $this->assertIsString($response['body']['national_id']);
    }

    #[Depends('test_login_returns_token')]
    public function test_schedule_json_shape(string $token): void
    {
        $response = self::client()->request(
            'GET',
            '/api/v1/doctors/schedules?doctor_id=' . self::DOCTOR_ID . '&date=' . self::SLOT_DATE,
            null,
            ApiClient::bearer($token)
        );

        $this->assertSame(200, $response['status']);
        $this->assertSame(['doctor_id', 'date', 'slots'], array_keys($response['body']));
        $this->assertSame(self::DOCTOR_ID, $response['body']['doctor_id']);
        $this->assertSame(self::SLOT_DATE, $response['body']['date']);
        $this->assertCount(16, $response['body']['slots']);

        $first = $response['body']['slots'][0];
        $this->assertSame(['id', 'starts_at', 'ends_at', 'is_reserved'], array_keys($first));
        $this->assertSame(self::SLOT_ID, $first['id']);
        $this->assertSame('08:00:00', $first['starts_at']);
        $this->assertSame('08:30:00', $first['ends_at']);
        $this->assertFalse($first['is_reserved']);
    }

    #[Depends('test_login_returns_token')]
    public function test_booking_reserves_slot_and_returns_appointment(string $token): string
    {
        $response = self::client()->request(
            'POST',
            '/api/v1/appointments',
            [
                'patient_id' => self::PATIENT_ID,
                'doctor_id' => self::DOCTOR_ID,
                'slot_id' => self::SLOT_ID,
            ],
            ApiClient::bearer($token)
        );

        $this->assertSame(201, $response['status']);
        $this->assertSame(
            ['id', 'patient_id', 'doctor_id', 'slot_id', 'status'],
            array_keys($response['body'])
        );
        $this->assertIsInt($response['body']['id']);
        $this->assertGreaterThan(0, $response['body']['id']);
        $this->assertSame(self::PATIENT_ID, $response['body']['patient_id']);
        $this->assertSame(self::DOCTOR_ID, $response['body']['doctor_id']);
        $this->assertSame(self::SLOT_ID, $response['body']['slot_id']);
        $this->assertSame('booked', $response['body']['status']);

        $schedule = self::client()->request(
            'GET',
            '/api/v1/doctors/schedules?doctor_id=' . self::DOCTOR_ID . '&date=' . self::SLOT_DATE,
            null,
            ApiClient::bearer($token)
        );
        $this->assertSame(200, $schedule['status']);
        $reserved = null;
        foreach ($schedule['body']['slots'] as $slot) {
            if ($slot['id'] === self::SLOT_ID) {
                $reserved = $slot;
                break;
            }
        }
        $this->assertNotNull($reserved);
        $this->assertTrue($reserved['is_reserved']);

        return $token;
    }

    #[Depends('test_booking_reserves_slot_and_returns_appointment')]
    public function test_booking_reserved_slot_is_409(string $token): void
    {
        $response = self::client()->request(
            'POST',
            '/api/v1/appointments',
            [
                'patient_id' => self::PATIENT_ID,
                'doctor_id' => self::DOCTOR_ID,
                'slot_id' => self::SLOT_ID,
            ],
            ApiClient::bearer($token)
        );

        $this->assertSame(409, $response['status']);
        $this->assertSame(['message'], array_keys($response['body']));
        $this->assertSame('Slot already reserved', $response['body']['message']);
    }
}
