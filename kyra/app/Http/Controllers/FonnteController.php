<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FonnteController extends Controller
{
    public function webhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'nullable|string|max:30',
            'message' => 'nullable|string|max:5000',
            'chat' => 'nullable|string',
            'type' => 'nullable|string',
        ]);

        Log::info('Fonnte webhook received', $validated);

        $phone = $validated['from'] ?? null;
        $message = $validated['message'] ?? null;

        if (! $phone || ! $message) {
            return response()->json(['status' => true, 'message' => 'ignored']);
        }

        return response()->json([
            'status' => true,
            'from' => $phone,
            'message' => $message,
        ]);
    }
}
