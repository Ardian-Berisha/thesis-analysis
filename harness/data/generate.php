<?php

declare(strict_types=1);

/**
 * Deterministic dataset for v1, v2, and v3.
 *
 * Seed 20260 drives a local LCG (not mt_rand, not password_hash).
 * Every user row stores the same precomputed bcrypt hash. password_hash()
 * draws a random salt, so hashing per user would change the checksum.
 *
 * Layout (do not reorder; k6 and the contract tests depend on it):
 * - 5000 patients, user ids 1..5000, emails patient0001@example.test
 * - 100 doctors, user ids 5001..5100, emails doctor0001@example.test
 * - each doctor: 30 days starting 2026-01-05, 16 slots/day (08:00, 30 min)
 * - slot id 1 is doctor 1, 2026-01-05, 08:00. Ids increase doctor, then day, then time.
 */

const SEED = 20260;
const BCRYPT_ROUNDS = 12;
const PASSWORD = 'benchmark-password';
const PASSWORD_HASH = '$2y$12$WoL5vM9ri5M.owRacWxXieU8zNTHgp4HxO6Ml/IO6qeUy1obGTOc.';

const PATIENT_COUNT = 5000;
const DOCTOR_COUNT = 100;
const DAY_COUNT = 30;
const SLOTS_PER_DAY = 16;
const FIRST_DAY = '2026-01-05';
const FIRST_SLOT_MINUTES = 8 * 60;

const FIRST_NAMES = [
    'Arta', 'Besa', 'Drita', 'Elira', 'Fjolla', 'Genta', 'Hana', 'Irma',
    'Jeta', 'Kaltrina', 'Lira', 'Mira', 'Nora', 'Olta', 'Rina', 'Sara',
    'Teuta', 'Vera', 'Adnan', 'Besnik', 'Dritan', 'Endrit', 'Fisnik', 'Gent',
    'Ilir', 'Jon', 'Kastriot', 'Luan', 'Mentor', 'Naim', 'Olti', 'Petrit',
];
const LAST_NAMES = [
    'Hoxha', 'Krasniqi', 'Berisha', 'Gashi', 'Shala', 'Bytyqi', 'Morina', 'Kelmendi',
    'Hasani', 'Rexhepi', 'Islami', 'Dervishi', 'Meta', 'Prifti', 'Leka', 'Shehu',
];
const SPECIALTIES = [
    'general', 'cardiology', 'dermatology', 'pediatrics', 'orthopedics', 'neurology',
];

final class Lcg
{
    private int $state;

    public function __construct(int $seed)
    {
        $this->state = $seed & 0x7fffffff;
        if ($this->state === 0) {
            $this->state = 1;
        }
    }

    public function nextInt(): int
    {
        $this->state = (1103515245 * $this->state + 12345) & 0x7fffffff;

        return $this->state;
    }

    public function below(int $bound): int
    {
        return $this->nextInt() % $bound;
    }
}

function csvLine(array $fields): string
{
    return implode(',', $fields) . "\n";
}

function minutesToTime(int $minutes): string
{
    return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
}

if (!password_verify(PASSWORD, PASSWORD_HASH)) {
    fwrite(STDERR, "stored bcrypt hash does not match the test password\n");
    exit(1);
}

$outDir = __DIR__ . '/out';
if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    fwrite(STDERR, "cannot create {$outDir}\n");
    exit(1);
}

$rng = new Lcg(SEED);
$epoch = new DateTimeImmutable('1970-01-01');
$firstDay = new DateTimeImmutable(FIRST_DAY);

$users = fopen($outDir . '/users.csv', 'wb');
$patients = fopen($outDir . '/patients.csv', 'wb');
$doctors = fopen($outDir . '/doctors.csv', 'wb');
$slots = fopen($outDir . '/slots.csv', 'wb');
if ($users === false || $patients === false || $doctors === false || $slots === false) {
    fwrite(STDERR, "cannot open csv outputs\n");
    exit(1);
}

fwrite($users, csvLine(['id', 'email', 'password_hash', 'role']));
fwrite($patients, csvLine(['id', 'user_id', 'first_name', 'last_name', 'birth_date', 'national_id']));
fwrite($doctors, csvLine(['id', 'user_id', 'first_name', 'last_name', 'specialty']));
fwrite($slots, csvLine(['id', 'doctor_id', 'slot_date', 'starts_at', 'ends_at', 'is_reserved']));

for ($id = 1; $id <= PATIENT_COUNT; $id++) {
    $first = FIRST_NAMES[$rng->below(count(FIRST_NAMES))];
    $last = LAST_NAMES[$rng->below(count(LAST_NAMES))];
    $birth = $epoch->modify('+' . $rng->below(18250) . ' days')->format('Y-m-d');
    $email = sprintf('patient%04d@example.test', $id);
    fwrite($users, csvLine([$id, $email, PASSWORD_HASH, 'patient']));
    fwrite($patients, csvLine([$id, $id, $first, $last, $birth, sprintf('N%08d', $id)]));
}

for ($id = 1; $id <= DOCTOR_COUNT; $id++) {
    $userId = PATIENT_COUNT + $id;
    $first = FIRST_NAMES[$rng->below(count(FIRST_NAMES))];
    $last = LAST_NAMES[$rng->below(count(LAST_NAMES))];
    $specialty = SPECIALTIES[$rng->below(count(SPECIALTIES))];
    $email = sprintf('doctor%04d@example.test', $id);
    fwrite($users, csvLine([$userId, $email, PASSWORD_HASH, 'doctor']));
    fwrite($doctors, csvLine([$id, $userId, $first, $last, $specialty]));
}

$slotId = 0;
for ($doctorId = 1; $doctorId <= DOCTOR_COUNT; $doctorId++) {
    for ($day = 0; $day < DAY_COUNT; $day++) {
        $date = $firstDay->modify('+' . $day . ' days')->format('Y-m-d');
        for ($index = 0; $index < SLOTS_PER_DAY; $index++) {
            $slotId++;
            $start = FIRST_SLOT_MINUTES + ($index * 30);
            fwrite($slots, csvLine([
                $slotId,
                $doctorId,
                $date,
                minutesToTime($start),
                minutesToTime($start + 30),
                0,
            ]));
        }
    }
}

fclose($users);
fclose($patients);
fclose($doctors);
fclose($slots);

$files = ['users.csv', 'patients.csv', 'doctors.csv', 'slots.csv'];
$lines = [];
$combined = '';
foreach ($files as $name) {
    $hash = hash_file('sha256', $outDir . '/' . $name);
    $lines[] = $hash . '  ' . $name;
    $combined .= $hash . "\n";
}
$lines[] = hash('sha256', $combined) . '  ALL';
file_put_contents($outDir . '/checksums.sha256', implode("\n", $lines) . "\n");

fwrite(STDOUT, "seed=" . SEED . " bcrypt_rounds=" . BCRYPT_ROUNDS . " slots=" . $slotId . "\n");
fwrite(STDOUT, implode("\n", $lines) . "\n");
