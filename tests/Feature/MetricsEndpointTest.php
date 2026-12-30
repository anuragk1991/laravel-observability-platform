<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    public function test_metrics_endpoint_exposes_prometheus_text_format(): void
    {
        Redis::shouldReceive('connection')->once()->andReturn(new FakeMetricsRedis());

        $response = $this->get('/metrics');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8')
            ->assertSee('# HELP http_requests_total', false)
            ->assertSee('# TYPE http_request_duration_seconds histogram', false);
    }
}

class FakeMetricsRedis
{
    public function hgetall(string $key): array
    {
        return [];
    }
}
