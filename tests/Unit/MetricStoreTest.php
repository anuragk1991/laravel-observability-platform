<?php

namespace Tests\Unit;

use App\Observability\MetricStore;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class MetricStoreTest extends TestCase
{
    public function test_counter_updates_the_expected_redis_metric_hash(): void
    {
        $connection = new FakeMetricConnection;
        Redis::shouldReceive('connection')->once()->andReturn($connection);

        (new MetricStore)->increment('http_requests_total', ['method' => 'GET']);

        $this->assertSame('observability:metrics:http_requests_total', $connection->key);
        $this->assertSame(1.0, $connection->amount);
        $this->assertSame(['method' => 'GET'], json_decode(base64_decode($connection->field), true));
    }

    public function test_unknown_metrics_are_ignored(): void
    {
        Redis::shouldReceive('connection')->never();

        (new MetricStore)->increment('unknown_metric');
    }
}

class FakeMetricConnection
{
    public string $key = '';

    public string $field = '';

    public float $amount = 0;

    public function hincrbyfloat(string $key, string $field, float $amount): void
    {
        $this->key = $key;
        $this->field = $field;
        $this->amount = $amount;
    }
}
