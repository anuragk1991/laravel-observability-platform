# Laravel Observability Platform

A containerised Laravel API with PostgreSQL and Redis, instrumented with Prometheus and visualised in Grafana. The project demonstrates application and infrastructure monitoring, alerting, load testing, and production troubleshooting workflows.

## Architecture

```text
                         +-------------------+
                         |       k6          |
                         |   load testing    |
                         +---------+---------+
                                   |
                                   v
+---------+     +---------+   +----+-----+       +------------+
| Browser | --> |  Nginx  |-->| Laravel |------>| PostgreSQL |
+---------+     +---------+   |   API   |       +------------+
                              +----+-----+
                                   |
                                   v
                                +------+
                                | Redis|
                                +------+

+----------------+       +------------------+       +---------+
| Node Exporter  | ----> |                  | ----> | Grafana |
| cAdvisor       | ----> |    Prometheus    |       +---------+
| Postgres       | ----> |                  |
| Redis Exporter | ----> +--------+---------+
+----------------+                 |
                                   v
                            +--------------+
                            | Alertmanager |
                            +--------------+
```

## Technology

- PHP 8.3 and Laravel 12
- PostgreSQL 16
- Redis 7
- Nginx and Docker Compose
- Prometheus and Alertmanager
- Grafana OSS
- Node Exporter, cAdvisor, PostgreSQL Exporter and Redis Exporter
- k6 (load-testing scenarios will be added in a later milestone)

## Requirements

- Docker Engine with the Compose plugin, or Docker Desktop
- 4 CPU cores recommended
- 8 GB RAM minimum; 16 GB recommended
- 20 GB free disk space

No paid cloud services are required for the local development stack.

## Quick start

1. Clone the repository.
2. Copy the example environment file.
3. Build and start the services.
4. Generate an application key.
5. Check the API and monitoring interfaces.

```bash
git clone https://github.com/anuragk1991/laravel-observability-platform.git
cd laravel-observability-platform
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
```

The application key is stored in the container environment only when supplied through Compose. For persistent local use, set the generated key in your local `.env` file and add `APP_KEY` to the app service environment in Compose.

### Local endpoints

| Service | URL | Default credentials |
|---|---|---|
| Laravel API | http://localhost:8080 | None |
| API health | http://localhost:8080/api/health | None |
| Prometheus | http://localhost:9090 | None |
| Grafana | http://localhost:3000 | admin / local-change-me |
| Alertmanager | http://localhost:9093 | None |

Change default passwords before exposing any service beyond your local machine. The monitoring interfaces are intended for local development and are not hardened for public deployment.

## Useful commands

```bash
make up       # Build and start the stack
make down     # Stop containers (keep named volumes)
make logs     # Follow service logs
make ps       # Show container status
make config   # Validate Compose configuration
```

To remove local data volumes as well:

```bash
docker compose down --volumes
```

## Current implementation

- Laravel application skeleton and JSON health endpoint
- Containerised Nginx, PHP-FPM, PostgreSQL and Redis
- Prometheus scrape configuration for host, container, PostgreSQL and Redis metrics
- Grafana Prometheus datasource and dashboard provisioning
- Initial platform alert rules and Alertmanager configuration

## Development roadmap

- [ ] Add application-level RED metrics (request rate, errors and duration)
- [ ] Add queue and database instrumentation
- [ ] Provision operational Grafana dashboards
- [ ] Add alert rules for API errors, latency and queue backlog
- [ ] Add k6 load and failure scenarios
- [ ] Add automated test and static-analysis workflows
- [ ] Document incident exercises and troubleshooting runbooks

## Engineering principles

- Configuration is version-controlled and environment-driven.
- Secrets and local environment files are excluded from Git.
- Services use health checks and restart policies where appropriate.
- Monitoring configuration is provisioned from files.
- Load tests will be repeatable and parameterised.

## License

MIT
