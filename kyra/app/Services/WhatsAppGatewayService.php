<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppGatewayService
{
    private string $apiUrl = 'https://api.fonnte.com/send';

    private string $token;

    public function __construct()
    {
        $this->token = config('services.fonnte.token', '');
    }

    public function sendMessage(string $phone, string $message): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => $this->token,
            ])->asForm()->post($this->apiUrl, [
                'target' => $phone,
                'message' => $message,
            ]);

            $result = $response->json();

            Log::info('WhatsApp sent', [
                'phone' => $phone,
                'status' => $result['status'] ?? false,
                'response' => $result,
            ]);

            return $result ?? ['status' => false, 'reason' => 'No response'];
        } catch (\Throwable $e) {
            Log::error('WhatsApp send failed', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return ['status' => false, 'reason' => $e->getMessage()];
        }
    }
}
