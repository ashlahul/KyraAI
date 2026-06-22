<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\BookingIntentResource\Pages;
use App\Models\BookingIntent;
use App\Services\WhatsAppGatewayService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class BookingIntentResource extends Resource
{
    protected static ?string $model = BookingIntent::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Booking';

    protected static ?string $navigationLabel = 'Booking';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Booking';

    protected static ?string $pluralModelLabel = 'Booking';

    public static function getNavigationBadge(): ?string
    {
        $count = \Illuminate\Support\Facades\Cache::remember('nav_badge_pending_booking', now()->addSeconds(30), function () {
            return BookingIntent::where('status', 'pending')->count();
        });

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Pelanggan')
                    ->schema([
                        Forms\Components\TextInput::make('customer_name')
                            ->label('Nama Pelanggan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('customer_phone')
                            ->label('Nomor WhatsApp')
                            ->required()
                            ->maxLength(20)
                            ->prefix('+62'),
                    ])->columns(2),

                Forms\Components\Section::make('Detail Sewa')
                    ->schema([
                        Forms\Components\TextInput::make('vehicle_name')
                            ->label('Kendaraan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('pickup_location')
                            ->label('Lokasi Jemput')
                            ->maxLength(255)
                            ->placeholder('Contoh: Bandara Juanda, Hotel X'),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->required()
                            ->native(false)
                            ->displayFormat('d M Y'),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->required()
                            ->after('start_date')
                            ->native(false)
                            ->displayFormat('d M Y'),
                        Forms\Components\Select::make('status')
                            ->label('Status Booking')
                            ->required()
                            ->options([
                                'pending' => 'Pending',
                                'confirmed' => 'Dikonfirmasi',
                                'completed' => 'Selesai',
                                'cancelled' => 'Dibatalkan',
                            ])
                            ->native(false)
                            ->default('pending'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Nama Customer')
                    ->searchable()
                    ->sortable()
                    ->weight('font-semibold')
                    ->icon('heroicon-o-user'),
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('No. WhatsApp')
                    ->searchable()
                    ->icon('heroicon-o-phone')
                    ->copyable()
                    ->copyMessage('Nomor disalin')
                    ->copyMessageDuration(1500),
                Tables\Columns\TextColumn::make('vehicle_name')
                    ->label('Mobil')
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-o-truck'),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal Sewa')
                    ->date('d M Y')
                    ->sortable()
                    ->description(fn (BookingIntent $record): string => 's/d ' . Carbon::parse($record->end_date)->format('d M Y')),
                Tables\Columns\TextColumn::make('duration')
                    ->label('Durasi')
                    ->getStateUsing(fn (BookingIntent $record): string => Carbon::parse($record->start_date)->diffInDays(Carbon::parse($record->end_date)) . ' hari'),
                Tables\Columns\TextColumn::make('pickup_location')
                    ->label('Lokasi Jemput')
                    ->limit(25)
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'confirmed' => 'success',
                        'completed' => 'info',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pending',
                        'confirmed' => 'Dikonfirmasi',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Dikonfirmasi',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->filtersFormColumns(2)
            ->actions([
                Tables\Actions\Action::make('confirm')
                    ->label('Konfirmasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Booking')
                    ->modalDescription('Booking akan dikonfirmasi dan pesan WhatsApp otomatis dikirim ke pelanggan.')
                    ->modalSubmitActionLabel('Ya, Konfirmasi')
                    ->visible(fn (BookingIntent $record): bool => $record->status === 'pending')
                    ->action(function (BookingIntent $record) {
                        $record->update(['status' => 'confirmed']);

                        app(WhatsAppGatewayService::class)->sendMessage(
                            $record->customer_phone,
                            "Halo {$record->customer_name}! Booking Anda untuk *{$record->vehicle_name}* telah *DIKONFIRMASI*.\n\n"
                            . "Detail Sewa:\n"
                            . "- Kendaraan: {$record->vehicle_name}\n"
                            . "- Tanggal: " . Carbon::parse($record->start_date)->format('d M Y') . " s/d " . Carbon::parse($record->end_date)->format('d M Y') . "\n"
                            . ($record->pickup_location ? "- Lokasi Jemput: {$record->pickup_location}\n" : '')
                            . "\nTerima kasih telah mempercayai layanan kami!"
                        );

                        \Filament\Notifications\Notification::make()
                            ->title('Booking dikonfirmasi')
                            ->body('Pesan WhatsApp telah dikirim ke pelanggan.')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Booking')
                    ->modalDescription('Yakin ingin membatalkan booking ini? Pelanggan akan menerima notifikasi pembatalan via WhatsApp.')
                    ->modalSubmitActionLabel('Ya, Batalkan')
                    ->visible(fn (BookingIntent $record): bool => in_array($record->status, ['pending', 'confirmed']))
                    ->action(function (BookingIntent $record) {
                        $record->update(['status' => 'cancelled']);

                        app(WhatsAppGatewayService::class)->sendMessage(
                            $record->customer_phone,
                            "Halo {$record->customer_name}, mohon maaf booking Anda untuk *{$record->vehicle_name}* pada tanggal "
                            . Carbon::parse($record->start_date)->format('d M Y') . " telah *DIBATALKAN*.\n\n"
                            . "Silakan hubungi kami untuk informasi lebih lanjut. Terima kasih."
                        );

                        \Filament\Notifications\Notification::make()
                            ->title('Booking dibatalkan')
                            ->body('Pembatalan telah dikirim ke pelanggan via WhatsApp.')
                            ->danger()
                            ->send();
                    }),

                Tables\Actions\Action::make('complete')
                    ->label('Selesai')
                    ->icon('heroicon-o-check-badge')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Tandai Selesai')
                    ->modalDescription('Tandai booking ini sebagai selesai (mobil sudah dikembalikan).')
                    ->visible(fn (BookingIntent $record): bool => $record->status === 'confirmed')
                    ->action(fn (BookingIntent $record) => $record->update(['status' => 'completed'])),

                Tables\Actions\ViewAction::make()
                    ->label('Detail'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookingIntents::route('/'),
            'create' => Pages\CreateBookingIntent::route('/create'),
            'view' => Pages\ViewBookingIntent::route('/{record}'),
            'edit' => Pages\EditBookingIntent::route('/{record}/edit'),
        ];
    }
}
