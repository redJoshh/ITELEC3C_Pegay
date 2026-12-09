<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev A. The signed-in user's own account, profile and settings (A2, A10-A12).
*/

Route::get('me', [AuthController::class, 'me'])->middleware('auth:sanctum');
