<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Jobs\ExampleQueueJob;

class DispatchDemoJobTest extends TestCase
{
    public function test_demo_job_can_be_queued(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/jobs');

        $response->assertAccepted()
            ->assertJsonPath('status', 'queued')
            ->assertJsonStructure(['status', 'job_id']);

        Queue::assertPushed(ExampleQueueJob::class);
    }
}
