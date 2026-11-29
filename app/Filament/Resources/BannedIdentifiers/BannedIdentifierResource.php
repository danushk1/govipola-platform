<?php

namespace App\Filament\Resources\BannedIdentifiers;

use App\Filament\Resources\BannedIdentifiers\Pages\ManageBannedIdentifiers;
use App\Models\BannedIdentifier;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BannedIdentifierResource extends Resource
{
    protected static ?string $model = BannedIdentifier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    public static function getNavigationGroup(): ?string
    {
        return 'User Management';
    }

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options([
                        'phone' => 'Phone (+94...)',
                        'nic' => 'NIC Number',
                        'ip' => 'IP Address',
                    ])
                    ->required(),
                TextInput::make('value')
                    ->required()
                    ->label('Identifier Value (will be SHA-256 hashed)')
                    ->placeholder('e.g. +94771234567 or 198512345678')
                    ->dehydrateStateUsing(fn (string $state): string => BannedIdentifier::hashValue($state)),
                TextInput::make('reason')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Reason for ban'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->color('danger')
                    ->sortable(),
                TextColumn::make('hash')
                    ->fontFamily('mono')
                    ->copyable()
                    ->limit(24)
                    ->searchable(),
                TextColumn::make('reason')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                DeleteAction::make()->label('Unban'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBannedIdentifiers::route('/'),
        ];
    }
}
