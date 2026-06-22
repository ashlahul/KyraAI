<?php

use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// WhatsApp Webhook dari Fonnte (harus support GET + POST)
Route::get('/webhook/whatsapp', function () {
    return response()->json(['status' => true, 'message' => 'KyraAI webhook active']);
});

Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle'])
    ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
    ->middleware('throttle:60,1');