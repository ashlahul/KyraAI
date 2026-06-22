<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Message;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class ConversationsChart extends ChartWidget
{
    protected static ?string $heading = 'Grafik Pesan Masuk (7 Hari Terakhir)';

    protected static ?int $sort = 2;

    protected static ?string $maxHeight = '300px';

    protected static ?string $pollingInterval = null;

    protected function getData(): array
    {
        $cached = Cache::remember('chart_messages_7d_' . (filament()->getTenant()?->id ?? 'global'), now()->addMinutes(5), function () {
            $messages = Message::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(6)->startOfDay())
                ->groupBy('date')
                ->pluck('count', 'date');

            $data = [];
            $labels = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i);
                $labels[] = $date->locale('id')->isoFormat('ddd, D MMM');
                $data[] = $messages[$date->format('Y-m-d')] ?? 0;
            }

            return ['data' => $data, 'labels' => $labels];
        });

        return [
            'datasets' => [
                [
                    'label' => 'Pesan Masuk',
                    'data' => $cached['data'],
                    'backgroundColor' => 'rgba(37, 211, 102, 0.8)',
                    'borderColor' => 'rgb(37, 211, 102)',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                    'barPercentage' => 0.7,
                ],
            ],
            'labels' => $cached['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['stepSize' => 1, 'precision' => 0],
                    'grid' => ['color' => 'rgba(0, 0, 0, 0.05)'],
                ],
                'x' => [
                    'grid' => ['display' => false],
                ],
            ],
        ];
    }
}
