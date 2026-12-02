# External API

Base URL: `http://127.0.0.1:8088`. Base path: `/api/v1`. Same bytes for v1, v2, and v3. Contract tests live in this directory and run unchanged against every tag.

JSON only. Requests that send a body use `Content-Type: application/json`. Success and error bodies are JSON objects. Errors have exactly one key, `message` (string). Unknown JSON keys are a contract failure.

Protected routes require `Authorization: Bearer <token>`. A missing or invalid token is `401` with `{"message":"Unauthorized"}`. `POST /auth/login` is public.

The dataset from `harness/data/generate.php` is loaded before these tests run. Slots 1–100 belong to the contract suite. k6 starts at slot 101.

## POST /api/v1/auth/login

Request:

```json
{"email": "patient0001@example.test", "password": "benchmark-password"}
```

`200`

```json
{"token": "<non-empty RS256 JWT string>"}
```

Wrong email or password: `401` `{"message":"Unauthorized"}`.

## GET /api/v1/patients/{id}

`200`

```json
{
  "id": 1,
  "first_name": "string",
  "last_name": "string",
  "birth_date": "YYYY-MM-DD",
  "national_id": "string"
}
```

Keys are exactly those five, in that order. `id` is a JSON integer.

Unknown id: `404` `{"message":"Not found"}`.

## GET /api/v1/doctors/schedules?doctor_id={id}&date={YYYY-MM-DD}

`200`

```json
{
  "doctor_id": 1,
  "date": "2026-01-05",
  "slots": [
    {"id": 1, "starts_at": "08:00:00", "ends_at": "08:30:00", "is_reserved": false}
  ]
}
```

`doctor_id` is a JSON integer. `slots` for a seeded day contains 16 objects, ordered by `starts_at`. Each slot object has exactly `id` (integer), `starts_at` (`HH:MM:SS`), `ends_at` (`HH:MM:SS`), `is_reserved` (JSON boolean). Doctor 1 on `2026-01-05` starts with slot `1` at `08:00:00`.

## POST /api/v1/appointments

Request:

```json
{"patient_id": 1, "doctor_id": 1, "slot_id": 1}
```

All three ids are JSON integers. The patient must exist. The slot must exist, belong to `doctor_id`, and have `is_reserved = false`.

`201`

```json
{
  "id": 1,
  "patient_id": 1,
  "doctor_id": 1,
  "slot_id": 1,
  "status": "booked"
}
```

Keys are exactly those five, in that order. `id` is a new positive integer. `status` is the string `booked`.

After a `201`, `GET /doctors/schedules` for that doctor and date shows the slot with `is_reserved: true`.

Slot already reserved: `409` `{"message":"Slot already reserved"}`.

## Operational route

`GET /up` returns `200` and is not one of the four measured endpoints. The contract suite does not call it.
