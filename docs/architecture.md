# Architecture and operational design

## System context

The project is a single Laravel API deployed as a containerised application. PostgreSQL is the system of record, Redis provides cache/queue/metrics storage, and a dedicated queue worker processes asynchronous work. Nginx is the HTTP entry point.

Prometheus scrapes the application and infrastructure exporters. Grafana provisions dashboards from version-controlled JSON/YAML. Prometheus evaluates alert rules and forwards firing alerts to Alertmanager.

## Runtime topology

- **API:** Laravel 12 on PHP-FPM 8.3.
- **Edge:** Nginx serves the public entry point and forwards PHP requests to PHP-FPM.
- **Persistence:** PostgreSQL 16.
- **Queue and metrics store:** Redis 7.
- **Background processing:** a separate Laravel queue worker.
- **Metrics:** Prometheus, Node Exporter, cAdvisor, PostgreSQL Exporter and Redis Exporter.
- **Visualisation:** Grafana with provisioned Prometheus datasource and dashboard.
- **Alert routing:** Prometheus rules and Alertmanager.

The Docker Compose file separates the application/data network from the monitoring network. Persistent data is held in named volumes.

## Key design decisions

### Modular monolith

The application is intentionally a small Laravel service rather than a collection of microservices. The goal is to demonstrate observability and operational engineering without introducing distributed-system complexity that is not needed by the example domain.

### Best-effort instrumentation

Metrics writes are isolated from business request success. Redis failures while recording metrics are swallowed by the metrics store so that telemetry does not turn an otherwise successful request into a failed request. This is an explicit trade-off: metrics can be lost while the telemetry backend is unavailable.

### Bounded metric cardinality

HTTP labels use route templates, HTTP method and status code rather than raw URLs. Database labels use connection and a bounded SQL operation category. Queue labels use queue and job class. Request bodies, SQL text, user identifiers and exception messages are not metric labels.

### Histogram aggregation

HTTP and database latency are represented as Prometheus histograms with fixed buckets. Histograms can be aggregated across application instances and queried for quantiles with `histogram_quantile`.

### Separate worker process

Queue work runs in a dedicated container, allowing API and worker processes to be scaled and monitored independently. Queue lifecycle events update started, processed and failed counters.

## Failure behaviour and recovery

- Redis metrics write failures do not interrupt business requests; telemetry may be incomplete until Redis recovers.
- PostgreSQL availability is checked through a dedicated diagnostic endpoint and by the PostgreSQL exporter.
- Queue jobs use bounded retry attempts configured on the worker command.
- Prometheus target-down rules expose unavailable scrape targets.
- Persistent data uses named Docker volumes. Removing volumes is destructive and should be treated as a data-reset operation.
- See [troubleshooting exercises](troubleshooting.md) for controlled failure scenarios and recovery checks.

## Security boundaries

This repository is a local learning and demonstration environment, not a hardened public deployment.

- Do not expose Grafana, Prometheus, Alertmanager, exporters or the diagnostic endpoints directly to the public internet.
- Replace all example credentials and use a secret manager in deployed environments.
- Restrict access to operational endpoints and add authentication/authorisation before deploying outside a trusted local network.
- Review container privileges and host mounts, especially cAdvisor and Node Exporter, before using this topology on shared infrastructure.
- Pin and regularly update base images and dependencies; scan images and Composer dependencies in the deployment pipeline.
- Configure TLS, ingress controls, backups, retention, and a real Alertmanager receiver for any non-local environment.

## Known scope boundaries

- This is a single-host Docker Compose reference deployment, not a highly available production cluster.
- Redis is used for both queueing and metrics. A Redis outage therefore affects both capabilities, although metrics failures are designed not to break request handling.
- Alertmanager is configured for local inspection. External notification delivery requires a real receiver and secret configuration.
- The demo queue job is intentionally small; it exists to exercise asynchronous processing and queue instrumentation.
- Load-test scripts are examples. Their thresholds are starting points, not a capacity or service-level guarantee.
