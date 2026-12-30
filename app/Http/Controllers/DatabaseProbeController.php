<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DatabaseProbeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        DB::selectOne('SELECT 1 AS healthy');

        return response()->json([
            'status' => 'ok',
            'database' => 'ok',
        ]);
    }
}
