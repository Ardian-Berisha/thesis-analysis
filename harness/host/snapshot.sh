#!/usr/bin/env bash
# Write a point-in-time environment record. Read-only. No sudo, no installs.
set -u

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
OUT="${ROOT}/harness/results/ENVIRONMENT.md"
mkdir -p "${ROOT}/harness/results"

kernel="$(uname -srmo 2>/dev/null || uname -a)"
os="$(. /etc/os-release 2>/dev/null && printf '%s %s' "${NAME:-}" "${VERSION:-}" || echo unknown)"
model="$(lscpu 2>/dev/null | awk -F: '/Model name/ {sub(/^ +/, "", $2); print $2; exit}')"
cpus="$(lscpu 2>/dev/null | awk -F: '/^CPU\(s\)/ {gsub(/ /, "", $2); print $2; exit}')"
cores="$(lscpu 2>/dev/null | awk -F: '/^Core\(s\) per socket/ {gsub(/ /, "", $2); print $2; exit}')"
threads="$(lscpu 2>/dev/null | awk -F: '/^Thread\(s\) per core/ {gsub(/ /, "", $2); print $2; exit}')"
siblings=""
for cpu in 0 1 2 3 4 5 6 7; do
  sib="/sys/devices/system/cpu/cpu${cpu}/topology/thread_siblings_list"
  if [ -r "$sib" ]; then
    siblings="${siblings}cpu${cpu}=$(cat "$sib") "
  else
    siblings="${siblings}cpu${cpu}=missing "
  fi
done
gov="$(cat /sys/devices/system/cpu/cpu0/cpufreq/scaling_governor 2>/dev/null || echo unknown)"
smt="$(cat /sys/devices/system/cpu/smt/active 2>/dev/null || echo unknown)"
mem="$(awk '/^MemTotal:/ {printf "%.1f GiB", $2/1024/1024}' /proc/meminfo 2>/dev/null || echo unknown)"
avail="$(awk '/^MemAvailable:/ {printf "%.1f GiB", $2/1024/1024}' /proc/meminfo 2>/dev/null || echo unknown)"
swap="$(swapon --noheadings --show=NAME,SIZE,USED 2>/dev/null | paste -sd '; ' -)"
swappiness="$(cat /proc/sys/vm/swappiness 2>/dev/null || echo unknown)"
loadavg="$(cat /proc/loadavg 2>/dev/null || echo unknown)"
docker_client="$(docker --version 2>&1 || echo 'docker client missing')"
docker_engine="$(docker info --format '{{.ServerVersion}}' 2>/dev/null || echo unreachable)"
compose="$(docker compose version 2>&1 | head -n 1 || true)"
if [ -z "$compose" ]; then
  compose="$(docker-compose version 2>&1 | head -n 1 || echo 'compose missing')"
fi
k6="$(k6 version 2>&1 | head -n 1 || echo 'k6 not in PATH')"
taskset_path="$(command -v taskset 2>/dev/null || echo missing)"
php_image="$(docker image inspect php:8.4-cli --format '{{.Id}}' 2>/dev/null || echo 'not present locally')"
mysql_image="$(docker image inspect mysql:8.0 --format '{{.Id}}' 2>/dev/null || echo 'not present locally')"

cd "$ROOT"
head_sha="$(git rev-parse HEAD 2>/dev/null || echo 'not a git repo')"
head_short="$(git rev-parse --short HEAD 2>/dev/null || echo none)"
tags="$(git tag --points-at HEAD 2>/dev/null | paste -sd ', ' -)"
tag_list="$(git tag -l 'v*' 2>/dev/null | while read -r t; do
  printf '%s %s\n' "$t" "$(git rev-parse --short "$t" 2>/dev/null || echo missing)"
done)"

top="$(ps -eo pid,pcpu,pmem,comm --sort=-pcpu 2>/dev/null | head -n 6)"
listeners="$(ss -ltn 2>/dev/null || echo 'ss not available')"
port8088="$(ss -ltnH 'sport = :8088' 2>/dev/null || true)"
nginx_note="no readable nginx reference to ${ROOT}"
if [ -d /etc/nginx ]; then
  hits="$(grep -R -n -F "$ROOT" /etc/nginx 2>/dev/null || true)"
  if [ -n "$hits" ]; then
    nginx_note="$hits"
  fi
fi

{
  echo "# Environment"
  echo
  echo "Captured: $(date -u '+%Y-%m-%dT%H:%M:%SZ')"
  echo
  echo "## Host"
  echo
  echo "- OS: ${os}"
  echo "- Kernel: ${kernel}"
  echo "- CPU: ${model:-unknown}"
  echo "- Logical CPUs: ${cpus:-?} (cores/socket ${cores:-?}, threads/core ${threads:-?})"
  echo "- Sibling lists: ${siblings}"
  echo "- Governor (cpu0): ${gov}"
  echo "- SMT active: ${smt}"
  echo "- Memory total: ${mem}"
  echo "- Memory available: ${avail}"
  echo "- Swap: ${swap:-none}"
  echo "- vm.swappiness: ${swappiness}"
  echo "- Load average: ${loadavg}"
  echo
  echo "## Tooling"
  echo
  echo "- Docker client: ${docker_client}"
  echo "- Docker engine: ${docker_engine}"
  echo "- Compose: ${compose}"
  echo "- k6: ${k6}"
  echo "- taskset: ${taskset_path}"
  echo "- php:8.4-cli: ${php_image}"
  echo "- mysql:8.0: ${mysql_image}"
  echo
  echo "## Git"
  echo
  echo "- HEAD: ${head_sha} (${head_short})"
  echo "- Tags pointing at HEAD: ${tags:-none}"
  echo "- Version tags:"
  echo
  if [ -n "$tag_list" ]; then
    echo '```'
    echo "$tag_list"
    echo '```'
  else
    echo "(no v* tags yet)"
  fi
  echo
  echo "## Load and ports at capture"
  echo
  echo '```'
  echo "$top"
  echo '```'
  echo
  echo "Port 8088 listeners:"
  echo
  echo '```'
  if [ -n "$port8088" ]; then
    echo "$port8088"
  else
    echo "(none)"
  fi
  echo '```'
  echo
  echo "All listening TCP sockets:"
  echo
  echo '```'
  echo "$listeners"
  echo '```'
  echo
  echo "## Thesis folder exposure"
  echo
  echo '```'
  echo "$nginx_note"
  echo '```'
} > "$OUT"

echo "wrote ${OUT}"
