<?php

namespace App\Http\Middleware;

use App\Observability\MetricStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordHttpMetrics
{
    public function __construct(private readonly MetricStore $metrics)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('metrics')) {
            return $next($request);
        }

        $startedAt = hrtime(true);

        try {
            $response = $next($request);
            $this->record($request, $response->getStatusCode(), $startedAt);

            return $response;
        } catch (Throwable $exception) {
            $this->record($request, 500, $startedAt);

            throw $exception;
        }
    }

    private function record(Request $request, int $status, int $startedAt): void
    {
        $route = $request->route();
        $routeName = is_object($route) && method_exists($route, 'uri')
            ? $route->uri()
            : 'unmatched';

        $this->metrics->increment('http_requests_total', [
            'method' => $request->method(),
            'route' => '/'.ltrim($routeName, '/'),
            'status' => (string) $status,
        ]);

        $this->metrics->observe('http_request_duration_seconds', (hrtime(true) - $startedAt) / 1_000_000_000, [
            'method' => $request->method(),
            'route' => '/'.ltrim($routeName, '/'),
        ]);
    }
}
