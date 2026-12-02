# Dataset

`generate.php` writes the seed files used by every version. Run it with PHP 8.4 (the harness image, not the host PHP 8.3):

```bash
docker run --rm -v "$PWD/harness/data:/data" -w /data php:8.4-cli php generate.php
```

Outputs in `harness/data/out/` (generated, not committed):

| File | Rows | Columns |
| --- | --- | --- |
| `users.csv` | 5100 | `id`, `email`, `password_hash`, `role` |
| `patients.csv` | 5000 | `id`, `user_id`, `first_name`, `last_name`, `birth_date`, `national_id` |
| `doctors.csv` | 100 | `id`, `user_id`, `first_name`, `last_name`, `specialty` |
| `slots.csv` | 48000 | `id`, `doctor_id`, `slot_date`, `starts_at`, `ends_at`, `is_reserved` |
| `checksums.sha256` | — | sha256 of each CSV plus `ALL` (hash of those four hashes) |

Fixed inputs: seed `20260`, `BCRYPT_ROUNDS` 12, password `benchmark-password`. The bcrypt hash is a constant in `generate.php`. Every user row stores that same hash.

Identities:

- Patient `n` has `user_id = n` and email `patient000n@example.test` (4 digits).
- Doctor `n` has `user_id = 5000 + n` and email `doctor000n@example.test`.
- Calendar starts `2026-01-05`, 16 slots a day from `08:00:00`, 30 minutes each, `is_reserved=0`.
- Slot ids run doctor, then day, then time. Doctor 1 on `2026-01-05` is slots 1–16. Slot `id` belongs to doctor `floor((id-1)/480)+1`.

Slots 1–100 are reserved for the contract tests. k6 starts at slot 101.
