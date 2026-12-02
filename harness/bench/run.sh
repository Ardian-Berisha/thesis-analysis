#!/usr/bin/env bash
# Placeholder for the measurement cycle. Prompt 5 fills this in.
# Usage: harness/bench/run.sh <worktree-dir> <version-label>
set -u

if [ "$#" -ne 2 ]; then
  echo "usage: harness/bench/run.sh <worktree-dir> <version-label>" >&2
  exit 2
fi

WORKTREE="$1"
LABEL="$2"

if [ ! -d "$WORKTREE" ]; then
  echo "worktree directory not found: ${WORKTREE}" >&2
  exit 2
fi

case "$LABEL" in
  v1|v2|v3|v1.0|v2.0|v3.0) ;;
  *)
    echo "version label must be v1, v2, v3, or the matching tag" >&2
    exit 2
    ;;
esac

echo "skeleton only: ${LABEL} at ${WORKTREE}"
echo "TODO bring the compose stack up from the worktree (build time, time to healthy)"
echo "TODO load harness/data/out into the version under test"
echo "TODO run harness/contract against http://127.0.0.1:8088"
echo "TODO run harness/bench/k6/booking.js five times at LOW, MID, and HIGH (taskset -c 3,7)"
echo "TODO run the fault-isolation and consistency probes"
echo "TODO sample docker stats (per container and total)"
echo "TODO tear the stack down"
exit 0
