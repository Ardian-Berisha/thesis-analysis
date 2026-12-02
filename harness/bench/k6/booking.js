import http from 'k6/http';
import exec from 'k6/execution';
import { check } from 'k6';

// Open-model booking load. Each VU logs in once and reuses the token.
// Slots are partitioned by VU so iterations never collide.
// Slots 1..100 are left for harness/contract. Slot ids match harness/data/generate.php:
// doctor = floor((id-1)/480)+1, day index = floor(((id-1)%480)/16), day 0 = 2026-01-05.

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8088';
const PROFILE = String(__ENV.K6_PROFILE || 'low').toLowerCase();
const RATES = {
  low: Number(__ENV.RATE_LOW || 10),
  mid: Number(__ENV.RATE_MID || 30),
  high: Number(__ENV.RATE_HIGH || 80),
};
const rate = RATES[PROFILE] || RATES.low;
const warmup = __ENV.WARMUP_DURATION || '1m';
const measure = __ENV.MEASURE_DURATION || '5m';
const preAllocatedVUs = Number(__ENV.PRE_ALLOCATED_VUS || 50);
const maxVUs = Number(__ENV.MAX_VUS || 100);

const PATIENTS = 5000;
const SLOTS_PER_DOCTOR = 480;
const SLOTS_PER_DAY = 16;
const TOTAL_SLOTS = 48000;
const SLOT_START = Number(__ENV.K6_SLOT_START || 101);
const PER_VU = Math.floor((TOTAL_SLOTS - SLOT_START + 1) / maxVUs);
const FIRST_DAY = '2026-01-05';
const PASSWORD = __ENV.CONTRACT_PASSWORD || 'benchmark-password';

let token = '';

function arrival(phase, startTime, duration) {
  return {
    executor: 'constant-arrival-rate',
    rate: rate,
    timeUnit: '1s',
    duration: duration,
    preAllocatedVUs: preAllocatedVUs,
    maxVUs: maxVUs,
    startTime: startTime,
    exec: 'book',
    tags: { phase: phase },
  };
}

export const options = {
  summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(50)', 'p(90)', 'p(95)', 'p(99)'],
  scenarios: {
    warmup: arrival('warmup', '0s', warmup),
    measure: arrival('measure', warmup, measure),
  },
};

function pad4(n) {
  return String(n).padStart(4, '0');
}

function addDays(iso, days) {
  const parts = iso.split('-');
  const utc = Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
  const next = new Date(utc + days * 86400000);
  const month = String(next.getUTCMonth() + 1).padStart(2, '0');
  const day = String(next.getUTCDate()).padStart(2, '0');
  return next.getUTCFullYear() + '-' + month + '-' + day;
}

function slotMeta(slotId) {
  const zero = slotId - 1;
  return {
    doctorId: Math.floor(zero / SLOTS_PER_DOCTOR) + 1,
    date: addDays(FIRST_DAY, Math.floor((zero % SLOTS_PER_DOCTOR) / SLOTS_PER_DAY)),
  };
}

function login(vu) {
  const patientId = ((vu - 1) % PATIENTS) + 1;
  const res = http.post(
    BASE_URL + '/api/v1/auth/login',
    JSON.stringify({
      email: 'patient' + pad4(patientId) + '@example.test',
      password: PASSWORD,
    }),
    {
      headers: { 'Content-Type': 'application/json' },
      tags: { name: 'login', phase: exec.scenario.name },
    },
  );
  check(res, { 'login 200': function (r) { return r.status === 200; } });
  const body = res.json();
  return body && body.token ? String(body.token) : '';
}

export function book() {
  const vu = exec.vu.idInTest;
  if (token === '') {
    token = login(vu);
  }

  const iteration = exec.vu.iterationInInstance;
  const slotId = SLOT_START + (vu - 1) * PER_VU + iteration;
  const phase = exec.scenario.name;
  if (iteration >= PER_VU || slotId > TOTAL_SLOTS) {
    check({ ok: false }, { 'slot partition not exhausted': function (s) { return s.ok; } });
    return;
  }

  const meta = slotMeta(slotId);
  const patientId = ((slotId - 1) % PATIENTS) + 1;
  const headers = {
    Authorization: 'Bearer ' + token,
    'Content-Type': 'application/json',
  };

  const patient = http.get(BASE_URL + '/api/v1/patients/' + patientId, {
    headers: headers,
    tags: { name: 'get_patient', phase: phase },
  });
  check(patient, { 'patient 200': function (r) { return r.status === 200; } });

  const schedule = http.get(
    BASE_URL + '/api/v1/doctors/schedules?doctor_id=' + meta.doctorId + '&date=' + meta.date,
    { headers: headers, tags: { name: 'get_schedule', phase: phase } },
  );
  check(schedule, { 'schedule 200': function (r) { return r.status === 200; } });

  const booking = http.post(
    BASE_URL + '/api/v1/appointments',
    JSON.stringify({ patient_id: patientId, doctor_id: meta.doctorId, slot_id: slotId }),
    { headers: headers, tags: { name: 'book', phase: phase } },
  );
  check(booking, { 'book 201': function (r) { return r.status === 201; } });
}

function value(data, name, field) {
  const metric = data.metrics[name];
  if (!metric || !metric.values || metric.values[field] === undefined) {
    return null;
  }
  return metric.values[field];
}

export function handleSummary(data) {
  const summary = {
    profile: PROFILE,
    rate_per_s: rate,
    p50: value(data, 'http_req_duration{phase:measure}', 'p(50)'),
    p95: value(data, 'http_req_duration{phase:measure}', 'p(95)'),
    p99: value(data, 'http_req_duration{phase:measure}', 'p(99)'),
    reqs_per_s: value(data, 'http_reqs{phase:measure}', 'rate'),
    error_rate: value(data, 'http_req_failed{phase:measure}', 'rate'),
    dropped_iterations: value(data, 'dropped_iterations', 'count'),
  };
  const json = JSON.stringify(summary, null, 2) + '\n';
  const path = __ENV.K6_SUMMARY_PATH || 'k6-summary.json';
  const out = { stdout: json };
  out[path] = json;
  return out;
}
