#!/bin/sh
# Prove that Deptrac reports a cross-module Internal import, then delete the bad file.
# Does not commit, does not create a branch, and does not leave the file behind.
set -eu

ROOT=$(CDPATH= cd -- "$(dirname "$0")/../../.." && pwd)
cd "$ROOT"

IMAGE="${TOOLS_IMAGE:-thesis-tools}"
BAD="src/Modules/Patient/Application/DeptracDemoViolation.php"
CACHE="/tmp/thesis-deptrac-demo.cache"

cleanup() {
    rm -f "$BAD"
}
trap cleanup EXIT INT TERM

cat > "$BAD" << 'EOF'
<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Application;

use Src\Modules\Doctor\Infrastructure\SlotModel;

final class DeptracDemoViolation
{
    public function leak(SlotModel $slot): void
    {
    }
}
EOF

echo "DELIBERATE VIOLATION"
echo "file: $BAD"
echo "imports: Src\\Modules\\Doctor\\Infrastructure\\SlotModel"
echo "rule: PatientInternal must not depend on DoctorInternal"
echo

set +e
OUTPUT=$(docker run --rm \
    -v "$ROOT":/work \
    -w /work \
    "$IMAGE" \
    deptrac analyse --config-file=harness/tools/deptrac/v2.yaml --cache-file="$CACHE" --no-progress 2>&1)
STATUS=$?
set -e

printf '%s\n' "$OUTPUT"
echo
echo "deptrac exit: $STATUS"

if [ "$STATUS" -eq 0 ]; then
    echo "FAIL: deptrac reported no violations for the deliberate import"
    exit 1
fi

COUNT=$(printf '%s\n' "$OUTPUT" | sed -n 's/^[[:space:]]*Violations[[:space:]]*\([0-9][0-9]*\).*/\1/p' | head -n 1)
if [ -z "$COUNT" ]; then
    COUNT=$(printf '%s\n' "$OUTPUT" | grep -c 'Violation' || true)
fi

echo "violation count: $COUNT"

if ! printf '%s\n' "$OUTPUT" | grep -q 'DeptracDemoViolation'; then
    echo "FAIL: output did not name DeptracDemoViolation"
    exit 1
fi

case "$COUNT" in
    ''|0)
        echo "FAIL: expected at least one violation"
        exit 1
        ;;
esac

cleanup
trap - EXIT

if [ -e "$BAD" ]; then
    echo "FAIL: bad file still exists"
    exit 1
fi

echo "removed: $BAD"
echo "demo result: violations reported and the tree has no bad file"
