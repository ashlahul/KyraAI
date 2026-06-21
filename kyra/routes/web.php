<?php

use App\Http\Controllers\FonnteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/fonnte/send', [FonnteController::class, 'send']);
Route::post('/fonnte/webhook', [FonnteController::class, 'webhook'])->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
