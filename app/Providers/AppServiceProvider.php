<?php

namespace App\Providers;

use App\Observability\MetricStore;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(MetricStore $metrics): void
    {
        DB::listen(function (QueryExecuted $query) use ($metrics): void {
            $operation = strtolower(strtok(ltrim($query->sql), " \t\n")) ?: 'other';
            $operation = in_array($operation, ['select', 'insert', 'update', 'delete'], true)
                ? $operation
                : 'other';

            $metrics->increment('database_queries_total', ['operation' => $operation]);
            $metrics->observe('database_query_duration_seconds', $query->time / 1000, [
                'connection' => $query->connectionName,
                'operation' => $operation,
            ]);
        });

        Event::listen(JobProcessing::class, function (JobProcessing $event) use ($metrics): void {
            $metrics->increment('queue_jobs_started_total', $this->jobLabels($event->job->getQueue(), $event->job->resolveName()));
        });

        Event::listen(JobProcessed::class, function (JobProcessed $event) use ($metrics): void {
            $metrics->increment('queue_jobs_processed_total', $this->jobLabels($event->job->getQueue(), $event->job->resolveName()));
        });

        Event::listen(JobFailed::class, function (JobFailed $event) use ($metrics): void {
            $metrics->increment('queue_jobs_failed_total', $this->jobLabels($event->job->getQueue(), $event->job->resolveName()));
        });
    }

    private function jobLabels(string $queue, string $job): array
    {
        return [
            'queue' => preg_replace('/[^a-zA-Z0-9_.-]/', '_', $queue) ?: 'default',
            'job' => class_basename($job),
        ];
    }
}
