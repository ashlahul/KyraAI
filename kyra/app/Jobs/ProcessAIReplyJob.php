<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\BookingIntent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use App\Services\AIService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAIReplyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maksimum percobaan jika job gagal.
     */
    public int $tries = 3;

    /**
     * Timeout dalam detik (termasuk sleep delays + Groq API).
     */
    public int $timeout = 120;

    public function __construct(
        private Conversation $conversation,
        private Tenant $tenant,
        private string $userMessage,
    ) {}

    /**
     * Proses balasan AI dengan simulasi perilaku manusia (human-like delays).
     */
    public function handle(AIService $aiService, WhatsAppGatewayService $waService): void
    {
        Log::info('Job AI dimulai', [
            'conversation_id' => $this->conversation->id,
            'tenant' => $this->tenant->name,
            'user_message' => $this->userMessage,
        ]);

        // ──────────────────────────────────────────────
        // LANGKAH 1: Simulasi "Admin sibuk" (3-6 detik)
        // Seolah admin baru melihat notifikasi dan membuka HP
        // ──────────────────────────────────────────────
        $adminDelay = random_int(3, 6);
        Log::info("Simulasi admin membuka HP ({$adminDelay}s)", [
            'conversation_id' => $this->conversation->id,
        ]);
        sleep($adminDelay);

        // ──────────────────────────────────────────────
        // LANGKAH 2: Proses AI (1-3 detik natural dari Groq API)
        // ──────────────────────────────────────────────
        $chatHistory = Message::where('conversation_id', $this->conversation->id)
            ->orderBy('created_at', 'asc')
            ->limit(10)
            ->get()
            ->map(fn (Message $msg) => [
                'sender' => $msg->sender,
                'content' => $msg->content,
            ])
            ->toArray();

        $aiReply = $aiService->generateReply(
            $this->tenant,
            $this->userMessage,
            $chatHistory,
        );

        Log::info('AI reply diterima', [
            'conversation_id' => $this->conversation->id,
            'reply_length' => strlen($aiReply),
            'reply_preview' => substr($aiReply, 0, 100),
        ]);

        // ──────────────────────────────────────────────
        // LANGKAH 3: Simulasi "Admin mengetik" (1-3 detik)
        // Seolah admin sedang membaca dan mengetik balasan
        // ──────────────────────────────────────────────
        $typingDelay = random_int(1, 3);
        Log::info("Simulasi admin mengetik ({$typingDelay}s)", [
            'conversation_id' => $this->conversation->id,
        ]);
        sleep($typingDelay);

        // ──────────────────────────────────────────────
        // LANGKAH 4: Kirim pesan via WhatsApp (Fonnte API)
        // ──────────────────────────────────────────────
        $customerPhone = $this->conversation->customer_phone;
        $sent = $waService->sendMessage($customerPhone, $aiReply);

        if ($sent) {
            Log::info('Balasan AI terkirim ke customer', [
                'phone' => $customerPhone,
                'conversation_id' => $this->conversation->id,
                'total_delay' => ($adminDelay + $typingDelay) . 's',
            ]);
        } else {
            Log::error('Gagal kirim balasan AI ke customer', [
                'phone' => $customerPhone,
                'conversation_id' => $this->conversation->id,
            ]);
        }

        // ──────────────────────────────────────────────
        // LANGKAH 5: Simpan balasan ke database
        // ──────────────────────────────────────────────
        Message::create([
            'conversation_id' => $this->conversation->id,
            'sender' => 'ai',
            'content' => $aiReply,
            'message_type' => 'text',
        ]);

        $this->conversation->update(['last_message_at' => now()]);

        // Intent Detection: cek apakah ada niat booking
        if ($aiService->detectBookingIntent($this->userMessage, $aiReply)) {
            $this->createBookingIntent();
        }
    }

    /**
     * Buat booking intent baru dari percakapan.
     * Hanya buat jika belum ada booking pending untuk conversation ini.
     */
    private function createBookingIntent(): void
    {
        $existing = BookingIntent::where('conversation_id', $this->conversation->id)
            ->where('status', 'pending')
            ->exists();

        if ($existing) {
            Log::info('Booking intent sudah ada, skip', [
                'conversation_id' => $this->conversation->id,
            ]);

            return;
        }

        BookingIntent::create([
            'conversation_id' => $this->conversation->id,
            'tenant_id' => $this->tenant->id,
            'customer_name' => $this->conversation->customer_name ?? 'Pelanggan',
            'customer_phone' => $this->conversation->customer_phone,
            'vehicle_name' => '-',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(2),
            'status' => 'pending',
        ]);

        Log::info('Booking intent baru dibuat', [
            'conversation_id' => $this->conversation->id,
            'tenant' => $this->tenant->name,
            'customer_phone' => $this->conversation->customer_phone,
        ]);
    }

    /**
     * Handle job failure setelah semua retries habis.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Job AI gagal setelah semua retries', [
            'conversation_id' => $this->conversation->id,
            'tenant' => $this->tenant->name,
            'error' => $exception->getMessage(),
        ]);

        try {
            $waService = app(WhatsAppGatewayService::class);
            $waService->sendMessage(
                $this->conversation->customer_phone,
                'Mohon maaf, sedang ada gangguan sistem. Admin kami akan segera menghubungi Anda. 🙏',
            );
        } catch (\Throwable $e) {
            Log::error('Gagal kirim pesan fallback', ['error' => $e->getMessage()]);
        }
    }
}
