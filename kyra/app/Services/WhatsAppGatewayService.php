<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppGatewayService
{
    private string $apiUrl;

    private string $token;

    public function __construct()
    {
        $this->apiUrl = config('services.fonnte.api_url', 'https://api.fonnte.com/send');
        $this->token = config('services.fonnte.token', '');
    }

    /**
     * Kirim pesan WhatsApp via Fonnte API.
     *
     * @param  string  $phone  Nomor tujuan (contoh: 628123456789)
     * @param  string  $message  Isi pesan
     * @param  string|null  $countryCode  Kode negara (default: 62 untuk Indonesia)
     * @return bool True jika berhasil dikirim
     */
    public function sendMessage(string $phone, string $message, ?string $countryCode = '62'): bool
    {
        if (empty($this->token)) {
            Log::error('Fonnte token tidak dikonfigurasi');

            return false;
        }

        // Normalisasi nomor telepon
        $phone = $this->normalizePhone($phone, $countryCode);

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => $this->token,
                ])
                ->asForm()
                ->post($this->apiUrl, [
                    'target' => $phone,
                    'message' => $message,
                    'countryCode' => $countryCode,
                ]);

            $result = $response->json() ?? [];

            if ($response->successful() && ($result['status'] ?? false)) {
                Log::info('WhatsApp terkirim', [
                    'phone' => $phone,
                    'message_length' => strlen($message),
                ]);

                return true;
            }

            Log::warning('WhatsApp gagal dikirim', [
                'phone' => $phone,
                'http_status' => $response->status(),
                'reason' => $result['reason'] ?? 'Unknown error',
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::error('WhatsApp error exception', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Normalisasi nomor telepon: hapus prefix 0, +, atau spasi.
     */
    private function normalizePhone(string $phone, string $countryCode): string
    {
        // Hapus karakter non-digit
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Jika dimulai dengan 0, ganti dengan countryCode
        if (str_starts_with($phone, '0')) {
            $phone = $countryCode . substr($phone, 1);
        }

        // Jika dimulai dengan countryCode, biarkan
        // Jika tidak, tambahkan countryCode
        if (! str_starts_with($phone, $countryCode)) {
            $phone = $countryCode . $phone;
        }

        return $phone;
    }
}
