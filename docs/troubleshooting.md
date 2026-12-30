# Troubleshooting and incident exercises

These exercises are intended for a local Docker Compose environment. Run them only against your own stack.

## First-response checklist

1. Check container state: `docker compose ps`.
2. Inspect the affected service: `docker compose logs --tail=200 app`.
3. Check Prometheus targets at `http://localhost:9090/targets`.
4. Check active alerts at `http://localhost:9090/alerts`.
5. Check Grafana dashboards at `http://localhost:3000`.
6. Restore the dependency or configuration and verify recovery in metrics.

## Exercise: Redis unavailable

**Inject:** `docker compose stop redis`.

**Observe:** Redis exporter target becomes unavailable. Application traffic should continue because metrics writes are best-effort; Redis-backed cache and queue features may fail depending on the code path.

**Recover:** `docker compose start redis`, then verify the exporter target returns to UP.

## Exercise: PostgreSQL unavailable

**Inject:** `docker compose stop postgres`.

**Observe:** PostgreSQL exporter becomes unavailable and API paths requiring the database fail. The health endpoint is intentionally independent of the database.

**Recover:** `docker compose start postgres`; wait for the health check and verify exporter recovery.

## Exercise: Application process unavailable

**Inject:** `docker compose stop app`.

**Observe:** Nginx cannot reach PHP-FPM. The Prometheus application target becomes unavailable while infrastructure exporters remain available.

**Recover:** `docker compose start app`; verify `GET /api/health` and the application scrape target.

## Exercise: CPU pressure

Use a controlled local workload, then inspect Node Exporter CPU metrics and the `HostHighCpuUsage` alert. Avoid running stress tools on shared or production machines.

## Useful PromQL

```promql
sum(rate(http_requests_total[5m]))
```

```promql
sum(rate(http_requests_total{status=~"5.."}[5m]))
/
clamp_min(sum(rate(http_requests_total[5m])), 1)
```

```promql
histogram_quantile(0.95, sum by (le) (rate(http_request_duration_seconds_bucket[5m])))
```

```promql
sum by (queue) (rate(queue_jobs_failed_total[5m]))
```

## Operational notes

- Metrics are aggregated in Redis and reset when the Redis data volume is removed.
- Route labels use route templates rather than raw URLs to avoid unbounded cardinality.
- SQL statements, user identifiers, request bodies and exception messages are never metric labels.
- Alertmanager is configured for local inspection; configure a real receiver and secret management before using it for notifications.
- The included k6 scenarios are load-test examples, not capacity guarantees.
