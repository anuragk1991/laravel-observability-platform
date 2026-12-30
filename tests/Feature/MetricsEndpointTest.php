<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    public function test_metrics_endpoint_exposes_prometheus_text_format(): void
    {
        Redis::shouldReceive('connection')->twice()->andReturn(new FakeMetricsRedis());
        Queue::shouldReceive('connection')->once()->andReturn(new FakeQueueConnection());

        $response = $this->get('/metrics');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8')
            ->assertSee('# HELP http_requests_total', false)
            ->assertSee('# TYPE http_request_duration_seconds histogram', false)
            ->assertSee('# TYPE queue_jobs_pending gauge', false);
    }
}

class FakeMetricsRedis
{
    public function hgetall(string $key): array
    {
        return [];
    }

    public function hset(string $key, string $field, string $value): int
    {
        return 1;
    }
}

class FakeQueueConnection
{
    public function size(string $queue): int
    {
        return 0;
    }
}
