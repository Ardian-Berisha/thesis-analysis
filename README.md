# Thesis experiment

Same small healthcare API, three architectures, one linear history.

| Tag | Architecture | Where the code will live |
| --- | --- | --- |
| `v1.0` | Layered monolith | `app/` (created in prompt 2) |
| `v2.0` | Modular monolith | `src/Modules/` (created in prompt 3) |
| `v3.0` | Microservices | `services/` plus a gateway (created in prompt 4) |

Stack (identical in every tag): Laravel 13, PHP 8.4, MySQL 8.0, nginx + php-fpm, Docker Compose. The site listens on `127.0.0.1:8088` only.

Read [docs/PROJECT_CONTEXT.md](docs/PROJECT_CONTEXT.md) and [docs/DECISIONS.md](docs/DECISIONS.md) before changing code. Agent instructions are in [AGENTS.md](AGENTS.md).

## Run a tagged version

Product code is not in this commit. After a version is tagged, check it out in its own worktree so the three stacks can be built and measured without switching the working tree:

```bash
git fetch --tags
git worktree add ../thesis-v1 v1.0
git worktree add ../thesis-v2 v2.0
git worktree add ../thesis-v3 v3.0
```

From the worktree (once that version's Compose file exists):

```bash
docker compose up -d --build
# seed, contract tests, and k6 are run by harness/bench/run.sh
docker compose down -v
```

Remove a worktree when the run is finished:

```bash
git worktree remove ../thesis-v1
```

The harness (`harness/`) is shared. It must keep working against every tag. Do not put product-only code in the harness, and do not import harness code from the product.

## Migration effort between tags

Effort between two tags counts product changes only. Harness, docs, this README, agent rules, and `AGENTS.md` are excluded:

```bash
git diff --numstat vX vY -- . ':!harness' ':!docs' ':!README.md' ':!AGENTS.md' ':!.cursor'
```

Because of that exclusion, the harness must not change product paths, and product code must not depend on harness changes. A harness edit would otherwise disappear from the effort number while still altering what was measured.

## Layout

```
harness/            benchmark, contract tests, data generator (same for all versions)
harness/tools/      analysis image: php:8.4-cli, Deptrac, PhpMetrics (pinned; not in the runtime image)
docs/diagrams/      architecture figures
docs/prompts/       cursor prompt pack, in run order
```
