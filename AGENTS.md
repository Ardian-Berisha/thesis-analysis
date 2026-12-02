# Agents

This repository is a measurement instrument for a bachelor thesis. Correctness of the comparison matters more than features.

Read these before changing anything:

- [docs/PROJECT_CONTEXT.md](docs/PROJECT_CONTEXT.md) — research questions, domain, API, hypotheses, controlled variables, and rules.
- [docs/DECISIONS.md](docs/DECISIONS.md) — recorded decisions. Add a row for every non-obvious choice.
- [.cursor/rules/](.cursor/rules/) — short invariants that apply while editing.

Build order is fixed: v1 layered monolith, then v2 modular monolith, then v3 microservices. One linear Git history, tags `v1.0`, `v2.0`, `v3.0`. Do not add features, caches, queues, or version-specific optimisations.
