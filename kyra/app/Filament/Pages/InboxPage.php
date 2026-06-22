<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\BookingIntent;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\WhatsAppGatewayService;
use Filament\Facades\Filament;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;

class InboxPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Inbox';

    protected static ?string $navigationLabel = 'Inbox Chat';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Inbox Chat';

    protected static string $view = 'filament.pages.inbox-page';

    public static function getNavigationBadge(): ?string
    {
        $count = Cache::remember('nav_badge_unread', now()->addSeconds(30), function () {
            return Message::where('sender', 'customer')->where('is_read', false)->count();
        });

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public ?string $selectedConversationId = null;

    public string $searchQuery = '';

    public string $replyMessage = '';

    public bool $showBookingForm = false;

    public function mount(): void
    {
        // Jangan auto-select conversation agar pesan tetap unread
        // sampai admin benar-benar klik conversation tersebut
    }

    #[Computed]
    public function conversations(): Collection
    {
        $cacheKey = 'inbox_convs_' . (Filament::getTenant()?->id ?? 'g');

        return Cache::remember($cacheKey, now()->addSeconds(30), function () {
            $query = Conversation::query()
                ->with(['messages' => fn ($q) => $q->latest()->limit(1)])
                ->latest('last_message_at');

            if (filled($this->searchQuery)) {
                $query->where(function ($q) {
                    $q->where('customer_name', 'like', "%{$this->searchQuery}%")
                        ->orWhere('customer_phone', 'like', "%{$this->searchQuery}%");
                });
            }

            $conversations = $query->limit(50)->get();

            $unreadCounts = Message::selectRaw('conversation_id, COUNT(*) as cnt')
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->groupBy('conversation_id')
                ->pluck('cnt', 'conversation_id');

            $conversations->each(function ($conv) use ($unreadCounts) {
                $conv->unread_count = $unreadCounts[$conv->id] ?? 0;
            });

            return $conversations;
        });
    }

    #[Computed]
    public function selectedConversation(): ?Conversation
    {
        if (! $this->selectedConversationId) {
            return null;
        }

        $cacheKey = 'inbox_conv_detail_' . $this->selectedConversationId;

        return Cache::remember($cacheKey, now()->addSeconds(15), function () {
            return Conversation::with(['messages' => fn ($q) => $q->orderBy('created_at', 'asc')])
                ->find($this->selectedConversationId);
        });
    }

    public function selectConversation(string $conversationId): void
    {
        $this->selectedConversationId = $conversationId;
        $this->markAsRead($conversationId);
    }

    public function markAsRead(string $conversationId): void
    {
        Message::where('conversation_id', $conversationId)
            ->where('sender', 'customer')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $this->clearInboxCache();
    }

    private function clearInboxCache(): void
    {
        Cache::forget('nav_badge_unread');
        Cache::forget('inbox_unread_counts');
        Cache::forget('inbox_convs_' . (Filament::getTenant()?->id ?? 'g'));
        Cache::forget('dashboard_stats_' . (Filament::getTenant()?->id ?? 'global'));

        if ($this->selectedConversationId) {
            Cache::forget('inbox_conv_detail_' . $this->selectedConversationId);
        }
    }

    public function sendReply(): void
    {
        if (blank($this->replyMessage) || ! $this->selectedConversationId) {
            return;
        }

        $conversation = Conversation::find($this->selectedConversationId);

        if (! $conversation) {
            return;
        }

        Message::create([
            'conversation_id' => $this->selectedConversationId,
            'sender' => 'admin',
            'content' => $this->replyMessage,
            'message_type' => 'text',
        ]);

        $conversation->update(['last_message_at' => now()]);

        $waService = app(WhatsAppGatewayService::class);
        $sent = $waService->sendMessage($conversation->customer_phone, $this->replyMessage);

        $this->replyMessage = '';
        $this->clearInboxCache();

        if ($sent) {
            Notification::make()
                ->title('Pesan terkirim')
                ->success()
                ->duration(2000)
                ->send();
        } else {
            Notification::make()
                ->title('Pesan tersimpan tapi gagal dikirim via WhatsApp')
                ->warning()
                ->duration(3000)
                ->send();
        }
    }

    public function handover(): void
    {
        if (! $this->selectedConversationId) {
            return;
        }

        Conversation::where('id', $this->selectedConversationId)
            ->update(['status' => 'handover']);

        $this->clearInboxCache();

        Notification::make()
            ->title('Chat diambil alih')
            ->body('AI dinonaktifkan untuk percakapan ini. Silakan balas manual.')
            ->warning()
            ->send();
    }

    public function markClosed(): void
    {
        if (! $this->selectedConversationId) {
            return;
        }

        Conversation::where('id', $this->selectedConversationId)
            ->update(['status' => 'closed']);

        $this->clearInboxCache();

        Notification::make()
            ->title('Percakapan ditutup')
            ->success()
            ->send();
    }

    public function createBooking(): void
    {
        $conversation = $this->selectedConversation();

        if (! $conversation) {
            return;
        }

        BookingIntent::create([
            'conversation_id' => $conversation->id,
            'tenant_id' => $conversation->tenant_id,
            'customer_name' => $conversation->customer_name ?? 'Pelanggan',
            'customer_phone' => $conversation->customer_phone,
            'vehicle_name' => '-',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(2),
            'status' => 'pending',
        ]);

        $this->showBookingForm = false;
        $this->clearInboxCache();

        Notification::make()
            ->title('Booking dibuat')
            ->body('Booking intent baru telah dibuat. Silakan lengkapi detailnya di halaman Booking.')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
