<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\BookingIntent;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Vehicle;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class StatsOverview extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $stats = Cache::remember('dashboard_stats_' . (filament()->getTenant()?->id ?? 'global'), now()->addSeconds(30), function () {
            $messagesToday = Message::whereDate('created_at', today())->count();
            $messagesYesterday = Message::whereDate('created_at', today()->subDay())->count();

            $trend = Message::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(6)->startOfDay())
                ->groupBy('date')
                ->pluck('count', 'date');

            $trendData = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $trendData[] = $trend[$date] ?? 0;
            }

            return [
                'messagesToday' => $messagesToday,
                'messagesYesterday' => $messagesYesterday,
                'trendData' => $trendData,
                'bookingConfirmed' => BookingIntent::where('status', 'confirmed')->count(),
                'pendingBookings' => BookingIntent::where('status', 'pending')->count(),
                'newLeads' => Lead::where('status', 'new')->count(),
                'handoverChats' => Conversation::where('status', 'handover')->count(),
                'activeVehicles' => Vehicle::where('is_available', true)->count(),
            ];
        });

        $trendPercent = $stats['messagesYesterday'] > 0
            ? round((($stats['messagesToday'] - $stats['messagesYesterday']) / $stats['messagesYesterday']) * 100)
            : 0;

        return [
            Stat::make('Pesan Masuk Hari Ini', $stats['messagesToday'])
                ->description($trendPercent >= 0 ? "Naik {$trendPercent}% dari kemarin" : "Turun " . abs($trendPercent) . "% dari kemarin")
                ->descriptionIcon($trendPercent >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($trendPercent >= 0 ? 'success' : 'danger')
                ->chart($stats['trendData']),

            Stat::make('Booking Berhasil', $stats['bookingConfirmed'])
                ->description('Total booking terkonfirmasi')
                ->descriptionIcon('heroicon-o-calendar-days')
                ->color('success'),

            Stat::make('Prospek Pending Follow-up', $stats['pendingBookings'] + $stats['newLeads'] + $stats['handoverChats'])
                ->description('Butuh tindak lanjut segera')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Total Armada Aktif', $stats['activeVehicles'])
                ->description('Kendaraan siap disewakan')
                ->descriptionIcon('heroicon-o-truck')
                ->color('info'),
        ];
    }
}
