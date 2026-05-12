<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::connection()->getPdo();

        return response()->json([
            'status' => 'ok',
            'database' => 'ok',
            'service' => config('app.name'),
        ]);
    } catch (Throwable $exception) {
        return response()->json([
            'status' => 'error',
            'database' => 'unavailable',
            'service' => config('app.name'),
            'message' => app()->hasDebugModeEnabled() ? $exception->getMessage() : 'Database connection failed',
        ], 503);
    }
});
