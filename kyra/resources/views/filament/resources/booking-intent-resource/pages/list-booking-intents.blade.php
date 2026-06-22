<x-filament-panels::page>
    {{-- Status Filter Tabs --}}
    <div class="mb-4">
        @php
            $counts = \Illuminate\Support\Facades\Cache::remember('booking_tab_counts_' . (\Filament\Facades\Filament::getTenant()?->id ?? 'g'), now()->addSeconds(30), function () {
                return \App\Models\BookingIntent::selectRaw('status, COUNT(*) as cnt')
                    ->groupBy('status')
                    ->pluck('cnt', 'status');
            });
        @endphp
        <x-filament::tabs>
            <x-filament::tabs.item
                :active="$statusFilter === null"
                wire:click="$set('statusFilter', null)"
                :badge="array_sum($counts->toArray())"
            >
                Semua
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusFilter === 'pending'"
                wire:click="$set('statusFilter', 'pending')"
                :badge="$counts['pending'] ?? 0"
                badge-color="warning"
            >
                Pending
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusFilter === 'confirmed'"
                wire:click="$set('statusFilter', 'confirmed')"
                :badge="$counts['confirmed'] ?? 0"
                badge-color="success"
            >
                Dikonfirmasi
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusFilter === 'completed'"
                wire:click="$set('statusFilter', 'completed')"
                :badge="$counts['completed'] ?? 0"
            >
                Selesai
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$statusFilter === 'cancelled'"
                wire:click="$set('statusFilter', 'cancelled')"
                :badge="$counts['cancelled'] ?? 0"
                badge-color="danger"
            >
                Dibatalkan
            </x-filament::tabs.item>
        </x-filament::tabs>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
