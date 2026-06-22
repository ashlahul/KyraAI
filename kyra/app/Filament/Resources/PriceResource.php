<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\PriceResource\Pages;
use App\Models\Price;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PriceResource extends Resource
{
    protected static ?string $model = Price::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'Manajemen Armada';

    protected static ?string $navigationLabel = 'Harga';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Harga';

    protected static ?string $pluralModelLabel = 'Harga';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('vehicle_id')
                            ->label('Kendaraan')
                            ->relationship('vehicle', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Forms\Components\Select::make('duration_type')
                            ->label('Durasi')
                            ->required()
                            ->options([
                                '12h' => '12 Jam',
                                '24h' => '24 Jam (1 Hari)',
                                'weekly' => 'Mingguan (7 Hari)',
                                'monthly' => 'Bulanan (30 Hari)',
                            ])
                            ->native(false),
                        Forms\Components\TextInput::make('price')
                            ->label('Harga (Rp)')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->suffix('.00'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vehicle.name')
                    ->label('Kendaraan')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('duration_type')
                    ->label('Durasi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        '12h' => '12 Jam',
                        '24h' => '24 Jam',
                        'weekly' => 'Mingguan',
                        'monthly' => 'Bulanan',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('price')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vehicle_id')
                    ->label('Kendaraan')
                    ->relationship('vehicle', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('duration_type')
                    ->label('Durasi')
                    ->options([
                        '12h' => '12 Jam',
                        '24h' => '24 Jam',
                        'weekly' => 'Mingguan',
                        'monthly' => 'Bulanan',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('vehicle.name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrices::route('/'),
            'create' => Pages\CreatePrice::route('/create'),
            'edit' => Pages\EditPrice::route('/{record}/edit'),
        ];
    }
}
