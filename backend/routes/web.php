<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/auth/login', [AuthController::class, 'loginSession'])->middleware('throttle:login');
Route::post('/auth/logout', [AuthController::class, 'logoutSession'])->middleware('auth:web');

Route::get('/ready', function () {
    try {
        DB::table('migrations')->limit(1)->exists();
    } catch (\Throwable) {
        return response()->json(['status' => 'unavailable'], 503);
    }

    return response()->json(['status' => 'ready']);
});
