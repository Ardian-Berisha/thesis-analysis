# Project context

Comparative analysis of software architecture in healthcare systems (bachelor thesis, Albanian, IEEE). The code is a measurement instrument: the same small healthcare system is built three times so the architectures can be compared under controlled conditions.

Fixed build order, one linear Git history:

1. **v1** — layered monolith (tag `v1.0`)
2. **v2** — modular monolith (tag `v2.0`)
3. **v3** — microservices (tag `v3.0`)

Health-tourism and any hybrid design are out of scope. They do not test the thesis.

## A. Goal and research questions

**Goal.** Determine under which conditions a monolith, a modular monolith, or microservices is the appropriate choice for a healthcare system, by building the same system three times with an identical external API and an identical stack, then measuring the differences.

**RQ1.** What are the measured trade-offs among a layered monolith, a modular monolith, and microservices in performance, data consistency, operational complexity, fault isolation, and change effort?

**RQ2.** What does static analysis of OpenEMR, OpenMRS, and Bahmni show about how existing healthcare systems are structured?

**RQ3.** Under which conditions is each architectural style the appropriate choice?

## B. Domain

Five modules. Four are part of the product behaviour; the fifth exists only so fault isolation can be measured.

| Module | Responsibility |
| --- | --- |
| Auth | Login and JWT issuance. |
| Patient | Patient records. |
| Doctor | Doctors and their schedules (bookable slots). |
| Appointment | Booking: validate the patient, reserve a slot, store the appointment. |
| Notifications | Helper module used only for the fault-isolation test. Booking calls `Notifications.send` after the appointment is stored. The call is best-effort: errors are caught and logged, and the booking still commits. |

## C. External API

Identical in v1, v2, and v3. Base path: `/api/v1`.

| Method | Path | Behaviour |
| --- | --- | --- |
| POST | `/auth/login` | Returns `{token}`. |
| GET | `/patients/{id}` | Returns one patient. |
| GET | `/doctors/schedules?doctor_id=&date=` | Returns that doctor's slots for the date. |
| POST | `/appointments` | Body `{patient_id, doctor_id, slot_id}`. |

Booking (`POST /appointments`) does four things in order:

1. Validate that the patient exists.
2. Reserve the doctor slot.
3. Store the appointment.
4. Call `Notifications.send`. This step is best-effort: errors are caught and logged, and the booking still commits.

## D. Hypotheses and metrics

**H1 — modifiability.** Coupling and change effort for two fixed change requests.

- **CR1:** add a field to Patient and expose it in the appointment response. Touches 2 modules.
- **CR2:** add a rule inside Appointment only. Touches 1 module.

Metrics: files changed, lines changed, modules or services touched, deploy units that must be redeployed.

**H2 — performance.** Booking latency (p50, p95) and throughput (requests per second).

**H3 — consistency.** Inject a failure between "reserve slot" and "store appointment". Count slots reserved without an appointment, and appointments without a reserved slot. Measure time to consistency.

**H4 — operational complexity.** Counts of deploy units, Dockerfiles, compose files, config files, commands required from scratch, and build time.

**H5 — fault isolation.** Inject a Notifications fault during load. Measure the booking success rate.

**H6 — resources.** `docker stats` per container and in total, including database containers and the gateway. A larger v3 total is expected because v3 has more containers; both the per-container figures and the total are reported.

## E. Controlled variables

These must be identical across v1, v2, and v3.

- Laravel 13 on PHP 8.4. MySQL 8.0. nginx + php-fpm. Docker Compose on the host.
- nginx and php-fpm configuration: opcache on, same process-manager settings. php-fpm `pm = static`, `pm.max_children = 4`.
- JWT: `firebase/php-jwt`, RS256. The token is verified locally in every service. Each virtual user logs in once and reuses the token.
- `BCRYPT_ROUNDS` fixed and identical in every version.
- Seed dataset: 5000 patients, 100 doctors, 30 days of slots, generated deterministically from fixed seed `20260`.
- Same host machine for every measured run.
- Resource envelope: no CPU quotas. Fractional quotas cause throttling stalls that compound across v3's hops. The whole Compose stack is pinned with `cpuset: "0,1,2,4,5,6"`. k6 runs on cores `3,7` via `taskset`. Memory caps, identical per container in all versions: app 384 MB, MySQL 512 MB, nginx/gateway 64 MB.
- One shared MySQL config file (`innodb_buffer_pool_size=128M`, `performance_schema=OFF`, `max_connections=40`) mounted in every MySQL container.
- The site is published on `127.0.0.1:8088` only.
- A measured run starts only when the host 1-minute load average has been under 1 for 5 minutes. Load is recorded before and after the run.
- Analysis tools (Deptrac, PhpMetrics) run in a separate tools container, not in the runtime image.

Host: dedicated Linux server, Intel i7-6700 (4 cores / 8 threads; sibling pairs (0,4), (1,5), (2,6), (3,7)), 16 GB RAM, native Docker. Workspace: `/var/www/preview/thesis`. Host nginx must not serve this folder; JWT private keys are generated inside it.

## F. Rules

- Never change the external API between versions.
- Never add features.
- Never optimise one version unless the same optimisation is applied to all versions.
- Every non-obvious decision goes into `docs/DECISIONS.md` with the date and the reason.
- The harness must not change product paths. Product code must not depend on harness changes. Migration effort between tags is measured with the command in the README, which excludes harness, docs, and agent files.
