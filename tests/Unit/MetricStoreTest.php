<?php

namespace Tests\Unit;

use App\Observability\MetricStore;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

class MetricStoreTest extends TestCase
{
    public function test_counter_updates_the_expected_redis_metric_hash(): void
    {
        $connection = new FakeMetricConnection;
        Redis::shouldReceive('connection')->once()->andReturn($connection);

        (new MetricStore)->increment('http_requests_total', ['method' => 'GET']);

        $this->assertSame('observability:metrics:http_requests_total', $connection->calls[0]['key']);
        $this->assertSame(1.0, $connection->calls[0]['amount']);
        $this->assertSame(['method' => 'GET'], json_decode(base64_decode($connection->calls[0]['field']), true));
    }

    public function test_histogram_records_cumulative_buckets_sum_and_count(): void
    {
        $connection = new FakeMetricConnection;
        Redis::shouldReceive('connection')->andReturn($connection);

        (new MetricStore)->observe('http_request_duration_seconds', 0.2, ['method' => 'GET']);

        $this->assertCount(9, $connection->calls);
        $bucketBounds = array_map(
            fn (array $call): ?string => json_decode(base64_decode($call['field']), true)['le'] ?? null,
            array_slice($connection->calls, 0, 7)
        );

        $this->assertSame(['0.25', '0.5', '1', '2.5', '5', '10', '+Inf'], $bucketBounds);
        $this->assertSame('observability:metrics:http_request_duration_seconds_sum', $connection->calls[7]['key']);
        $this->assertSame(0.2, $connection->calls[7]['amount']);
        $this->assertSame('observability:metrics:http_request_duration_seconds_count', $connection->calls[8]['key']);
        $this->assertSame(1.0, $connection->calls[8]['amount']);
    }

    public function test_gauge_is_written_as_a_value_not_incremented(): void
    {
        $connection = new FakeMetricConnection;
        Redis::shouldReceive('connection')->once()->andReturn($connection);

        (new MetricStore)->setGauge('queue_jobs_pending', 7, ['queue' => 'default']);

        $this->assertSame('observability:metrics:queue_jobs_pending', $connection->calls[0]['key']);
        $this->assertSame('7', $connection->calls[0]['value']);
        $this->assertSame(['queue' => 'default'], json_decode(base64_decode($connection->calls[0]['field']), true));
    }

    public function test_redis_failures_do_not_escape_metric_writes(): void
    {
        Redis::shouldReceive('connection')->andThrow(new RuntimeException('Redis unavailable'));

        $metrics = new MetricStore;
        $metrics->increment('http_requests_total');
        $metrics->observe('http_request_duration_seconds', 0.1);
        $metrics->setGauge('queue_jobs_pending', 3);

        $this->assertTrue(true);
    }

    public function test_unknown_metrics_are_ignored(): void
    {
        Redis::shouldReceive('connection')->never();

        $metrics = new MetricStore;
        $metrics->increment('unknown_metric');
        $metrics->observe('unknown_metric', 1);
        $metrics->setGauge('unknown_metric', 1);
    }
}

class FakeMetricConnection
{
    /** @var array<int, array{key: string, field: string, amount?: float, value?: string}> */
    public array $calls = [];

    public function hincrbyfloat(string $key, string $field, float $amount): void
    {
        $this->calls[] = compact('key', 'field', 'amount');
    }

    public function hset(string $key, string $field, string $value): int
    {
        $this->calls[] = compact('key', 'field', 'value');

        return 1;
    }
}
