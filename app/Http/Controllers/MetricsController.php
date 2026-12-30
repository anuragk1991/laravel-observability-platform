<?php

namespace App\Http\Controllers;

use App\Observability\MetricStore;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Queue;

class MetricsController extends Controller
{
    public function __invoke(MetricStore $metrics): Response
    {
        $metrics->setGauge('queue_jobs_pending', (float) Queue::connection()->size('default'), [
            'queue' => 'default',
        ]);

        return response($metrics->render(), 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
