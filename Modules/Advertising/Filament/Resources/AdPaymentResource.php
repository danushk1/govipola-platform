<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdPayments;
use Modules\Advertising\Models\AdPayment;
use Modules\Advertising\Services\AdPaymentService;
use Modules\Advertising\Support\AdFeature;

class AdPaymentResource extends Resource
{
    protected static ?string $model = AdPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return 'Ad Payments & Slips';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Advertising';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! AdFeature::isEnabled() || ! \Illuminate\Support\Facades\Schema::hasTable('ad_payments')) {
            return null;
        }

        $pending = AdPayment::where('status', AdPayment::STATUS_PAYMENT_REVIEW)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function canViewAny(): bool
    {
        return AdFeature::isEnabled() && (
            AdFeature::userHasPermission(auth()->user(), 'ads.manage')
            || AdFeature::userHasPermission(auth()->user(), 'ads.finance')
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('reference')->disabled(),
            TextInput::make('method')->disabled(),
            TextInput::make('amount_rs')->disabled(),
            TextInput::make('status')->disabled(),
            Textarea::make('rejection_reason')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->searchable(),
                TextColumn::make('advertiser.business_name')->label('Advertiser')->searchable(),
                TextColumn::make('invoice.invoice_number')->label('Invoice'),
                TextColumn::make('method')->badge(),
                TextColumn::make('amount_rs')->money('LKR')->label('Amount'),
                TextColumn::make('status')->badge(),
                TextColumn::make('slip_path')
                    ->label('Slip')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'View Slip' : '—')
                    ->url(fn (AdPayment $record): ?string => $record->slipUrl(), true),
                TextColumn::make('created_at')->dateTime('Y-m-d H:i'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'payment_review' => 'Payment Review (Slip)',
                    'pending_payment' => 'Pending Payment',
                    'paid' => 'Paid',
                    'rejected' => 'Rejected',
                    'refunded' => 'Refunded',
                ]),
            ])
            ->recordActions([
                Action::make('approveSlip')
                    ->label('Approve & Mark Paid')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->requiresConfirmation()
                    ->visible(fn (AdPayment $record): bool => in_array($record->status, [AdPayment::STATUS_PAYMENT_REVIEW, AdPayment::STATUS_PENDING_PAYMENT], true))
                    ->action(function (AdPayment $record): void {
                        app(AdPaymentService::class)->approveBankSlip(
                            $record,
                            auth()->user(),
                            request()->ip() ?? '127.0.0.1',
                            'AdminPanel'
                        );
                        Notification::make()->title('Payment verified and marked Paid')->success()->send();
                    }),

                Action::make('rejectSlip')
                    ->label('Reject')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->form([
                        Textarea::make('reason')->label('Rejection Reason')->required()->minLength(3),
                    ])
                    ->visible(fn (AdPayment $record): bool => in_array($record->status, [AdPayment::STATUS_PAYMENT_REVIEW, AdPayment::STATUS_PENDING_PAYMENT], true))
                    ->action(function (AdPayment $record, array $data): void {
                        app(AdPaymentService::class)->rejectPayment(
                            $record,
                            auth()->user(),
                            $data['reason'],
                            request()->ip() ?? '127.0.0.1',
                            'AdminPanel'
                        );
                        Notification::make()->title('Payment rejected')->warning()->send();
                    }),

                Action::make('refund')
                    ->label('Refund / Credit Note')
                    ->color('warning')
                    ->form([
                        Textarea::make('reason')->label('Refund / Credit Note Reason')->required()->minLength(3),
                    ])
                    ->visible(fn (AdPayment $record): bool => $record->status === AdPayment::STATUS_PAID)
                    ->action(function (AdPayment $record, array $data): void {
                        app(AdPaymentService::class)->refundPayment(
                            $record,
                            auth()->user(),
                            $data['reason'],
                            request()->ip() ?? '127.0.0.1',
                            'AdminPanel'
                        );
                        Notification::make()->title('Payment refunded & campaign paused')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdPayments::route('/'),
        ];
    }
}
