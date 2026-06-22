<x-filament-panels::page>
    <link rel="stylesheet" href="/css/inbox.css">

    <div class="inbox-container" x-data="{ showBooking: @entangle('showBookingForm') }">
        {{-- LEFT SIDEBAR --}}
        <div class="inbox-sidebar">
            <div class="inbox-search">
                <input type="text" placeholder="Cari nama atau nomor..." wire:model.live.debounce.500ms="searchQuery" />
            </div>

            <div class="conversation-list">
                @forelse ($this->conversations as $conversation)
                    <div
                        class="conversation-item {{ $selectedConversationId === $conversation->id ? 'active' : '' }}"
                        wire:click="selectConversation('{{ $conversation->id }}')"
                    >
                        <div class="conversation-avatar">
                            {{ strtoupper(substr($conversation->customer_name ?? $conversation->customer_phone, 0, 1)) }}
                        </div>
                        <div class="conversation-info">
                            <div class="conversation-header">
                                <span class="conversation-name">{{ $conversation->customer_name ?? $conversation->customer_phone }}</span>
                                <span class="conversation-time">{{ $conversation->last_message_at?->shortAbsoluteDiffForHumans() ?? '-' }}</span>
                            </div>
                            <div class="conversation-preview">
                                <span class="status-dot {{ $conversation->status }}"></span>
                                <span>
                                    @if ($conversation->messages->isNotEmpty())
                                        @php $lastMsg = $conversation->messages->first(); @endphp
                                        {{ $lastMsg->sender === 'customer' ? '' : ($lastMsg->sender === 'ai' ? 'AI: ' : 'Anda: ') }}{{ Str::limit($lastMsg->content, 40) }}
                                    @else
                                        Belum ada pesan
                                    @endif
                                </span>
                            </div>
                        </div>
                        @if ($conversation->unread_count > 0)
                            <span class="unread-badge">{{ $conversation->unread_count }}</span>
                        @endif
                    </div>
                @empty
                    <div class="empty-state" style="padding:2rem;"><p>Tidak ada percakapan</p></div>
                @endforelse
            </div>
        </div>

        {{-- RIGHT PANEL --}}
        @if ($this->selectedConversation)
            @php $conv = $this->selectedConversation; @endphp
            <div class="inbox-detail">
                <div class="inbox-detail-header">
                    <div class="detail-customer">
                        <div class="conversation-avatar" style="width:40px;height:40px;font-size:0.9rem;">
                            {{ strtoupper(substr($conv->customer_name ?? $conv->customer_phone, 0, 1)) }}
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:0.9rem;">{{ $conv->customer_name ?? 'Pelanggan' }}</div>
                            <div style="font-size:0.75rem;color:rgb(140,140,140);display:flex;align-items:center;gap:0.35rem;">
                                <span class="status-dot {{ $conv->status }}"></span>
                                {{ $conv->customer_phone }} &middot;
                                @if ($conv->status === 'active') Aktif
                                @elseif ($conv->status === 'handover') Handover
                                @else Ditutup @endif
                            </div>
                        </div>
                    </div>
                    <div class="detail-actions">
                        @if ($conv->status === 'active')
                            <button class="action-btn handover" wire:click="handover" wire:confirm="Ambil alih chat ini?">
                                <x-heroicon-o-hand-raised style="width:16px;height:16px;" /> Ambil Alih
                            </button>
                        @endif
                        @if ($conv->status !== 'closed')
                            <button class="action-btn close-chat" wire:click="markClosed" wire:confirm="Tandai selesai?">
                                <x-heroicon-o-check-circle style="width:16px;height:16px;" /> Selesai
                            </button>
                        @endif
                        <button class="action-btn booking" x-on:click="showBooking = true">
                            <x-heroicon-o-calendar style="width:16px;height:16px;" /> Buat Booking
                        </button>
                    </div>
                </div>

                <div class="chat-area" id="chat-area" wire:poll.60s>
                    @foreach ($conv->messages as $message)
                        <div class="chat-bubble {{ $message->sender }}">
                            <div class="chat-sender {{ $message->sender }}">
                                @if ($message->sender === 'customer') Pelanggan
                                @elseif ($message->sender === 'ai') AI Bot
                                @else Admin @endif
                            </div>
                            {{ $message->content }}
                            <div class="chat-time">{{ $message->created_at?->format('H:i') }}</div>
                        </div>
                    @endforeach
                </div>

                @if ($conv->status !== 'closed')
                    <form wire:submit="sendReply" class="reply-box">
                        <input type="text" placeholder="Ketik balasan..." wire:model="replyMessage" autocomplete="off" />
                        <button type="submit" class="send-btn">
                            <x-heroicon-o-paper-airplane style="width:20px;height:20px;" />
                        </button>
                    </form>
                @else
                    <div style="padding:1rem;text-align:center;color:rgb(140,140,140);background:white;border-top:1px solid rgba(0,0,0,0.08);font-size:0.85rem;">
                        Percakapan ini sudah ditutup
                    </div>
                @endif
            </div>
        @else
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:80px;height:80px;opacity:0.3;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                </svg>
                <p style="font-size:1.1rem;font-weight:500;">Pilih percakapan untuk memulai</p>
                <p style="font-size:0.85rem;">Inbox Chat KyraAI</p>
            </div>
        @endif

        {{-- Booking Modal --}}
        <template x-if="showBooking">
            <div class="booking-overlay" x-on:click.self="showBooking = false">
                <div class="booking-modal">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:1rem;">Buat Booking Baru</h3>
                    <p style="font-size:0.85rem;color:rgb(110,110,110);margin-bottom:1.25rem;">
                        Booking akan dibuat dengan data dari percakapan ini. Lengkapi detail di halaman Booking.
                    </p>
                    <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                        <button class="action-btn" style="background:rgb(240,240,240);color:rgb(80,80,80);" x-on:click="showBooking = false">Batal</button>
                        <button class="action-btn booking" wire:click="createBooking" x-on:click="showBooking = false">
                            <x-heroicon-o-check style="width:16px;height:16px;" /> Buat Booking
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @script
    <script>
        Livewire.hook('message.processed', () => {
            const el = document.getElementById('chat-area');
            if (el) el.scrollTop = el.scrollHeight;
        });
    </script>
    @endscript
</x-filament-panels::page>
