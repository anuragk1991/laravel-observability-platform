<?php

namespace App\Http\Controllers;

use App\Jobs\ExampleQueueJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class DispatchDemoJobController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $jobId = (string) Str::uuid();

        ExampleQueueJob::dispatch($jobId);

        return response()->json([
            'status' => 'queued',
            'job_id' => $jobId,
        ], 202);
    }
}
