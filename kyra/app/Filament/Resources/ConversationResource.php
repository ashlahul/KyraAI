<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ConversationResource\Pages;
use App\Filament\Resources\ConversationResource\RelationManagers;
use App\Models\Conversation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ConversationResource extends Resource
{
    protected static ?string $model = Conversation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationGroup = 'Inbox';

    protected static ?string $navigationLabel = 'Percakapan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Percakapan';

    protected static ?string $pluralModelLabel = 'Percakapan';

    public static function getNavigationBadge(): ?string
    {
        $count = Conversation::where('status', 'active')->count();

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
                Forms\Components\Section::make('Informasi Pelanggan')
                    ->schema([
                        Forms\Components\TextInput::make('customer_phone')
                            ->label('Nomor Telepon')
                            ->required()
                            ->maxLength(20)
                            ->disabled(fn (?Conversation $record): bool => $record !== null),
                        Forms\Components\TextInput::make('customer_name')
                            ->label('Nama Pelanggan')
                            ->maxLength(255),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->required()
                            ->options([
                                'active' => 'Aktif',
                                'closed' => 'Ditutup',
                                'handover' => 'Handover ke Admin',
                            ])
                            ->native(false)
                            ->default('active'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('customer_phone')
                    ->label('Nomor WA')
                    ->searchable()
                    ->sortable()
                    ->icon('heroicon-o-phone'),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Belum diketahui'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'closed' => 'gray',
                        'handover' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktif',
                        'closed' => 'Ditutup',
                        'handover' => 'Handover',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('last_message_at')
                    ->label('Pesan Terakhir')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->since()
                    ->placeholder('Belum ada pesan'),
                Tables\Columns\TextColumn::make('messages_count')
                    ->label('Total Pesan')
                    ->counts('messages')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('last_message_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'closed' => 'Ditutup',
                        'handover' => 'Handover',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\MessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConversations::route('/'),
            'create' => Pages\CreateConversation::route('/create'),
            'view' => Pages\ViewConversation::route('/{record}'),
            'edit' => Pages\EditConversation::route('/{record}/edit'),
        ];
    }
}
