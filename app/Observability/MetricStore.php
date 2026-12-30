<?php

namespace App\Observability;

use Illuminate\Support\Facades\Redis;
use Throwable;

class MetricStore
{
    private const BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10];

    private const METRICS = [
        'http_requests_total' => ['counter', 'Total HTTP requests handled by the application.'],
        'http_request_duration_seconds' => ['histogram', 'HTTP request duration in seconds.'],
        'database_queries_total' => ['counter', 'Database queries executed by operation.'],
        'database_query_duration_seconds' => ['histogram', 'Database query duration in seconds.'],
        'queue_jobs_started_total' => ['counter', 'Queue jobs started by queue and job class.'],
        'queue_jobs_processed_total' => ['counter', 'Queue jobs completed successfully.'],
        'queue_jobs_failed_total' => ['counter', 'Queue jobs that failed.'],
        'queue_jobs_pending' => ['gauge', 'Number of jobs currently waiting or reserved in a queue.'],
    ];

    public function increment(string $name, array $labels = [], float $amount = 1): void
    {
        if (! isset(self::METRICS[$name]) || self::METRICS[$name][0] !== 'counter') {
            return;
        }

        $this->write($name, $labels, $amount);
    }

    public function setGauge(string $name, float $value, array $labels = []): void
    {
        if (! isset(self::METRICS[$name]) || self::METRICS[$name][0] !== 'gauge') {
            return;
        }

        try {
            ksort($labels);
            $field = base64_encode(json_encode($labels, JSON_THROW_ON_ERROR));
            Redis::connection()->hset($this->key($name), $field, (string) $value);
        } catch (Throwable) {
            // Instrumentation must never make an application request fail.
        }
    }

    public function observe(string $name, float $value, array $labels = []): void
    {
        if (! isset(self::METRICS[$name]) || self::METRICS[$name][0] !== 'histogram') {
            return;
        }

        foreach (self::BUCKETS as $bound) {
            if ($value <= $bound) {
                $this->write($name.'_bucket', [...$labels, 'le' => $this->formatNumber($bound)]);
            }
        }

        $this->write($name.'_bucket', [...$labels, 'le' => '+Inf']);
        $this->write($name.'_sum', $labels, $value);
        $this->write($name.'_count', $labels);
    }

    public function render(): string
    {
        $redis = Redis::connection();
        $lines = [];

        foreach (self::METRICS as $name => [$type, $help]) {
            $lines[] = '# HELP '.$name.' '.$help;
            $lines[] = '# TYPE '.$name.' '.$type;

            $suffixes = match ($type) {
                'histogram' => ['_bucket', '_sum', '_count'],
                default => [''],
            };

            foreach ($suffixes as $suffix) {
                $samples = $redis->hgetall($this->key($name.$suffix)) ?: [];

                foreach ($samples as $encodedLabels => $value) {
                    $labels = json_decode(base64_decode((string) $encodedLabels), true) ?: [];
                    $lines[] = $name.$suffix.$this->formatLabels($labels).' '.$value;
                }
            }
        }

        return implode("\n", $lines)."\n";
    }

    private function write(string $name, array $labels, float $amount = 1): void
    {
        try {
            ksort($labels);
            $field = base64_encode(json_encode($labels, JSON_THROW_ON_ERROR));
            Redis::connection()->hincrbyfloat($this->key($name), $field, $amount);
        } catch (Throwable) {
            // Instrumentation must never make an application request fail.
        }
    }

    private function key(string $name): string
    {
        return 'observability:metrics:'.$name;
    }

    private function formatLabels(array $labels): string
    {
        if ($labels === []) {
            return '';
        }

        $formatted = [];
        foreach ($labels as $key => $value) {
            $escaped = str_replace(['\\', "\n", '"'], ['\\\\', '\\n', '\\"'], (string) $value);
            $formatted[] = $key.'="'.$escaped.'"';
        }

        return '{'.implode(',', $formatted).'}';
    }

    private function formatNumber(float $value): string
    {
        return rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
    }
}
