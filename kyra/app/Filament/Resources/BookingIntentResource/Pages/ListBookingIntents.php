<?php

declare(strict_types=1);

namespace App\Filament\Resources\BookingIntentResource\Pages;

use App\Filament\Resources\BookingIntentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListBookingIntents extends ListRecords
{
    protected static string $resource = BookingIntentResource::class;

    protected static string $view = 'filament.resources.booking-intent-resource.pages.list-booking-intents';

    public ?string $statusFilter = null;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    protected function getViewData(): array
    {
        return [
            'statusFilter' => $this->statusFilter,
        ];
    }

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        return $query;
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }
}
