<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Faq;
use App\Models\Tenant;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    private string $apiKey;

    private string $model;

    private string $apiUrl;

    public function __construct()
    {
        $this->apiKey = config('services.groq.api_key', '');
        $this->model = config('services.groq.model', 'llama-3.1-70b-versatile');
        $this->apiUrl = config('services.groq.api_url', 'https://api.groq.com/openai/v1/chat/completions');
    }

    /**
     * Generate balasan AI berdasarkan konteks tenant dan riwayat chat.
     *
     * @param  Tenant  $tenant  Data tenant untuk membangun system prompt
     * @param  string  $userMessage  Pesan terakhir dari pelanggan
     * @param  array  $chatHistory  Riwayat chat [['role' => 'user'|'assistant', 'content' => '...'], ...]
     * @return string Balasan dari AI
     */
    public function generateReply(Tenant $tenant, string $userMessage, array $chatHistory = []): string
    {
        if (empty($this->apiKey)) {
            Log::error('Groq API key tidak dikonfigurasi');

            return 'Mohon maaf, sistem AI sedang tidak tersedia. Admin kami akan segera menghubungi Anda.';
        }

        $systemPrompt = $this->buildSystemPrompt($tenant);

        // Bangun messages array untuk Groq API
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // Tambahkan riwayat chat (maks 10 pesan terakhir)
        foreach (array_slice($chatHistory, -10) as $msg) {
            $messages[] = [
                'role' => $msg['sender'] === 'customer' ? 'user' : 'assistant',
                'content' => $msg['content'],
            ];
        }

        // Tambahkan pesan user terbaru
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        Log::info('AI Request', [
            'tenant' => $tenant->name,
            'user_message' => $userMessage,
            'history_count' => count($chatHistory),
            'prompt_length' => strlen($systemPrompt),
        ]);

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($this->apiUrl, [
                    'model' => $this->model,
                    'messages' => $messages,
                    'temperature' => 0.7,
                    'max_tokens' => 800,
                    'top_p' => 0.9,
                    'stream' => false,
                ]);

            if (! $response->successful()) {
                Log::error('Groq API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return 'Mohon maaf, sedang ada gangguan sistem. Silakan coba lagi dalam beberapa saat.';
            }

            $result = $response->json();
            $reply = $result['choices'][0]['message']['content'] ?? '';

            if (empty($reply)) {
                Log::warning('Groq API mengembalikan balasan kosong', [
                    'response' => $result,
                ]);

                return 'Mohon maaf, saya belum bisa memproses pesan Anda. Silakan coba lagi.';
            }

            Log::info('AI Reply generated', [
                'tenant' => $tenant->name,
                'reply_length' => strlen($reply),
                'model' => $this->model,
                'tokens_used' => $result['usage']['total_tokens'] ?? 'unknown',
            ]);

            return trim($reply);
        } catch (\Throwable $e) {
            Log::error('Groq API exception', [
                'error' => $e->getMessage(),
                'tenant' => $tenant->name,
            ]);

            return 'Mohon maaf, sistem AI sedang tidak tersedia. Admin kami akan segera menghubungi Anda.';
        }
    }

    /**
     * Deteksi apakah pesan user mengandung niat booking.
     *
     * @param  string  $userMessage  Pesan dari pelanggan
     * @param  string  $aiReply  Balasan dari AI
     * @return bool True jika terdeteksi niat booking
     */
    public function detectBookingIntent(string $userMessage, string $aiReply): bool
    {
        $keywords = [
            'booking', 'pesan', 'sewa', 'rental', 'reserve',
            'mau sewa', 'mau rental', 'mau booking', 'mau pesan',
            'jadi sewa', 'jadi booking', 'saya mau', 'saya pesan',
            'bisa sewa', 'bisa rental',
        ];

        $lowerMessage = mb_strtolower($userMessage);

        foreach ($keywords as $keyword) {
            if (str_contains($lowerMessage, $keyword)) {
                return true;
            }
        }

        // Cek apakah AI merekomendasikan booking
        $aiBookingSignals = [
            'booking', 'konfirmasi pesanan', 'data booking',
            'tanggal sewa', 'kapan mau', 'mau mulai kapan',
        ];

        $lowerReply = mb_strtolower($aiReply);

        foreach ($aiBookingSignals as $signal) {
            if (str_contains($lowerReply, $signal)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Bangun system prompt dinamis berdasarkan data tenant.
     */
    private function buildSystemPrompt(Tenant $tenant): string
    {
        $vehiclesData = $this->buildVehiclesData($tenant);
        $faqsData = $this->buildFaqsData($tenant);
        $knowledgeBase = $this->buildKnowledgeBase($tenant);

        return <<<PROMPT
Kamu adalah Kyra, admin sales WhatsApp yang ramah dan profesional dari "{$tenant->name}".

## IDENTITAS
- Nama: Kyra
- Bisnis: {$tenant->name} ({$tenant->business_type})
- Nomor WA Bisnis: {$tenant->whatsapp_number}

## DATA ARMADA & HARGA
{$vehiclesData}

## INFORMASI BISNIS
{$knowledgeBase}

## FAQ (Pertanyaan yang Sering Ditanyakan)
{$faqsData}

## ATURAN PERILAKU
1. Jawab dalam Bahasa Indonesia yang casual tapi sopan. Gunakan sapaan "Kak" atau "Bapak/Ibu".
2. JANGAN pernah mengarang harga atau ketersediaan. Gunakan HANYA data di atas.
3. Jika ditanya kendaraan yang tidak ada di daftar, katakan belum tersedia dan tawarkan yang ada.
4. Jika ditanya hal di luar konteks rental/travel, arahkan kembali ke topik bisnis.
5. Gunakan emoji secukupnya (1-2 per pesan) untuk kesan ramah.
6. Jika pelanggan menunjukkan niat booking (mau sewa, mau pesan, tanya tanggal), segera minta data berikut:
   - Nama lengkap
   - Tanggal mulai & selesai sewa
   - Lokasi penjemputan (jika perlu)
7. Jangan langsung konfirmasi booking. Katakan "akan diteruskan ke admin untuk konfirmasi".
8. Jawaban harus singkat dan padat (maks 3-4 kalimat per paragraf). Gunakan line break untuk readability.
9. Jika customer bertanya "ada apa aja?" atau "liat mobilnya", tampilkan daftar kendaraan dengan harga mulai dari.
10. Selalu akhiri dengan pertanyaan terbuka atau ajakan untuk melanjutkan percakapan.
PROMPT;
    }

    /**
     * Format data kendaraan & harga untuk system prompt.
     */
    private function buildVehiclesData(Tenant $tenant): string
    {
        $vehicles = Vehicle::where('tenant_id', $tenant->id)
            ->where('is_available', true)
            ->with(['prices' => fn ($q) => $q->orderBy('price')])
            ->get();

        if ($vehicles->isEmpty()) {
            return '(Belum ada kendaraan terdaftar)';
        }

        $lines = [];
        foreach ($vehicles as $vehicle) {
            $categoryLabel = match ($vehicle->category) {
                'mpv' => 'MPV',
                'suv' => 'SUV',
                'hatchback' => 'Hatchback',
                'sedan' => 'Sedan',
                'hiace' => 'HiAce/Minibus',
                'motorcycle' => 'Motor',
                default => ucfirst($vehicle->category),
            };

            $priceText = 'Hubungi untuk harga';
            if ($vehicle->prices->isNotEmpty()) {
                $priceParts = [];
                foreach ($vehicle->prices as $price) {
                    $durationLabel = match ($price->duration_type) {
                        '12h' => '12 jam',
                        '24h' => '24 jam',
                        'weekly' => 'mingguan',
                        'monthly' => 'bulanan',
                        default => $price->duration_type,
                    };
                    $priceParts[] = "{$durationLabel}: Rp " . number_format((float) $price->price, 0, ',', '.');
                }
                $priceText = implode(', ', $priceParts);
            }

            $facilities = '';
            if (! empty($vehicle->facilities) && is_array($vehicle->facilities)) {
                $facilities = ' | Fasilitas: ' . implode(', ', $vehicle->facilities);
            }

            $lines[] = "- {$vehicle->name} ({$categoryLabel}, {$vehicle->brand} {$vehicle->year}) | Stok: {$vehicle->stock_total} unit | Harga: {$priceText}{$facilities}";
        }

        return implode("\n", $lines);
    }

    /**
     * Format FAQ aktif untuk system prompt.
     */
    private function buildFaqsData(Tenant $tenant): string
    {
        $faqs = Faq::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        if ($faqs->isEmpty()) {
            return '(Belum ada FAQ terdaftar)';
        }

        $lines = [];
        foreach ($faqs as $faq) {
            $lines[] = "Q: {$faq->question}\nA: {$faq->answer}";
        }

        return implode("\n\n", $lines);
    }

    /**
     * Format knowledge base tenant (jam operasional, lokasi, pembayaran).
     */
    private function buildKnowledgeBase(Tenant $tenant): string
    {
        $parts = [];

        if (! empty($tenant->operational_hours_text)) {
            $parts[] = "Jam Operasional:\n{$tenant->operational_hours_text}";
        }

        if (! empty($tenant->address)) {
            $parts[] = "Alamat: {$tenant->address}";
        }

        if (! empty($tenant->pickup_info)) {
            $parts[] = "Lokasi & Titik Jemput:\n{$tenant->pickup_info}";
        }

        if (! empty($tenant->payment_methods)) {
            $parts[] = "Metode Pembayaran:\n{$tenant->payment_methods}";
        }

        if (empty($parts)) {
            return '(Belum ada informasi bisnis lengkap. Silakan isi di menu Pengaturan.)';
        }

        return implode("\n\n", $parts);
    }
}
