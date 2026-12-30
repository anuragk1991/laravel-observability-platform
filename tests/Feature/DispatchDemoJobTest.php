<?php

namespace Tests\Feature;

use App\Jobs\ExampleQueueJob;
use App\Observability\MetricStore;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DispatchDemoJobTest extends TestCase
{
    public function test_demo_job_can_be_queued(): void
    {
        Queue::fake();
        $this->mock(MetricStore::class);

        $response = $this->postJson('/api/jobs');

        $response->assertAccepted()
            ->assertJsonPath('status', 'queued')
            ->assertJsonStructure(['status', 'job_id']);

        Queue::assertPushed(ExampleQueueJob::class);
    }
}
