# Cursor prompt pack: thesis experiment (v1 / v2 / v3)

Run the prompts in order. Start a NEW Cursor Agent chat for each prompt. Prompt 0 creates the context files that every later chat reads. Commit after each prompt. Do not skip the verification block at the end of each prompt.

Fixed decisions (override anything in the thesis text that disagrees):
- One system, three architectures, built in order: v1 layered monolith -> v2 modular monolith -> v3 microservices. Tags v1.0, v2.0, v3.0 on one linear Git history.
- Laravel 13 on PHP 8.4, MySQL 8.0, nginx + php-fpm, Docker Compose. (Laravel 13 needs PHP >= 8.3. PHP 8.2 reaches end of security support on 31 Dec 2026.)
- Health-tourism and the hybrid design are OUT. They do not test the thesis.
- Analysis tools (Deptrac, PhpMetrics) run in a separate tools container, not in the runtime image.
- Host: dedicated Linux server, Intel i7-6700 (4 cores / 8 threads: sibling pairs (0,4) (1,5) (2,6) (3,7)), 16 GB RAM, native Docker. Workspace: /var/www/preview/thesis (make sure the host nginx does not serve this folder; the JWT private keys are generated inside it).
- Resource envelope (replaces any 1 CPU / 512 MB wording in the thesis): NO CPU quotas (fractional quotas cause throttling stalls that compound across v3's hops). Instead the whole compose stack is pinned with `cpuset: "0,1,2,4,5,6"` and k6 runs on `3,7` via taskset. Memory caps, identical per container in all versions: app 384 MB, MySQL 512 MB, nginx/gateway 64 MB. Per-container CPU and memory use is reported next to the totals (H6).
- Published port: 127.0.0.1:8088 only (host nginx uses 80, another process uses 8080).
- Thesis text to update later: Appendix A.7 (limits) and Chapter 4 limitations (dedicated host, equal CPU pool, one machine for load generator and system).

---

## PROMPT 0: Context, rules, repo skeleton (no application code)

```
You are setting up a research repository for a Bachelor thesis. The code is a measurement instrument, not a product. Correctness of the comparison matters more than features.

THESIS (Albanian, IEEE): "Comparative analysis of software architecture in healthcare systems". Research question: under which conditions is a monolith, a modular monolith, or microservices the appropriate choice for a healthcare system. Method: build the SAME small healthcare system three times (v1 layered monolith, v2 modular monolith, v3 microservices), identical external API and identical stack, and measure the differences.

TASK 0 - create these files exactly, no application code yet:

1. AGENTS.md (short, points to docs/PROJECT_CONTEXT.md and .cursor/rules).
2. docs/PROJECT_CONTEXT.md containing sections:
   A. Goal and research questions RQ1-RQ3 (RQ1: measured trade-offs in performance, data consistency, operational complexity, fault isolation, change effort; RQ2: static analysis of OpenEMR/OpenMRS/Bahmni; RQ3: conditions for each style).
   B. Domain: modules Auth, Patient, Doctor (with schedules), Appointment, plus helper module Notifications (used only for the fault-isolation test).
   C. External API (identical in all versions, base path /api/v1):
      POST /auth/login -> {token}
      GET  /patients/{id}
      GET  /doctors/schedules?doctor_id=&date=
      POST /appointments  {patient_id, doctor_id, slot_id}
      Booking POST validates patient exists, reserves the doctor slot, stores the appointment, then calls Notifications.send (best-effort, errors caught and logged, booking still commits).
   D. Hypotheses H1-H6 and metrics:
      H1 modifiability: coupling + change effort for two fixed change requests (CR1: add a field to Patient and expose it in the appointment response -> touches 2 modules; CR2: add a rule inside Appointment only -> 1 module). Measure files/lines changed, modules/services touched, deploy units to redeploy.
      H2 performance: booking latency p50/p95 and req/s.
      H3 consistency: inject failure between "reserve slot" and "store appointment"; count slots reserved without appointment and appointments without reserved slot; time to consistency.
      H4 operational complexity: counts of deploy units, Dockerfiles, compose files, config files, commands from scratch, build time.
      H5 fault isolation: Notifications fault injected during load; measure booking success rate.
      H6 resources: docker stats per container and total (including DB containers and gateway).
   E. Controlled variables (MUST be identical across versions): Laravel/PHP versions, MySQL version, nginx+php-fpm config (opcache on, same pm settings), JWT mechanism (firebase/php-jwt, RS256, token verified locally in every service, token reused per virtual user), BCRYPT_ROUNDS fixed and identical, seed dataset (5000 patients, 100 doctors, 30 days of slots, generated deterministically from fixed seed 20260), same host machine; resource envelope: NO CPU quotas, whole stack pinned with `cpuset: "0,1,2,4,5,6"`, k6 pinned to cores 3,7 with taskset; memory caps identical per container in all versions (app 384 MB, MySQL 512 MB, nginx/gateway 64 MB); php-fpm `pm = static`, `pm.max_children = 4`; one shared MySQL config file (innodb_buffer_pool_size=128M, performance_schema=OFF, max_connections=40) mounted in every MySQL container; site published on 127.0.0.1:8088 only; a measured run starts only when the host load average (1 min) has been under 1 for 5 minutes, and load before/after is recorded.
   F. Rules: never change the external API between versions; never add features; never optimise one version unless the same optimisation is applied to all; every non-obvious decision goes into docs/DECISIONS.md with date and reason.
3. docs/DECISIONS.md with the table: ID | Date | Decision | Reason | Affects which version. Pre-fill D-001 (resource envelope: why no CPU quotas, cpuset pinning, memory caps, i7-6700 4C/8T host, v3 has more containers so a larger total, reported per container and in total), D-002 (port 127.0.0.1:8088), D-003 (harness runs in php:8.4-cli container, host PHP 8.3 is outside the experiment).
4. .cursor/rules/project.mdc  (frontmatter: alwaysApply: true) - 15 lines max, distilled from E and F.
5. .cursor/rules/laravel.mdc  (frontmatter: globs: ["**/*.php"], alwaysApply: false) - PSR-12, strict_types, no facades inside domain classes in v2/v3, thin controllers.
6. Repo skeleton:
   product code dirs are created later (app/ in v1, then src/ etc.).
   harness/            (benchmark + contract tests + data generator; same across all versions)
   harness/tools/      (Dockerfile: php 8.4-cli + deptrac + phpmetrics, pinned versions)
   docs/diagrams/
   docs/prompts/       (put these prompts here)
   .gitignore, README.md (how to run each tagged version via git worktree).
7. Migration-effort rule, written into README: effort between tags = `git diff --numstat vX vY -- . ':!harness' ':!docs' ':!README.md' ':!AGENTS.md' ':!.cursor'`. The harness must therefore NOT change product paths and product code must not depend on harness changes.

Do not install Laravel yet. Commit as "chore: project context and skeleton".
VERIFY: list the created files and print docs/PROJECT_CONTEXT.md section headings.
```

---

## PROMPT 0b: Host check script (run after Prompt 0, before Prompt 1)

```
Read AGENTS.md and docs/PROJECT_CONTEXT.md. Write harness/host/check.sh (bash, no sudo, read-only, prints PASS/FAIL per item) and harness/host/README.md. Checks:
- Docker Engine and Compose versions, daemon reachable, user in docker group.
- Port 8088 free on 127.0.0.1.
- lscpu model, cores, threads, sibling pairs; confirm cores 0,1,2,4,5,6 and 3,7 exist.
- CPU governor (report; warn if not `performance`), SMT state, memory total/available (warn below 12 GB available), swap and vm.swappiness.
- 1-min load average (warn if >= 1), top 5 CPU-consuming processes, list of other listening ports.
- k6 binary in PATH (if missing print the no-sudo install steps: download the release tarball into ~/bin), taskset available.
- php:8.4-cli and mysql:8.0 images pullable; `docker run --rm php:8.4-cli php -v`.
- Check that no web server on the host serves the thesis folder (grep nginx configs for the path; report only).
Also write harness/host/snapshot.sh that writes the same facts (plus kernel, Docker versions, git SHAs) to harness/results/ENVIRONMENT.md. Do not install anything. Commit "chore(harness): host check".
VERIFY: run check.sh and show the output.
```

---

## PROMPT 1: Shared dataset, contract tests, harness base

```
Read AGENTS.md and docs/PROJECT_CONTEXT.md first. Build only the shared harness; no product code.

1. harness/data/generate.php: deterministic generator (fixed seed 20260) writing CSV files to harness/data/out/: users.csv (every user gets the SAME precomputed bcrypt hash of one known test password, computed once at the fixed BCRYPT_ROUNDS and stored as a constant; password_hash() uses a random salt, so per-user hashing would break the identical-checksum requirement), patients.csv (5000), doctors.csv (100), slots.csv (every doctor, 30 days, 16 slots/day, column is_reserved=0). Same files feed all three versions. Include a checksum file so we can prove identical datasets.
2. harness/contract/: PHPUnit + Guzzle project, BASE_URL from env. Tests for the 4 endpoints: status codes, JSON shape, 401 without token, 404 unknown patient, 409 when slot already reserved, and that a successful booking marks the slot reserved and returns the appointment. These tests run unchanged against v1, v2, v3. Document the exact JSON schemas in harness/contract/API.md.
3. harness/bench/k6/: booking scenario script. Use login once per VU in setup/first iteration and reuse the token (login with bcrypt would otherwise dominate latency). Per iteration: GET patient, GET schedule, POST appointment on a unique free slot (pre-partition slots per VU so there are no conflicts). Executors: constant-arrival-rate at three fixed rates (LOW/MID/HIGH, configurable) instead of closed-model VU counts, with preAllocatedVUs/maxVUs set high enough that dropped_iterations stays 0. 1 min warm-up + 5 min measure, via separate scenarios so warm-up is excluded from stats. handleSummary writes JSON incl. p50, p95, p99, req/s, error rate, dropped_iterations.
4. harness/bench/run.sh <worktree-dir> <version-label>: placeholder that will later: bring up compose from the worktree, load data, run contract tests, run k6 x5, run fault tests, collect docker stats, tear down. Implement only the skeleton and a clear TODO list.

VERIFY: run generate.php twice and show identical checksums; run `php -l` on all PHP; show k6 script passes `k6 inspect`.
Commit "feat(harness): dataset, contract tests, k6 base".
```

---

## PROMPT 2: v1 layered monolith -> tag v1.0

```
Read AGENTS.md, docs/PROJECT_CONTEXT.md, harness/contract/API.md. Build v1: ONE Laravel 13 application (PHP 8.4), organised by TECHNICAL layers.

Structure: app/Http/Controllers, app/Http/Requests, app/Services, app/Repositories, app/Models, app/Support. All five domains (Auth, Patient, Doctor, Appointment, Notification) live in these shared folders. One MySQL database, foreign keys enabled. Controllers call services, services call repositories, and services may call each other freely (this is the normal layered style; do not add module boundaries).

Requirements:
- Endpoints exactly per API.md. JWT RS256 via firebase/php-jwt in a middleware; keys generated by a script and mounted, not committed.
- Booking in ONE DB transaction: lock slot row (SELECT ... FOR UPDATE), set is_reserved, insert appointment, commit; then call NotificationService::send() AFTER commit, wrapped in try/catch, log on failure.
- NotificationService: writes a row to a notifications table. Add a FAULT hook driven by env/file flag NOTIF_FAULT = none | exception | slow (sleep 3 s) | hang. Same hook must exist in every version (it is the H5 fault injector). Add a second flag BOOKING_FAULT_BETWEEN_STEPS = none | throw (throws after slot reserved and before appointment stored; in v1 the transaction rolls back) for the H3 test.
- Artisan command `benchmark:seed` importing harness/data/out/*.csv with bulk inserts.
- docker/: nginx.conf, php-fpm pool config (pm = static, pm.max_children = 4, identical in all versions), a shared docker/mysql.cnf (innodb_buffer_pool_size=128M, performance_schema=OFF, max_connections=40) mounted into MySQL, Dockerfile (php 8.4-fpm, opcache enabled, validate_timestamps=0), docker-compose.yml with services: nginx, app, mysql. Resource envelope per PROJECT_CONTEXT E: `cpuset: "0,1,2,4,5,6"` on every service, memory limits only (no cpus quota), ports "127.0.0.1:8088:80". Health endpoint GET /up.
- No cache, no queue workers, no Redis. Keep it boring.
- Unit tests only for booking logic (conflict, success).

VERIFY (all must pass before tagging): docker compose up from scratch; seed; run harness/contract against it; run a 30-second k6 smoke. Then record in docs/DECISIONS.md any choices you made. Commit, then `git tag v1.0`.
```

---

## PROMPT 3: v2 modular monolith -> tag v2.0

```
Read AGENTS.md, docs/PROJECT_CONTEXT.md, docs/DECISIONS.md. Refactor v1 into v2 on the same history. Behaviour and external API must not change; the contract tests must still pass unchanged.

Structure: one Laravel app, one process, one database, but code is split by DOMAIN under src/Modules/{Auth,Patient,Doctor,Appointment,Notification}. Each module has: Domain/ (entities, value objects), Application/ (services/use cases), Infrastructure/ (Eloquent models, repositories, migrations), Http/ (controllers, requests), and Contracts/ (the module's PUBLIC interfaces + DTOs). Hand-rolled: one ServiceProvider per module binding Contracts to implementations. Do NOT use a modules package.

Rules (enforced, not just documented):
- A module may depend only on its own code and on OTHER modules' Contracts/ namespace. No access to another module's Infrastructure, Eloquent models, or tables. No cross-module Eloquent relations. DB-level foreign keys may stay (shared database), record this in DECISIONS.md.
- Appointment books through PatientLookup and DoctorSlotReservation contracts (DTOs, not models), still inside one DB transaction.
- Deptrac: harness/tools has deptrac pinned; add deptrac.yaml with one layer per module split into Public (Contracts) and Internal; allowed rules as above. `deptrac analyse` must report 0 violations; add a deliberately-bad branch demo script that proves it reports violations (for the thesis).
- Keep NOTIF_FAULT and BOOKING_FAULT_BETWEEN_STEPS behaviour identical to v1.
- Same docker setup as v1 (same nginx/php-fpm config, same limits). Only change what the code move requires.

Also add deptrac configuration for v1 so the same cross-domain dependency metric can be measured on all three versions: map classes to domains by class-name/namespace regex collectors; the metric is "number of dependencies between different domains". Put the v1/v2/v3 configs under harness/tools/deptrac/ (harness, not product).

VERIFY: contract tests pass; deptrac 0 violations; k6 smoke passes; `git diff --numstat v1.0 HEAD -- . ':!harness' ':!docs'` printed into docs/migration-v1-v2.txt. Commit, then `git tag v2.0`.
```

---

## PROMPT 4: v3 microservices -> tag v3.0

```
Read AGENTS.md, docs/PROJECT_CONTEXT.md, docs/DECISIONS.md. Split v2 into v3. External API through the gateway must be byte-compatible with v1/v2 (contract tests unchanged).

Services (each its own Laravel 13 app under services/<name>, own Dockerfile, own MySQL container = database per service, no cross-DB access):
 auth-service, patient-service, doctor-service (schedules + slot reservation), appointment-service, notification-service.
Gateway: one nginx container routing by path (/api/v1/auth -> auth, /patients -> patient, /doctors -> doctor, /appointments -> appointment). It is a counted deploy unit.

Communication: synchronous REST with 2 s timeout between services. JWT: auth-service signs RS256; every other service verifies locally with the public key (no call to auth per request).

Booking flow in appointment-service (saga with compensation, no distributed transaction):
 1. GET patient-service /internal/patients/{id} (exists?)
 2. POST doctor-service /internal/slots/{id}/reserve (idempotent, returns 409 if taken)
 3. insert appointment in own DB; if this fails -> POST doctor-service /internal/slots/{id}/release (compensation) with retry up to 3 times, log each step with timestamps.
 4. POST notification-service /internal/notify best-effort, errors caught.
 BOOKING_FAULT_BETWEEN_STEPS=throw must throw after step 2 and before step 3, and must be able to ALSO skip the compensation when BOOKING_FAULT_NO_COMPENSATION=1 (to measure the worst case) and run compensation when 0 (to measure time to consistency).
 Add an endpoint or command that returns the list of orphan reservations and orphan appointments for the H3 checker.
- Dataset: `benchmark:seed` per service loads only its own tables from the shared CSVs.
- Same php-fpm settings (static, max_children 4), same mysql.cnf, same envelope as v1/v2 (cpuset on every service, memory caps app 384 MB / MySQL 512 MB / gateway 64 MB, no cpus quota), gateway published on 127.0.0.1:8088, same fault flags as v1/v2.
- docker-compose.yml brings up everything with ONE command; healthchecks and depends_on conditions.
- Do not add queues, brokers, service discovery, circuit breakers or caching. If you think one is needed, write it in DECISIONS.md and stop.

VERIFY: from-scratch compose up; contract tests pass through the gateway; k6 smoke passes; forced failure test shows orphan then compensation; print `git diff --numstat v2.0 HEAD -- . ':!harness' ':!docs'` into docs/migration-v2-v3.txt. Commit, then `git tag v3.0`.
```

---

## PROMPT 5: Benchmark runner and metrics (fills harness/bench/run.sh)

```
Read AGENTS.md, docs/PROJECT_CONTEXT.md, docs/DECISIONS.md. Implement the measurement pipeline in harness/ only. Product code at tags v1.0/v2.0/v3.0 must not be touched. For each version the runner does `git worktree add ../wt-<tag> <tag>` and runs the system from that worktree.

Implement, each as a script writing raw results to harness/results/<version>/<run-id>/ (JSON/CSV, never overwritten):
1. run.sh: full cycle per version: clean build (record build time), compose up (record time to healthy), seed, contract tests, warm-up, k6 at LOW/MID/HIGH x5 repetitions (random order of versions between repetitions to reduce drift), then tear down. k6 runs as a host binary under `taskset -c 3,7`. Before each measured run wait until the 1-min load average has been < 1 for 5 minutes (timeout and abort with a clear message); log load average and CPU temperature before and after each run; mark a run invalid if load exceeded 1.5 during it.
2. stats.sh: sample `docker stats --no-stream` every 2 s during idle (60 s) and during the HIGH run; per-container and total including DB and gateway.
3. fault_isolation.sh (H5): at MID rate, for 60 s inject each of NOTIF_FAULT=exception, slow, hang (in v3 additionally `docker stop notification`; in v1/v2 report that stopping the app container is structural, not a finding). Measure booking success rate and p95 per interval (before / during / after) and recovery time. Note: PHP-FPM kills only the failing request on a fatal error, so the informative fault is slow/hang (worker-pool exhaustion), not crash.
4. consistency.sh (H3): run N=200 bookings with BOOKING_FAULT_BETWEEN_STEPS=throw on 10% of requests; afterwards run the orphan checker; also run v3 with compensation off. Report orphan counts and time-to-consistency.
5. change_effort.sh (H1): apply CR1 and CR2 as prepared patch files on a fresh worktree of each tag (write the patches by hand per version into harness/changes/<tag>/CR1.patch, CR2.patch, each must keep contract tests passing, with CR1 adding `blood_type` or similar harmless field to Patient and the appointment response). Record files/lines changed, modules/services touched, containers needing rebuild.
6. coupling.sh (H1): in the tools container run PhpMetrics (Ca, Ce, instability per class; pin the version, note it is a 3.0 release candidate if so) AND the Deptrac cross-domain dependency count for each tag; for v3 count inter-service HTTP client calls as cross-service dependencies.
7. ops_complexity.sh (H4): count deploy units, Dockerfiles, compose files, other config files, commands from scratch to first successful request.
8. analyze.py: reads all results, outputs one tidy CSV per hypothesis and a summary table (median and min-max over 5 reps; no significance tests). Also writes data files for charts (no invented numbers).
9. harness/bench/PILOT.md: run one pilot at reduced duration first and write down the chosen LOW/MID/HIGH arrival rates HIGH is valid only when: dropped_iterations = 0, the busiest app container is the clear bottleneck (highest CPU share, workers busy), the pinned SUT cores are not all at 100% before that container saturates, and the k6 cores (3,7) stay below ~70%. If the whole stack pegs first, lower the arrival rate; never raise memory caps or add cores for one version only. Any change from the thesis protocol must be listed there.

Also write harness/results/ENVIRONMENT.md automatically (CPU model, cores, RAM, OS, Docker/compose/k6 versions, git SHAs of the tags).
VERIFY: dry-run everything at 20 s durations on v1.0 only; show the output folder tree.
```

---

## PROMPT 6: Architecture designs for the thesis (diagrams as code)

```
Read AGENTS.md and docs/PROJECT_CONTEXT.md. Generate the thesis architecture figures from the real repo at tags v1.0, v2.0, v3.0. Use Mermaid or PlantUML source files in docs/diagrams/src/ and render PNG + SVG to docs/diagrams/out/ (300 dpi PNG, white background, English labels, large readable fonts, consistent colours across versions, no tool logos). Every diagram must reflect what is actually in the code at that tag; if the code and a diagram disagree, fix the diagram and list the discrepancy.

Produce, for EACH of v1, v2, v3:
 a. Container/deployment diagram (nginx/gateway, app or services, databases, network) with resource limits annotated.
 b. Component/module diagram. v1: technical layers with real cross-domain calls drawn. v2: modules with Public (Contracts) vs Internal parts and the allowed dependencies from deptrac.yaml. v3: services, their databases, and REST calls.
 c. Sequence diagram of POST /appointments including the Notification call (v3 includes the compensation path).
Plus:
 d. One diagram of the three-step evolution v1 -> v2 -> v3 showing what changes and what stays.
 e. Deptrac-generated dependency graph for v1 and v2 (image output from the tool).
 f. Test-bed diagram: k6 -> gateway/nginx -> system, fault injector, docker stats sampler, results store.
 g. A short docs/diagrams/FIGURES.md listing each figure with a proposed Albanian caption in the thesis style "Figura 4.x. ... Burimi: Përpunuar nga autori." and the file name.
VERIFY: all sources render without errors; list files; no diagram has overlapping labels (open each PNG and check).
```

---

## Notes to run these safely
- If Cursor wants to add features, caches or queues, refuse. Every optimisation breaks the comparison.
- After prompt 4, stop and run the three contract suites by hand before starting prompt 5.
- Prompt 5 produces the numbers for Chapter 5. Do not write Chapter 5 text before `analyze.py` output exists.