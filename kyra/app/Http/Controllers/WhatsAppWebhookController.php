<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\ProcessAIReplyJob;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Terima webhook dari Fonnte, simpan pesan, dispatch job AI.
     * Response 200 segera agar Fonnte tidak timeout.
     */
    public function handle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'nullable|string|max:30',
            'sender' => 'nullable|string|max:30',
            'pengirim' => 'nullable|string|max:30',
            'message' => 'nullable|string|max:5000',
            'pesan' => 'nullable|string|max:5000',
            'name' => 'nullable|string|max:100',
            'pushname' => 'nullable|string|max:100',
            'chat' => 'nullable|string',
            'type' => 'nullable|string',
        ]);

        $phone = $validated['from'] ?? $validated['sender'] ?? $validated['pengirim'] ?? null;
        $userMessage = $validated['message'] ?? $validated['pesan'] ?? null;
        $customerName = $validated['name'] ?? $validated['pushname'] ?? null;

        Log::info('Webhook diterima', $validated);

        // Abaikan jika bukan pesan teks atau data tidak lengkap
        if (empty($phone) || empty($userMessage)) {
            Log::info('Webhook diabaikan: data tidak lengkap', [
                'phone' => $phone,
                'has_message' => ! empty($userMessage),
            ]);

            return response()->json(['status' => true, 'message' => 'ignored']);
        }

        // Normalisasi nomor: hapus prefix 62/0/+ agar cocok dengan DB
        $normalizedPhone = $this->normalizePhone($phone);

        // Cari tenant berdasarkan whatsapp_number
        $tenant = $this->findTenant($normalizedPhone);

        if (! $tenant) {
            Log::warning('Tenant tidak ditemukan untuk nomor', ['phone' => $phone, 'normalized' => $normalizedPhone]);

            return response()->json(['status' => true, 'message' => 'tenant not found']);
        }

        if (! $tenant->is_active) {
            Log::info('Tenant tidak aktif', ['tenant' => $tenant->name]);

            return response()->json(['status' => true, 'message' => 'tenant inactive']);
        }

        // Cari atau buat conversation
        $conversation = $this->findOrCreateConversation($tenant, $normalizedPhone, $customerName);

        // Abaikan jika conversation sudah ditutup
        if ($conversation->status === 'closed') {
            Log::info('Conversation sudah ditutup', ['conversation_id' => $conversation->id]);

            return response()->json(['status' => true, 'message' => 'conversation closed']);
        }

        // Simpan pesan customer
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender' => 'customer',
            'content' => $userMessage,
            'message_type' => $validated['type'] ?? 'text',
            'is_read' => false,
        ]);

        // Update last_message_at
        $conversation->update(['last_message_at' => now()]);

        Log::info('Pesan disimpan', [
            'message_id' => $message->id,
            'conversation_id' => $conversation->id,
            'tenant' => $tenant->name,
            'phone' => $normalizedPhone,
        ]);

        // Dispatch job AI ke queue (async, tidak blocking response)
        // Skip AI jika conversation dalam mode handover (admin balas manual)
        if ($conversation->status !== 'handover') {
            ProcessAIReplyJob::dispatch($conversation, $tenant, $userMessage)
                ->onQueue('wa-bot');

            Log::info('AI job dispatched', [
                'conversation_id' => $conversation->id,
            ]);
        } else {
            Log::info('AI di-skip: conversation handover mode', [
                'conversation_id' => $conversation->id,
            ]);
        }

        return response()->json(['status' => true, 'message' => 'processed']);
    }

    /**
     * Normalisasi nomor telepon untuk pencocokan dengan database.
     */
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Hapus prefix 62
        if (str_starts_with($phone, '62')) {
            $phone = substr($phone, 2);
        }

        // Hapus leading 0
        if (str_starts_with($phone, '0')) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }

    /**
     * Cari tenant berdasarkan nomor pelanggan.
     * Mencocokkan dengan semua tenant aktif (routing berdasarkan bisnis, bukan nomor pengirim).
     */
    private function findTenant(string $customerPhone): ?Tenant
    {
        // Strategi 1: Cari tenant yang whatsapp_number-nya berbeda dari customer
        // (artinya customer mengirim ke nomor bisnis tenant tersebut)
        // Untuk testing: ambil tenant aktif pertama
        return Tenant::where('is_active', true)->first();
    }

    /**
     * Cari conversation yang sudah ada atau buat baru.
     */
    private function findOrCreateConversation(Tenant $tenant, string $phone, ?string $customerName = null): Conversation
    {
        $conversation = Conversation::where('tenant_id', $tenant->id)
            ->where('customer_phone', $phone)
            ->whereIn('status', ['active', 'handover'])
            ->latest('last_message_at')
            ->first();

        if ($conversation) {
            if ($customerName && empty($conversation->customer_name)) {
                $conversation->update(['customer_name' => $customerName]);
            }

            return $conversation;
        }

        // Buat conversation baru
        $conversation = Conversation::create([
            'tenant_id' => $tenant->id,
            'customer_phone' => $phone,
            'customer_name' => $customerName,
            'status' => 'active',
            'last_message_at' => now(),
        ]);

        Log::info('Conversation baru dibuat', [
            'conversation_id' => $conversation->id,
            'phone' => $phone,
            'tenant' => $tenant->name,
        ]);

        return $conversation;
    }
}
