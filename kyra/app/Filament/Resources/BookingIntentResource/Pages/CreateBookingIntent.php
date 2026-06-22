<?php

declare(strict_types=1);

namespace App\Filament\Resources\BookingIntentResource\Pages;

use App\Filament\Resources\BookingIntentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBookingIntent extends CreateRecord
{
    protected static string $resource = BookingIntentResource::class;
}
