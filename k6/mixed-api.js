import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  scenarios: {
    steady_traffic: {
      executor: 'ramping-vus',
      startVUs: 1,
      stages: [
        { duration: '1m', target: 10 },
        { duration: '2m', target: 30 },
        { duration: '1m', target: 0 },
      ],
      gracefulRampDown: '15s',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.02'],
    http_req_duration: ['p(95)<750', 'p(99)<1500'],
  },
};

const baseUrl = __ENV.BASE_URL || 'http://localhost:8080';

export default function () {
  const health = http.get(`${baseUrl}/api/health`, {
    headers: { Accept: 'application/json' },
    tags: { endpoint: 'health' },
  });

  check(health, {
    'health endpoint responds successfully': (r) => r.status === 200,
  });

  const database = http.get(`${baseUrl}/api/diagnostics/database`, {
    headers: { Accept: 'application/json' },
    tags: { endpoint: 'database-probe' },
  });

  check(database, {
    'database probe responds successfully': (r) => r.status === 200,
    'database probe reports healthy': (r) => r.json('database') === 'ok',
  });

  sleep(0.5);
}
