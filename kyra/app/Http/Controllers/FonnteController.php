<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteController extends Controller
{
    public function send(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $response = Http::withHeaders([
            'Authorization' => config('services.fonnte.token'),
        ])->post('https://api.fonnte.com/send', [
            'target' => config('services.fonnte.target_number'),
            'message' => $request->input('message'),
        ]);

        return response()->json([
            'status' => $response->json('status'),
            'reason' => $response->json('reason'),
            'response' => $response->json(),
        ]);
    }

    public function webhook(Request $request)
    {
        Log::info('Fonnte webhook received', $request->all());

        $from = $request->input('from');
        $message = $request->input('message');

        return response()->json([
            'status' => true,
            'from' => $from,
            'message' => $message,
        ]);
    }
}
