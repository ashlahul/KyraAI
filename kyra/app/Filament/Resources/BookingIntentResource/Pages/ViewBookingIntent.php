<?php

declare(strict_types=1);

namespace App\Filament\Resources\BookingIntentResource\Pages;

use App\Filament\Resources\BookingIntentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewBookingIntent extends ViewRecord
{
    protected static string $resource = BookingIntentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
