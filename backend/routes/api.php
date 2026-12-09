<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('register', 'register')->middleware('throttle:5,1');
    Route::post('login', 'login')->middleware('throttle:5,1');
    Route::post('otp/verify', 'verifyOtp')->middleware('throttle:10,1');
    Route::post('otp/resend', 'resendOtp')->middleware('throttle:3,1');
    Route::post('logout', 'logout')->middleware('auth:sanctum');
});

Route::get('me', [AuthController::class, 'me'])->middleware('auth:sanctum');

