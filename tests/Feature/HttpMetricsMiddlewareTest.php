<?php

namespace Tests\Feature;

use App\Observability\MetricStore;
use Tests\TestCase;

class HttpMetricsMiddlewareTest extends TestCase
{
    public function test_health_endpoint_records_request_metrics(): void
    {
        $metrics = $this->mock(MetricStore::class);
        $metrics->expects('increment')->once()->with('http_requests_total', [
            'method' => 'GET',
            'route' => '/api/health',
            'status' => '200',
        ]);
        $metrics->expects('observe')->once()->with(
            'http_request_duration_seconds',
            $this->isType('float'),
            ['method' => 'GET', 'route' => '/api/health']
        );

        $this->getJson('/api/health')->assertOk();
    }
}
