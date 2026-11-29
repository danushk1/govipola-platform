<?php

namespace App\Filament\Resources\PointPurchases;

use App\Filament\Resources\PointPurchases\Pages\ManagePointPurchases;
use App\Models\PointPurchase;
use App\Services\PointsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PointPurchaseResource extends Resource
{
    protected static ?string $model = PointPurchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return 'Bank Slips & Purchases';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Points & Finance';
    }

    protected static ?int $navigationSort = 0;

    public static function getNavigationBadge(): ?string
    {
        $pending = PointPurchase::where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
            ->where('status', PointPurchase::STATUS_PENDING)
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->isFinance());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (PointPurchase $record) => $record->user?->phone)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gateway')
                    ->label('Method')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === PointPurchase::GATEWAY_BANK_SLIP ? 'Bank Slip' : 'Online Gateway')
                    ->color(fn (string $state) => $state === PointPurchase::GATEWAY_BANK_SLIP ? 'info' : 'primary'),
                TextColumn::make('points')
                    ->label('Points')
                    ->formatStateUsing(fn (int $state) => "+{$state} pts")
                    ->weight('bold'),
                TextColumn::make('amount_rs')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => 'Rs. ' . number_format((float) $state, 2))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PointPurchase::STATUS_PAID => 'success',
                        PointPurchase::STATUS_PENDING => 'warning',
                        PointPurchase::STATUS_REJECTED, PointPurchase::STATUS_FAILED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('slip_path')
                    ->label('Receipt File')
                    ->formatStateUsing(function ($state, PointPurchase $record) {
                        if ($record->gateway !== PointPurchase::GATEWAY_BANK_SLIP) {
                            return '— Online —';
                        }
                        if (empty($state)) {
                            return 'Purged (7d+)';
                        }
                        return $record->isPdfSlip() ? 'PDF Receipt' : 'Image Receipt';
                    })
                    ->badge()
                    ->color(fn ($state, PointPurchase $record) => empty($state) ? 'gray' : ($record->isPdfSlip() ? 'info' : 'success')),
                TextColumn::make('approved_at')
                    ->label('Reviewed At')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('Pending'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        PointPurchase::STATUS_PENDING => 'Pending Approval',
                        PointPurchase::STATUS_PAID => 'Approved / Paid',
                        PointPurchase::STATUS_REJECTED => 'Rejected',
                        PointPurchase::STATUS_FAILED => 'Failed',
                    ]),
                SelectFilter::make('gateway')
                    ->options([
                        PointPurchase::GATEWAY_BANK_SLIP => 'Bank Slip',
                        PointPurchase::GATEWAY_PAYHERE => 'Online Gateway',
                    ]),
            ])
            ->recordActions([
                Action::make('view_slip')
                    ->label('View Receipt')
                    ->icon('heroicon-m-eye')
                    ->color('info')
                    ->visible(fn (PointPurchase $record) => $record->gateway === PointPurchase::GATEWAY_BANK_SLIP)
                    ->modalHeading('Bank Deposit Receipt Inspection')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (PointPurchase $record) => view('filament.modals.bank-slip-preview', [
                        'record' => $record,
                    ])),

                Action::make('approve_slip')
                    ->label('Approve')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Bank Slip & Credit Points')
                    ->modalDescription(fn (PointPurchase $record) => "Confirm bank deposit of Rs. " . number_format((float) $record->amount_rs, 2) . " and credit +{$record->points} Points to {$record->user?->name}? Note: Receipt file is auto-purged 7 days after approval.")
                    ->form([
                        Textarea::make('notes')
                            ->label('Verification Note (Optional)')
                            ->placeholder('e.g. Verified against BOC statement ref #...'),
                    ])
                    ->visible(fn (PointPurchase $record) => $record->gateway === PointPurchase::GATEWAY_BANK_SLIP && $record->status === PointPurchase::STATUS_PENDING)
                    ->action(function (PointPurchase $record, array $data): void {
                        app(PointsService::class)->approveBankSlipPurchase(
                            $record->id,
                            auth()->user(),
                            $data['notes'] ?? null
                        );

                        Notification::make()
                            ->title('Bank Slip Approved')
                            ->body("+{$record->points} Points credited to {$record->user?->name}.")
                            ->success()
                            ->send();
                    }),

                Action::make('reject_slip')
                    ->label('Reject')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->placeholder('e.g. Unreadable slip or amount mismatch'),
                    ])
                    ->visible(fn (PointPurchase $record) => $record->gateway === PointPurchase::GATEWAY_BANK_SLIP && $record->status === PointPurchase::STATUS_PENDING)
                    ->action(function (PointPurchase $record, array $data): void {
                        app(PointsService::class)->rejectBankSlipPurchase(
                            $record->id,
                            auth()->user(),
                            $data['reason']
                        );

                        Notification::make()
                            ->title('Bank Slip Rejected')
                            ->body('No points were credited. Receipt will be auto-purged after 7 days.')
                            ->warning()
                            ->send();
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePointPurchases::route('/'),
        ];
    }
}
