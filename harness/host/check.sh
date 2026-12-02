#!/usr/bin/env bash
# Read-only host check for the thesis experiment. No sudo, no installs.
set -u

FAILS=0
WARNS=0
THESIS_DIR="/var/www/preview/thesis"

pass() { printf 'PASS  %s\n' "$*"; }
fail() { printf 'FAIL  %s\n' "$*"; FAILS=$((FAILS + 1)); }
warn() { printf 'WARN  %s\n' "$*"; WARNS=$((WARNS + 1)); }
info() { printf '      %s\n' "$*"; }

section() { printf '\n== %s ==\n' "$*"; }

section "Docker"
if command -v docker >/dev/null 2>&1; then
  pass "docker client: $(docker --version 2>&1)"
else
  fail "docker client not in PATH"
fi

if docker info >/dev/null 2>&1; then
  engine="$(docker info --format '{{.ServerVersion}}' 2>/dev/null || true)"
  pass "Docker daemon reachable (engine ${engine:-unknown})"
else
  fail "Docker daemon not reachable (docker info failed)"
fi

if docker compose version >/dev/null 2>&1; then
  pass "compose: $(docker compose version 2>&1 | head -n 1)"
elif command -v docker-compose >/dev/null 2>&1; then
  pass "compose: $(docker-compose version 2>&1 | head -n 1)"
else
  fail "Docker Compose not available (docker compose / docker-compose)"
fi

if id -nG 2>/dev/null | tr ' ' '\n' | grep -qx 'docker'; then
  pass "user $(id -un) is in the docker group"
else
  fail "user $(id -un) is not in the docker group (groups: $(id -nG 2>/dev/null || echo unknown))"
fi

section "Port 8088"
if command -v ss >/dev/null 2>&1; then
  listeners="$(ss -ltnH 'sport = :8088' 2>/dev/null || true)"
else
  listeners="$(netstat -ltn 2>/dev/null | awk '$4 ~ /:8088$/ {print}' || true)"
fi
if [ -z "$listeners" ]; then
  pass "127.0.0.1:8088 is free (nothing listening on port 8088)"
else
  fail "port 8088 is already in use"
  info "$listeners"
fi

section "CPU topology"
if ! command -v lscpu >/dev/null 2>&1; then
  fail "lscpu not available"
else
  model="$(lscpu | awk -F: '/Model name/ {sub(/^ +/, "", $2); print $2; exit}')"
  cores="$(lscpu | awk -F: '/^Core\(s\) per socket/ {gsub(/ /, "", $2); print $2; exit}')"
  threads="$(lscpu | awk -F: '/^Thread\(s\) per core/ {gsub(/ /, "", $2); print $2; exit}')"
  sockets="$(lscpu | awk -F: '/^Socket\(s\)/ {gsub(/ /, "", $2); print $2; exit}')"
  cpus="$(lscpu | awk -F: '/^CPU\(s\)/ {gsub(/ /, "", $2); print $2; exit}')"
  info "model: ${model:-unknown}"
  info "sockets: ${sockets:-?}  cores/socket: ${cores:-?}  threads/core: ${threads:-?}  logical CPUs: ${cpus:-?}"
  pass "lscpu readable"

  info "sibling pairs (thread_siblings_list):"
  missing=0
  for cpu in 0 1 2 3 4 5 6 7; do
    sib="/sys/devices/system/cpu/cpu${cpu}/topology/thread_siblings_list"
    if [ -e "/sys/devices/system/cpu/cpu${cpu}" ]; then
      if [ -r "$sib" ]; then
        info "  cpu${cpu} siblings $(cat "$sib")"
      else
        info "  cpu${cpu} present, siblings unreadable"
      fi
    else
      info "  cpu${cpu} MISSING"
      missing=$((missing + 1))
    fi
  done
  if [ "$missing" -eq 0 ]; then
    pass "logical CPUs 0,1,2,4,5,6 (stack) and 3,7 (k6) all exist"
  else
    fail "expected logical CPUs 0-7; ${missing} of 0,1,2,3,4,5,6,7 are missing"
  fi
fi

section "CPU governor, SMT, memory, swap"
gov_bad=0
gov_seen=""
for gov_file in /sys/devices/system/cpu/cpu*/cpufreq/scaling_governor; do
  [ -e "$gov_file" ] || continue
  g="$(cat "$gov_file" 2>/dev/null || echo unreadable)"
  gov_seen="${gov_seen} ${g}"
  if [ "$g" != "performance" ]; then
    gov_bad=$((gov_bad + 1))
  fi
done
if [ -z "$gov_seen" ]; then
  warn "CPU governor not readable (no cpufreq scaling_governor)"
else
  uniq_gov="$(printf '%s\n' $gov_seen | sort -u | tr '\n' ' ' | sed 's/ $//')"
  if [ "$gov_bad" -eq 0 ]; then
    pass "CPU governor is performance on every readable CPU"
  else
    warn "CPU governor is not performance everywhere (seen: ${uniq_gov})"
  fi
fi

if [ -r /sys/devices/system/cpu/smt/active ]; then
  smt="$(cat /sys/devices/system/cpu/smt/active)"
  if [ "$smt" = "1" ]; then
    pass "SMT active (1)"
  else
    warn "SMT not active (smt/active=${smt}); sibling-pair pinning assumes SMT on"
  fi
elif [ "${threads:-0}" = "2" ]; then
  pass "SMT appears on (2 threads per core)"
else
  warn "SMT state unknown"
fi

if [ -r /proc/meminfo ]; then
  mem_kb="$(awk '/^MemTotal:/ {print $2}' /proc/meminfo)"
  avail_kb="$(awk '/^MemAvailable:/ {print $2}' /proc/meminfo)"
  mem_gb="$(awk -v k="$mem_kb" 'BEGIN {printf "%.1f", k/1024/1024}')"
  avail_gb="$(awk -v k="$avail_kb" 'BEGIN {printf "%.1f", k/1024/1024}')"
  info "memory total ${mem_gb} GiB, available ${avail_gb} GiB"
  # 12 GiB = 12 * 1024 * 1024 KiB
  if [ "$avail_kb" -lt 12582912 ]; then
    warn "available memory ${avail_gb} GiB is below 12 GiB"
  else
    pass "available memory ${avail_gb} GiB (>= 12 GiB)"
  fi
else
  fail "cannot read /proc/meminfo"
fi

if command -v swapon >/dev/null 2>&1; then
  swap_lines="$(swapon --noheadings --show=NAME,SIZE,USED 2>/dev/null || true)"
  if [ -z "$swap_lines" ]; then
    info "swap: none"
  else
    info "swap:"
    while IFS= read -r line; do
      info "  $line"
    done <<< "$swap_lines"
  fi
fi
if [ -r /proc/sys/vm/swappiness ]; then
  info "vm.swappiness=$(cat /proc/sys/vm/swappiness)"
  pass "vm.swappiness readable"
else
  warn "vm.swappiness not readable"
fi

section "Load and listeners"
if [ -r /proc/loadavg ]; then
  load1="$(awk '{print $1}' /proc/loadavg)"
  info "load average (1/5/15): $(cat /proc/loadavg)"
  load_high="$(awk -v l="$load1" 'BEGIN {print (l >= 1) ? 1 : 0}')"
  if [ "$load_high" -eq 1 ]; then
    warn "1-min load average ${load1} is >= 1 (a measured run must wait until it stays under 1 for 5 minutes)"
  else
    pass "1-min load average ${load1} is under 1"
  fi
else
  fail "cannot read /proc/loadavg"
fi

info "top 5 CPU-consuming processes:"
ps -eo pid,pcpu,pmem,comm --sort=-pcpu 2>/dev/null | head -n 6 | while IFS= read -r line; do
  info "  $line"
done

info "listening TCP ports:"
if command -v ss >/dev/null 2>&1; then
  ss -ltn 2>/dev/null | while IFS= read -r line; do
    info "  $line"
  done
else
  warn "ss not available; cannot list listening ports"
fi

section "k6 and taskset"
if command -v k6 >/dev/null 2>&1; then
  pass "k6: $(k6 version 2>&1 | head -n 1)"
else
  fail "k6 not in PATH"
  info "install without sudo (release tarball into ~/bin):"
  info "  mkdir -p \"\$HOME/bin\""
  info "  VER=\$(curl -fsSL https://api.github.com/repos/grafana/k6/releases/latest | sed -n 's/.*\"tag_name\": *\"v\\{0,1\\}\\([^\"]*\\)\".*/\\1/p' | head -n 1)"
  info "  curl -fsSL -o /tmp/k6.tgz \"https://github.com/grafana/k6/releases/download/v\${VER}/k6-v\${VER}-linux-amd64.tar.gz\""
  info "  tar -xzf /tmp/k6.tgz -C \"\$HOME/bin\" --strip-components=1 \"k6-v\${VER}-linux-amd64/k6\""
  info "  chmod +x \"\$HOME/bin/k6\""
  info "  export PATH=\"\$HOME/bin:\$PATH\"   # and add that line to the shell profile"
fi

if command -v taskset >/dev/null 2>&1; then
  pass "taskset: $(command -v taskset)"
else
  fail "taskset not in PATH (package util-linux)"
fi

section "Images"
if docker info >/dev/null 2>&1; then
  for image in php:8.4-cli mysql:8.0; do
    if docker image inspect "$image" >/dev/null 2>&1; then
      pass "image ${image} present locally"
    else
      info "pulling ${image} (not installed on the host; image only)"
      if docker pull "$image"; then
        pass "image ${image} pullable"
      else
        fail "image ${image} not pullable"
      fi
    fi
  done
  if docker image inspect php:8.4-cli >/dev/null 2>&1; then
    info "php:8.4-cli php -v:"
    if docker run --rm php:8.4-cli php -v; then
      pass "docker run --rm php:8.4-cli php -v"
    else
      fail "docker run php:8.4-cli php -v failed"
    fi
  fi
else
  fail "skipped image checks because the Docker daemon is unreachable"
fi

section "Host web server and thesis folder"
info "looking for ${THESIS_DIR} in nginx configs (report only)"
nginx_hits=""
nginx_unreadable=0
if [ -d /etc/nginx ]; then
  if grep -R -n -F "$THESIS_DIR" /etc/nginx >/tmp/thesis-nginx-grep.txt 2>/tmp/thesis-nginx-grep.err; then
    nginx_hits="$(cat /tmp/thesis-nginx-grep.txt)"
  fi
  if [ -s /tmp/thesis-nginx-grep.err ]; then
    nginx_unreadable=1
    info "some nginx paths were not readable:"
    while IFS= read -r line; do
      info "  $line"
    done < /tmp/thesis-nginx-grep.err
  fi
else
  info "/etc/nginx does not exist"
fi
rm -f /tmp/thesis-nginx-grep.txt /tmp/thesis-nginx-grep.err

if [ -n "$nginx_hits" ]; then
  fail "nginx config references ${THESIS_DIR} (host must not serve this folder; JWT keys live here)"
  while IFS= read -r line; do
    info "  $line"
  done <<< "$nginx_hits"
elif [ "$nginx_unreadable" -eq 1 ]; then
  warn "could not fully read nginx configs; no readable reference to ${THESIS_DIR} was found"
else
  pass "no nginx config reference to ${THESIS_DIR}"
fi

section "Summary"
info "FAIL=${FAILS}  WARN=${WARNS}"
if [ "$FAILS" -eq 0 ]; then
  pass "host check finished with no failures"
  exit 0
fi
fail "host check finished with ${FAILS} failure(s)"
exit 1
