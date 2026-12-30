#!/usr/bin/env bash
set -Eeuo pipefail

BASE_URL="${BASE_URL:-http://localhost:8080}"
PROMETHEUS_URL="${PROMETHEUS_URL:-http://localhost:9090}"
GRAFANA_URL="${GRAFANA_URL:-http://localhost:3000}"
ALERTMANAGER_URL="${ALERTMANAGER_URL:-http://localhost:9093}"

fail() {
    printf 'FAIL: %s\n' "$*" >&2
    exit 1
}

wait_for_http() {
    local url="$1"
    local label="$2"
    local attempts="${3:-60}"

    for ((attempt = 1; attempt <= attempts; attempt++)); do
        if curl --silent --show-error --fail "$url" >/dev/null 2>&1; then
            printf 'PASS: %s is responding\n' "$label"
            return 0
        fi
        sleep 2
    done

    fail "$label did not become ready at $url"
}

require_metric() {
    local metric="$1"
    local body="$2"

    grep -Eq "^# (HELP|TYPE) ${metric}([[:space:]]|$)|^${metric}([_{]|[[:space:]])" <<<"$body" \
        || fail "Expected metric not found: $metric"
    printf 'PASS: metric %s is exposed\n' "$metric"
}

wait_for_http "$BASE_URL/api/health" "Laravel API"
wait_for_http "$PROMETHEUS_URL/-/ready" "Prometheus"
wait_for_http "$GRAFANA_URL/api/health" "Grafana"
wait_for_http "$ALERTMANAGER_URL/-/ready" "Alertmanager"

health="$(curl --silent --show-error --fail "$BASE_URL/api/health")"
grep -q '"status":"ok"' <<<"$health" || fail "API health response was unexpected"

database="$(curl --silent --show-error --fail "$BASE_URL/api/diagnostics/database")"
grep -q '"database":"ok"' <<<"$database" || fail "Database probe did not return healthy"

metrics="$(curl --silent --show-error --fail "$BASE_URL/metrics")"
require_metric "http_requests_total" "$metrics"
require_metric "http_request_duration_seconds" "$metrics"
require_metric "database_queries_total" "$metrics"
require_metric "database_query_duration_seconds" "$metrics"
require_metric "queue_jobs_pending" "$metrics"

job_response="$(curl --silent --show-error --fail \
    --request POST \
    --header 'Accept: application/json' \
    "$BASE_URL/api/jobs")"
grep -q '"status":"queued"' <<<"$job_response" || fail "Queue dispatch endpoint did not accept the job"

printf 'Waiting for the queue worker to process the dispatched job...\n'
processed=false
for ((attempt = 1; attempt <= 30; attempt++)); do
    metrics="$(curl --silent --show-error --fail "$BASE_URL/metrics")"
    if grep -Eq '^queue_jobs_processed_total[{[:space:]]' <<<"$metrics"; then
        processed=true
        break
    fi
    sleep 2
done
[[ "$processed" == true ]] || fail "Queue worker did not publish a processed-job metric"
printf 'PASS: queue worker processed a job and exported metrics\n'

printf 'Testing application behaviour while Redis is unavailable...\n'
docker compose stop redis
if ! outage_health="$(curl --silent --show-error --fail "$BASE_URL/api/health")"; then
    docker compose start redis
    fail "Health endpoint failed while Redis metrics storage was unavailable"
fi
grep -q '"status":"ok"' <<<"$outage_health" || {
    docker compose start redis
    fail "Health endpoint returned an unexpected response during Redis outage"
}
docker compose start redis

redis_ready=false
for ((attempt = 1; attempt <= 30; attempt++)); do
    if docker compose exec -T redis redis-cli ping 2>/dev/null | grep -q '^PONG$'; then
        redis_ready=true
        break
    fi
    sleep 2
done
[[ "$redis_ready" == true ]] || fail "Redis did not recover after being restarted"
wait_for_http "$BASE_URL/api/health" "Laravel API after Redis recovery" 15
printf 'PASS: API remained available during Redis outage and Redis recovered\n'

printf 'Waiting for all expected Prometheus scrape targets...\n'
for job in laravel node-exporter cadvisor postgres-exporter redis-exporter; do
    healthy=false
    for ((attempt = 1; attempt <= 30; attempt++)); do
        targets="$(curl --silent --show-error --fail "$PROMETHEUS_URL/api/v1/targets")"
        if jq -e --arg job "$job" \
            '.data.activeTargets | any(.labels.job == $job and .health == "up")' \
            <<<"$targets" >/dev/null; then
            healthy=true
            break
        fi
        sleep 2
    done
    [[ "$healthy" == true ]] || fail "Prometheus target is not healthy: $job"
    printf 'PASS: Prometheus target %s is up\n' "$job"
done

docker compose exec -T prometheus promtool check config /etc/prometheus/prometheus.yml
docker compose exec -T prometheus promtool check rules /etc/prometheus/rules/platform.yml
docker compose exec -T alertmanager amtool check-config /etc/alertmanager/alertmanager.yml

printf '\nAll integration smoke checks passed.\n'
