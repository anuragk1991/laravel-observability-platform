<?php

namespace App\Http\Controllers;

use App\Observability\MetricStore;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __invoke(MetricStore $metrics): Response
    {
        return response($metrics->render(), 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
