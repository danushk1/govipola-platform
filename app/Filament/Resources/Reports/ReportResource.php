<?php

namespace App\Filament\Resources\Reports;

use App\Filament\Resources\Reports\Pages\ManageReports;
use App\Models\BannedIdentifier;
use App\Models\Report;
use App\Services\AuditLogger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function getNavigationGroup(): ?string
    {
        return 'Platform Management';
    }

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->sortable(),
                TextColumn::make('farmer.name')
                    ->label('Reporting Farmer')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('buyer.name')
                    ->label('Reported Buyer')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('buyer.phone')
                    ->label('Buyer Phone')
                    ->copyable()
                    ->fontFamily('mono'),
                TextColumn::make('reason')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Report::STATUS_CONFIRMED_BAN => 'danger',
                        Report::STATUS_PENDING => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('details')
                    ->limit(50)
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('confirmBan')
                    ->label('Confirm & Ban')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->requiresConfirmation()
                    ->modalHeading('Confirm Buyer Ban')
                    ->modalDescription('This will mark the report as confirmed and immediately ban the buyer from the platform.')
                    ->action(function (Report $record): void {
                        $record->status = Report::STATUS_CONFIRMED_BAN;
                        $record->decided_at = now();
                        $record->moderator_id = auth()->id();
                        $record->save();

                        $buyer = $record->buyer;
                        if ($buyer) {
                            $buyer->is_banned = true;
                            $buyer->banned_at = now();
                            $buyer->banned_reason = 'Confirmed fraudulent or non-compliant buyer report #' . $record->id;
                            $buyer->save();

                            BannedIdentifier::create([
                                'type' => 'phone',
                                'hash' => BannedIdentifier::hashValue($buyer->phone),
                                'reason' => 'Report #' . $record->id . ' confirmed ban',
                            ]);
                        }

                        AuditLogger::log(
                            action: 'report.confirmed_ban',
                            subject: $record,
                            oldValues: ['status' => Report::STATUS_PENDING],
                            newValues: ['status' => Report::STATUS_CONFIRMED_BAN],
                            actor: auth()->user()
                        );

                        Notification::make()
                            ->title('Report confirmed and buyer banned')
                            ->success()
                            ->send();
                    })
                    ->hidden(fn (Report $record): bool => $record->status !== Report::STATUS_PENDING),

                Action::make('dismiss')
                    ->label('Dismiss')
                    ->color('gray')
                    ->icon(Heroicon::OutlinedCheck)
                    ->requiresConfirmation()
                    ->action(function (Report $record): void {
                        $record->status = Report::STATUS_DISMISSED;
                        $record->decided_at = now();
                        $record->moderator_id = auth()->id();
                        $record->save();

                        AuditLogger::log(
                            action: 'report.dismissed',
                            subject: $record,
                            oldValues: ['status' => Report::STATUS_PENDING],
                            newValues: ['status' => Report::STATUS_DISMISSED],
                            actor: auth()->user()
                        );

                        Notification::make()
                            ->title('Report dismissed')
                            ->success()
                            ->send();
                    })
                    ->hidden(fn (Report $record): bool => $record->status !== Report::STATUS_PENDING),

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
            'index' => ManageReports::route('/'),
        ];
    }
}
