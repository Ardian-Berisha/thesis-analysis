# Host check

Read-only checks for the machine that will run v1, v2, and v3. Neither script uses sudo or installs packages.

```bash
harness/host/check.sh
harness/host/snapshot.sh
```

`check.sh` prints `PASS`, `FAIL`, or `WARN` per item and exits non-zero when any item fails. Warnings (governor not `performance`, SMT off, under 12 GB available, 1-minute load average at or above 1) do not fail the script. If `k6` is missing it prints a no-sudo install: download the Grafana k6 release tarball into `~/bin`.

`snapshot.sh` writes the same facts, plus kernel, Docker and Compose versions, and git SHAs, to `harness/results/ENVIRONMENT.md`.

What is checked:

- Docker Engine and Compose versions, daemon reachable, current user in the `docker` group.
- Port 8088 free.
- CPU model, core and thread counts, sibling pairs, and that logical CPUs 0, 1, 2, 4, 5, 6 and 3, 7 exist.
- CPU governor, SMT, memory, swap, `vm.swappiness`.
- Load average, top 5 CPU processes, listening TCP ports.
- `k6` and `taskset` on `PATH`.
- `php:8.4-cli` and `mysql:8.0` pullable, then `docker run --rm php:8.4-cli php -v`.
- Whether any readable nginx config refers to `/var/www/preview/thesis` (report only; the script does not edit nginx).
