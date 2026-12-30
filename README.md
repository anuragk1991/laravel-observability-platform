# Laravel Observability Platform

A containerised Laravel API with PostgreSQL and Redis, instrumented with Prometheus and visualised in Grafana. It includes application RED metrics, database and queue instrumentation, infrastructure exporters, alerting, load-test scenarios and incident runbooks.

## Architecture

```text
k6 --> Nginx --> Laravel API --> PostgreSQL
                     |              |
                     v              v
                   Redis       Postgres Exporter

Laravel /metrics, Node Exporter, cAdvisor,
Postgres Exporter and Redis Exporter --> Prometheus --> Grafana
                                                    |
                                                    v
                                               Alertmanager
```

## Technology

- PHP 8.3 and Laravel 12
- PostgreSQL 16 and Redis 7
- Nginx and Docker Compose
- Prometheus, Alertmanager and Grafana OSS
- Node Exporter, cAdvisor, PostgreSQL Exporter and Redis Exporter
- k6 for repeatable load testing

## Requirements

- Docker Engine with the Compose plugin, or Docker Desktop
- 4 CPU cores recommended
- 8 GB RAM minimum; 16 GB recommended
- 20 GB free disk space

No paid cloud services are required for the local development stack.

## Quick start

```bash
git clone https://github.com/anuragk1991/laravel-observability-platform.git
cd laravel-observability-platform
cp .env.example .env
docker compose up -d --build
docker compose exec -u root app php artisan key:generate
docker compose exec app php artisan migrate --force
```

The application service mounts your local `.env` file, so the generated key is persisted on your machine.

### Local endpoints

| Service | URL | Default credentials |
|---|---|---|
| Laravel API | http://localhost:8080 | None |
| API health | http://localhost:8080/api/health | None |
| Database probe | http://localhost:8080/api/diagnostics/database | None |
| Queue demo | POST http://localhost:8080/api/jobs | None |
| Prometheus metrics | http://localhost:8080/metrics | None |
| Prometheus | http://localhost:9090 | None |
| Grafana | http://localhost:3000 | admin / local-change-me |
| Alertmanager | http://localhost:9093 | None |

Change default passwords before exposing any service beyond your local machine. The monitoring interfaces are intended for local development and are not hardened for public deployment.

## Metrics

The application exposes Prometheus text format at `/metrics`.

| Metric | Type | Description |
|---|---|---|
| `http_requests_total` | Counter | Request count by method, route template and status |
| `http_request_duration_seconds` | Histogram | Request duration distribution |
| `database_queries_total` | Counter | Query count by SQL operation |
| `database_query_duration_seconds` | Histogram | Query duration by connection and operation |
| `queue_jobs_started_total` | Counter | Jobs started by queue and job class |
| `queue_jobs_processed_total` | Counter | Successfully processed jobs |
| `queue_jobs_failed_total` | Counter | Failed jobs |
| `queue_jobs_pending` | Gauge | Pending/reserved jobs on the default queue |

Metrics are stored in Redis. Request and query metrics are best-effort: a Redis metrics write failure does not fail the business request. Queue depth is sampled when Prometheus scrapes the metrics endpoint. A Redis-backed queue worker is included in Docker Compose.

Route labels use route templates, not raw URLs. SQL text, user identifiers, request bodies and exception messages are never metric labels.

## Dashboards and alerts

Grafana provisions the Platform Overview dashboard automatically. It includes host CPU and memory, container CPU, database connections, Redis clients, request rate, server error rate, p95 latency, query volume and queue depth.

Prometheus rules cover unavailable targets, host CPU, API 5xx rate, API p95 latency, queue failures, queue backlog and database query latency. Alertmanager is configured for local inspection; add a real receiver and secret management before using it for notifications.

To enqueue a sample job and watch the queue counters change:

```bash
curl -X POST http://localhost:8080/api/jobs
```

The worker processes the job and writes a structured log entry. Watch the `queue_jobs_started_total` and `queue_jobs_processed_total` series in Prometheus or Grafana.

## Load testing

Install [k6](https://grafana.com/docs/k6/latest/set-up/install-k6/) on the host, then run:

```bash
k6 run k6/health.js
k6 run k6/mixed-api.js
```

Override the target when required:

```bash
BASE_URL=http://localhost:8080 k6 run k6/health.js
```

The mixed scenario calls both the health and database-probe endpoints so the load generates HTTP and database metrics. The scripts include staged virtual-user ramps and latency/error thresholds. Run them only against environments you own. They are examples, not capacity guarantees.

## Useful commands

```bash
make up       # Build and start the stack
make down     # Stop containers (keep named volumes)
make logs     # Follow service logs
make ps       # Show container status
make config   # Validate Compose configuration
make smoke    # Run end-to-end checks against the running stack
```

To remove local data volumes as well:

```bash
docker compose down --volumes
```

## Integration verification

The Docker integration workflow builds and starts the complete stack, generates the application key, runs migrations, checks API and database health, verifies application metrics, dispatches a queue job and confirms worker metrics, checks Prometheus scrape targets, and validates Prometheus and Alertmanager configuration.

Run the same checks locally after starting the stack and applying migrations:

```bash
bash scripts/smoke-test.sh
```

## Architecture and operations

See [docs/architecture.md](docs/architecture.md) for topology, design decisions, failure behaviour and security boundaries. See [docs/troubleshooting.md](docs/troubleshooting.md) for controlled Redis, PostgreSQL, application and CPU failure exercises, PromQL examples and recovery checks.

## Quality checks

GitHub Actions validates the Composer manifest, installs the committed dependency lockfile, audits dependencies, runs Pint, PHPStan/Larastan and PHPUnit, then builds the complete Docker stack and runs end-to-end API, database, queue, metrics, exporter and monitoring-configuration checks on pushes and pull requests to `main`.

## Security and contribution

This is a local demonstration stack, not a hardened public deployment. Review [SECURITY.md](SECURITY.md) and [the architecture guide](docs/architecture.md) before exposing any service. Contribution and local quality-check instructions are in [CONTRIBUTING.md](CONTRIBUTING.md).

## Engineering principles

- Configuration is version-controlled and environment-driven.
- Secrets and local environment files are excluded from Git.
- Services use health checks and restart policies where appropriate.
- Monitoring configuration and dashboards are provisioned from files.
- Load tests are repeatable and parameterised.
- Metrics avoid unbounded label cardinality and sensitive data.

## License

MIT
