<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): JsonResponse {
    return response()->json([
        'service' => 'My Graduation Journey API',
        'status' => 'ok',
    ]);
});
