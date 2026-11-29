<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\BannedIdentifier;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PointsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getNavigationGroup(): ?string
    {
        return 'User Management';
    }

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->required()
                    ->maxLength(20),
                TextInput::make('district')
                    ->maxLength(60),
                TextInput::make('city')
                    ->maxLength(100),
                TextInput::make('shop_slug')
                    ->maxLength(80),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('phone')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono'),
                TextColumn::make('role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        User::ROLE_SUPER_ADMIN => 'danger',
                        User::ROLE_FINANCE => 'primary',
                        User::ROLE_MODERATOR => 'warning',
                        User::ROLE_FARMER => 'success',
                        default => 'info',
                    }),
                TextColumn::make('points_balance')
                    ->numeric()
                    ->sortable()
                    ->label('Points')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('extra_listing_slots')
                    ->numeric()
                    ->label('Extra Slots'),
                TextColumn::make('complaint_strikes')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 3 => 'danger',
                        $state > 0 => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('is_banned')
                    ->badge()
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Banned' : 'Active')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                IconColumn::make('is_verified')
                    ->boolean()
                    ->label('Verified')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('toggle_verified')
                    ->label(fn (User $record) => $record->is_verified ? 'Unverify' : 'Verify Farmer')
                    ->color(fn (User $record) => $record->is_verified ? 'warning' : 'success')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->visible(fn (User $record) => $record->isFarmer())
                    ->action(function (User $record): void {
                        $record->is_verified = !$record->is_verified;
                        $record->save();

                        AuditLogger::log(
                            action: $record->is_verified ? 'user.farmer_verified' : 'user.farmer_unverified',
                            subject: $record,
                            oldValues: null,
                            newValues: ['is_verified' => $record->is_verified],
                            actor: auth()->user()
                        );

                        Notification::make()
                            ->title($record->is_verified ? 'ගොවි ගිණුම සත්‍යාපනය කරන ලදී' : 'ගොවි සත්‍යාපනය ඉවත් කරන ලදී')
                            ->success()
                            ->send();
                    }),
                Action::make('ban')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->requiresConfirmation()
                    ->modalHeading('Ban User Account')
                    ->modalDescription('Banning this user will immediately revoke login access, block OTP generation, and add their phone to banned identifiers.')
                    ->schema([
                        TextInput::make('reason')
                            ->required()
                            ->label('Ban Reason')
                            ->placeholder('e.g. Fraudulent activities, abusive behavior'),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->is_banned = true;
                        $record->banned_at = now();
                        $record->banned_reason = $data['reason'];
                        $record->save();

                        BannedIdentifier::create([
                            'type' => 'phone',
                            'hash' => BannedIdentifier::hashValue($record->phone),
                            'reason' => $data['reason'],
                        ]);

                        if ($record->nic_hash) {
                            BannedIdentifier::create([
                                'type' => 'nic',
                                'hash' => $record->nic_hash,
                                'reason' => $data['reason'],
                            ]);
                        }

                        AuditLogger::log(
                            action: 'user.banned',
                            subject: $record,
                            oldValues: ['is_banned' => false],
                            newValues: ['is_banned' => true, 'reason' => $data['reason']],
                            actor: auth()->user()
                        );

                        Notification::make()
                            ->title('User account banned successfully')
                            ->success()
                            ->send();
                    })
                    ->hidden(fn (User $record): bool => (bool) $record->is_banned),

                Action::make('unban')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->modalHeading('Unban User Account')
                    ->action(function (User $record): void {
                        $record->is_banned = false;
                        $record->banned_at = null;
                        $record->banned_reason = null;
                        $record->save();

                        AuditLogger::log(
                            action: 'user.unbanned',
                            subject: $record,
                            oldValues: ['is_banned' => true],
                            newValues: ['is_banned' => false],
                            actor: auth()->user()
                        );

                        Notification::make()
                            ->title('User account unbanned successfully')
                            ->success()
                            ->send();
                    })
                    ->hidden(fn (User $record): bool => ! (bool) $record->is_banned),

                Action::make('adjustPoints')
                    ->label('Adjust Points')
                    ->color('warning')
                    ->icon(Heroicon::OutlinedCurrencyDollar)
                    ->schema([
                        TextInput::make('delta')
                            ->numeric()
                            ->required()
                            ->label('Points Delta (Positive to add, Negative to subtract)')
                            ->placeholder('e.g. 50 or -20'),
                        TextInput::make('reason')
                            ->required()
                            ->label('Reason for adjustment'),
                    ])
                    ->action(function (User $record, array $data): void {
                        app(PointsService::class)->adminAdjustPoints(
                            $record,
                            (int) $data['delta'],
                            $data['reason'],
                            auth()->user()
                        );

                        Notification::make()
                            ->title('Points balance adjusted successfully')
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ManageUsers::route('/'),
        ];
    }
}
