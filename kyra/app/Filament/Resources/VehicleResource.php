<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleResource\Pages;
use App\Models\Vehicle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Manajemen Armada';

    protected static ?string $navigationLabel = 'Kendaraan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Kendaraan';

    protected static ?string $pluralModelLabel = 'Kendaraan';

    public static function getCategoryOptions(): array
    {
        return [
            'mpv' => 'MPV',
            'suv' => 'SUV',
            'hatchback' => 'Hatchback',
            'sedan' => 'Sedan',
            'hiace' => 'HiAce / Minibus',
            'motorcycle' => 'Motor',
        ];
    }

    public static function getFacilityOptions(): array
    {
        return [
            'AC' => 'AC',
            'Audio' => 'Audio / Musik',
            'USB' => 'Charger USB',
            'Bluetooth' => 'Bluetooth',
            'Bagasi Luas' => 'Bagasi Luas',
            '7 Seater' => '7 Seater',
            '5 Seater' => '5 Seater',
            '15 Seater' => '15 Seater',
            'Transmisi Manual' => 'Transmisi Manual',
            'Transmisi Automatic' => 'Transmisi Automatic',
            'Power Steering' => 'Power Steering',
            'Airbag' => 'Airbag',
            'ABS' => 'ABS (Anti-lock Braking)',
            'Sensor Parkir' => 'Sensor Parkir',
            'Kamera Mundur' => 'Kamera Mundur',
            'Cruise Control' => 'Cruise Control',
            'Keyless Entry' => 'Keyless Entry',
            'Helm 2' => 'Helm 2 (Motor)',
            'Jas Hujan' => 'Jas Hujan (Motor)',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Kendaraan')
                    ->description('Data dasar kendaraan yang akan ditampilkan ke pelanggan')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Kendaraan')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Toyota Avanza Veloz 2023'),
                        Forms\Components\Select::make('category')
                            ->label('Kategori')
                            ->required()
                            ->options(static::getCategoryOptions())
                            ->native(false),
                        Forms\Components\TextInput::make('brand')
                            ->label('Merek')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Toyota, Honda, Suzuki'),
                        Forms\Components\TextInput::make('year')
                            ->label('Tahun')
                            ->required()
                            ->numeric()
                            ->minValue(2010)
                            ->maxValue((int) date('Y') + 1),
                        Forms\Components\TextInput::make('plate_number')
                            ->label('Nomor Polisi')
                            ->required()
                            ->maxLength(20)
                            ->placeholder('Contoh: N 1234 AB')
                            ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('plate_number', strtoupper($state ?? ''))),
                    ])->columns(2),

                Forms\Components\Section::make('Status Ketersediaan')
                    ->description('Kendaraan yang tidak tersedia TIDAK akan ditawarkan oleh AI ke pelanggan')
                    ->schema([
                        Forms\Components\Toggle::make('is_available')
                            ->label('Tersedia untuk Disewa')
                            ->onColor('success')
                            ->offColor('danger')
                            ->onIcon('heroicon-m-check-circle')
                            ->offIcon('heroicon-m-x-circle')
                            ->inline(false)
                            ->default(true)
                            ->helperText('Nonaktifkan jika kendaraan sedang disewa, servis, atau tidak tersedia'),
                        Forms\Components\TextInput::make('stock_total')
                            ->label('Total Unit')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->helperText('Jumlah unit yang tersedia di armada'),
                    ])->columns(2),

                Forms\Components\Section::make('Foto Kendaraan')
                    ->schema([
                        Forms\Components\FileUpload::make('photo_url')
                            ->label('Upload Foto')
                            ->image()
                            ->imageEditor()
                            ->directory('vehicles')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->helperText('Format: JPG, PNG. Maksimal 5MB. Rasio landscape lebih baik.')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Fasilitas')
                    ->description('Pilih fasilitas yang tersedia pada kendaraan ini')
                    ->schema([
                        Forms\Components\CheckboxList::make('facilities')
                            ->label('')
                            ->options(static::getFacilityOptions())
                            ->columns(3)
                            ->bulkToggleable()
                            ->gridDirection('row'),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('photo_url')
                    ->label('Foto')
                    ->square()
                    ->defaultImageUrl(fn (Vehicle $record): string => 'https://ui-avatars.com/api/?name=' . urlencode($record->name) . '&background=f97316&color=fff&size=100'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Kendaraan')
                    ->searchable()
                    ->sortable()
                    ->weight('font-semibold')
                    ->description(fn (Vehicle $record): string => $record->brand . ' ' . $record->year),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'mpv' => 'info',
                        'suv' => 'warning',
                        'hiace' => 'success',
                        'hatchback' => 'gray',
                        'sedan' => 'info',
                        'motorcycle' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => static::getCategoryOptions()[$state] ?? $state),
                Tables\Columns\TextColumn::make('starting_price')
                    ->label('Harga Mulai')
                    ->money('IDR')
                    ->getStateUsing(function (Vehicle $record): ?float {
                        $min = $record->prices()->min('price');

                        return $min !== null ? (float) $min : null;
                    })
                    ->placeholder('Belum ada harga'),
                Tables\Columns\TextColumn::make('plate_number')
                    ->label('Plat Nomor')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('stock_total')
                    ->label('Stok')
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => $state > 2 ? 'success' : ($state > 0 ? 'warning' : 'danger')),
                Tables\Columns\TextColumn::make('is_available')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn (Vehicle $record): string => $record->is_available ? 'Tersedia' : 'Disewa')
                    ->color(fn (Vehicle $record): string => $record->is_available ? 'success' : 'danger')
                    ->icon(fn (Vehicle $record): string => $record->is_available ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(static::getCategoryOptions()),
                Tables\Filters\TernaryFilter::make('is_available')
                    ->label('Status')
                    ->placeholder('Semua')
                    ->trueLabel('Tersedia')
                    ->falseLabel('Tidak Tersedia'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('toggle_availability')
                    ->label(fn (Vehicle $record): string => $record->is_available ? 'Set Disewa' : 'Set Tersedia')
                    ->icon(fn (Vehicle $record): string => $record->is_available ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                    ->color(fn (Vehicle $record): string => $record->is_available ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->action(fn (Vehicle $record) => $record->update(['is_available' => ! $record->is_available])),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}
