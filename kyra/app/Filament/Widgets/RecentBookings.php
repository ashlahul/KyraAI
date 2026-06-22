<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\BookingIntentResource;
use App\Models\BookingIntent;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentBookings extends BaseWidget
{
    protected static ?string $heading = 'Booking Intent Terbaru';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                BookingIntent::query()
                    ->where('status', 'pending')
                    ->latest('created_at')
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Pelanggan')
                    ->weight('font-semibold')
                    ->icon('heroicon-o-user'),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('Telepon')
                    ->icon('heroicon-o-phone'),
                Tables\Columns\TextColumn::make('vehicle_name')
                    ->label('Kendaraan')
                    ->icon('heroicon-o-truck'),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date('d M Y'),
                Tables\Columns\TextColumn::make('pickup_location')
                    ->label('Lokasi')
                    ->limit(25)
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Diterima')
                    ->since(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (): string => 'Perlu Konfirmasi'),
            ])
            ->actions([
                Tables\Actions\Action::make('confirm')
                    ->label('Konfirmasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->size('sm')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Booking')
                    ->modalDescription('Yakin ingin mengkonfirmasi booking ini?')
                    ->action(fn (BookingIntent $record) => $record->update(['status' => 'confirmed'])),
                Tables\Actions\Action::make('view')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->size('sm')
                    ->url(fn (BookingIntent $record): string => BookingIntentResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Tidak ada booking pending')
            ->emptyStateDescription('Semua booking sudah dikonfirmasi.')
            ->emptyStateIcon('heroicon-o-check-badge')
            ->paginated(false);
    }
}
