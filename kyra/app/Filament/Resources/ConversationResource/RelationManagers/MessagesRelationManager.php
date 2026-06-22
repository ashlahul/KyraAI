<?php

declare(strict_types=1);

namespace App\Filament\Resources\ConversationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Riwayat Pesan';

    protected static ?string $modelLabel = 'Pesan';

    protected static ?string $pluralModelLabel = 'Pesan';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('sender')
                    ->label('Pengirim')
                    ->required()
                    ->options([
                        'customer' => 'Pelanggan',
                        'ai' => 'AI Bot',
                        'admin' => 'Admin',
                    ])
                    ->native(false)
                    ->default('admin'),
                Forms\Components\Textarea::make('content')
                    ->label('Isi Pesan')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\Select::make('message_type')
                    ->label('Tipe')
                    ->options([
                        'text' => 'Teks',
                        'image' => 'Gambar',
                        'document' => 'Dokumen',
                    ])
                    ->native(false)
                    ->default('text'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('content')
            ->defaultSort('created_at', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('sender')
                    ->label('Pengirim')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'customer' => 'info',
                        'ai' => 'warning',
                        'admin' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'customer' => 'Pelanggan',
                        'ai' => 'AI Bot',
                        'admin' => 'Admin',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('content')
                    ->label('Isi Pesan')
                    ->searchable()
                    ->wrap()
                    ->limit(100),
                Tables\Columns\TextColumn::make('message_type')
                    ->label('Tipe')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
