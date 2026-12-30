<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    public function test_metrics_endpoint_exposes_prometheus_text_format_and_queue_depth(): void
    {
        $redis = new FakeMetricsRedis;
        Redis::shouldReceive('connection')->twice()->andReturn($redis);
        Queue::shouldReceive('connection')->once()->andReturn(new FakeQueueConnection);

        $response = $this->get('/metrics');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8')
            ->assertSee('# HELP http_requests_total', false)
            ->assertSee('# TYPE http_request_duration_seconds histogram', false)
            ->assertSee('# TYPE queue_jobs_pending gauge', false);

        $this->assertSame('observability:metrics:queue_jobs_pending', $redis->gaugeKey);
        $this->assertSame('7', $redis->gaugeValue);
        $this->assertSame(['queue' => 'default'], json_decode(base64_decode($redis->gaugeField), true));
    }
}

class FakeMetricsRedis
{
    public string $gaugeKey = '';

    public string $gaugeField = '';

    public string $gaugeValue = '';

    public function hgetall(string $key): array
    {
        return [];
    }

    public function hset(string $key, string $field, string $value): int
    {
        $this->gaugeKey = $key;
        $this->gaugeField = $field;
        $this->gaugeValue = $value;

        return 1;
    }
}

class FakeQueueConnection
{
    public function size(string $queue): int
    {
        return 7;
    }
}
