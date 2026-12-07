<?php

namespace App\Filament\Resources\Listings;

use App\Filament\Resources\Listings\Pages\ManageListings;
use App\Models\Listing;
use App\Services\BiddingService;
use App\Services\BumpService;
use App\Services\ListingRankingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ListingResource extends Resource
{
    protected static ?string $model = Listing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function getNavigationGroup(): ?string
    {
        return 'Marketplace Management';
    }

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('crop_name')
                    ->required()
                    ->maxLength(100),
                TextInput::make('district')
                    ->required()
                    ->maxLength(60),
                TextInput::make('city')
                    ->required()
                    ->maxLength(100),
                Select::make('quality_grade')
                    ->options([
                        'A' => 'Grade A (Supermarket/Export)',
                        'B' => 'Grade B (Standard Market)',
                        'C' => 'Grade C (Processing/Bulk)',
                    ])
                    ->required(),
                TextInput::make('total_quantity_kg')
                    ->numeric()
                    ->required(),
                TextInput::make('available_quantity_kg')
                    ->numeric()
                    ->required(),
                Select::make('selling_mode')
                    ->options([
                        'full_only' => 'Full Lot Only',
                        'partial_allowed' => 'Partial Allowed',
                    ])
                    ->required(),
                Select::make('status')
                    ->options([
                        'open' => 'Open (Active)',
                        'completed' => 'Completed (Sold)',
                        'closed' => 'Closed',
                        'expired' => 'Expired / Ended',
                        'removed' => 'Removed',
                    ])
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label('Ends At (Expiry)'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('crop_name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->label('Crop'),
                TextColumn::make('farmer.name')
                    ->searchable()
                    ->sortable()
                    ->label('Farmer'),
                TextColumn::make('district')
                    ->sortable(),
                TextColumn::make('city'),
                TextColumn::make('selling_mode')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'full_only' ? 'Full Lot' : 'Partial')
                    ->color(fn (string $state): string => $state === 'full_only' ? 'purple' : 'info'),
                TextColumn::make('available_quantity_kg')
                    ->numeric()
                    ->label('Available (kg)')
                    ->sortable(),
                TextColumn::make('total_quantity_kg')
                    ->numeric()
                    ->label('Total (kg)')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quality_grade')
                    ->badge()
                    ->label('Grade')
                    ->color(fn (string $state): string => match ($state) {
                        'A' => 'success',
                        'B' => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(function (string $state, Listing $record): string {
                        if ($state === 'open' && $record->ends_at && $record->ends_at->isPast()) {
                            return 'Ended (Expired)';
                        }
                        if ($state === 'open' && $record->vertical !== 'vehicles' && (float) $record->available_quantity_kg <= 0) {
                            return 'Sold Out';
                        }

                        return match ($state) {
                            'open' => 'Active',
                            'completed' => 'Sold',
                            'closed' => 'Closed',
                            'expired' => 'Ended',
                            default => ucfirst($state),
                        };
                    })
                    ->color(function (string $state, Listing $record): string {
                        if ($state === 'open' && (($record->ends_at && $record->ends_at->isPast()) || ($record->vertical !== 'vehicles' && (float) $record->available_quantity_kg <= 0))) {
                            return 'gray';
                        }

                        return match ($state) {
                            'open' => 'success',
                            'completed' => 'info',
                            'expired', 'closed' => 'gray',
                            default => 'danger',
                        };
                    }),
                TextColumn::make('ends_at')
                    ->dateTime('M d, Y H:i')
                    ->label('Ends At')
                    ->sortable(),
                TextColumn::make('bids_count')
                    ->numeric()
                    ->label('Bids')
                    ->badge()
                    ->color('warning'),
                IconColumn::make('is_featured')
                    ->boolean()
                    ->label('Featured'),
                TextColumn::make('boost_ends_at')
                    ->dateTime('M d, H:i')
                    ->label('Boost Until')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rank_at')
                    ->dateTime('M d, H:i')
                    ->label('Rank At')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bump_count')
                    ->numeric()
                    ->label('Bumps')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('resetFreeBumpCooldown')
                    ->label('Reset Cooldown')
                    ->color('warning')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->form([
                        Textarea::make('reason')
                            ->label('Reason for Cooldown Reset')
                            ->required()
                            ->minLength(3)
                            ->maxLength(500),
                    ])
                    ->action(function (Listing $record, array $data): void {
                        app(BumpService::class)->adminResetCooldown(
                            $record,
                            auth()->user(),
                            $data['reason'],
                            request()->ip() ?? '127.0.0.1',
                            'AdminPanel'
                        );

                        Notification::make()
                            ->title('Free-bump cooldown reset successfully')
                            ->success()
                            ->send();
                    })
                    ->hidden(fn (Listing $record): bool => $record->last_free_bump_at === null),

                Action::make('forceClose')
                    ->label('Force Close')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->requiresConfirmation()
                    ->modalHeading('Force Close Listing')
                    ->modalDescription('This will end the listing, mark all active bids as lost, and notify losing bidders without leaking the winning price.')
                    ->action(function (Listing $record): void {
                        app(BiddingService::class)->closeListing(
                            $record,
                            $record->farmer,
                            request()->ip() ?? '127.0.0.1',
                            'AdminPanel'
                        );

                        Notification::make()
                            ->title('Listing force-closed successfully')
                            ->success()
                            ->send();
                    })
                    ->hidden(fn (Listing $record): bool => ! $record->isOpen()),

                EditAction::make()
                    ->after(fn () => ListingRankingService::bumpCacheVersion()),
                DeleteAction::make()
                    ->after(fn () => ListingRankingService::bumpCacheVersion()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn () => ListingRankingService::bumpCacheVersion()),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageListings::route('/'),
        ];
    }
}
