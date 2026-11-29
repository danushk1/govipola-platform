<?php

namespace Modules\Advertising\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Advertising\Filament\Resources\Pages\ManageAdCampaigns;
use Modules\Advertising\Models\AdCampaign;
use Modules\Advertising\Services\AdModerationService;
use Modules\Advertising\Support\AdFeature;

class AdCampaignResource extends Resource
{
    protected static ?string $model = AdCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return 'Ad Campaigns & Moderation';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Advertising';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! AdFeature::isEnabled() || ! \Illuminate\Support\Facades\Schema::hasTable('ad_campaigns')) {
            return null;
        }

        $pending = AdCampaign::where('moderation_status', AdCampaign::MOD_PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function canViewAny(): bool
    {
        return AdFeature::isEnabled() && (
            AdFeature::userHasPermission(auth()->user(), 'ads.manage')
            || AdFeature::userHasPermission(auth()->user(), 'ads.moderate')
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('category')->required()->maxLength(60),
            TextInput::make('category_registration_no')->maxLength(100),
            Select::make('status')->options([
                'draft' => 'Draft',
                'pending_payment' => 'Pending Payment',
                'pending_review' => 'Pending Review',
                'approved' => 'Approved',
                'active' => 'Active',
                'paused' => 'Paused',
                'rejected' => 'Rejected',
                'completed' => 'Completed',
            ])->required(),
            Select::make('moderation_status')->options([
                'pending_review' => 'Pending Review',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
            ])->required(),
            TextInput::make('weight')->numeric()->default(1)->required(),
            TextInput::make('frequency_cap_per_session')->numeric()->default(3)->required(),
            DateTimePicker::make('starts_at')->required(),
            DateTimePicker::make('ends_at')->required(),
            Textarea::make('rejection_reason')->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('Campaign ID')->searchable(),
                TextColumn::make('advertiser.business_name')->label('Advertiser')->searchable(),
                TextColumn::make('category')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('moderation_status')->label('Moderation')->badge(),
                TextColumn::make('net_amount_rs')->money('LKR')->label('Amount'),
                TextColumn::make('starts_at')->dateTime('Y-m-d'),
                TextColumn::make('ends_at')->dateTime('Y-m-d'),
            ])
            ->filters([
                SelectFilter::make('moderation_status')->options([
                    'pending_review' => 'Pending Review',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ]),
                SelectFilter::make('status')->options([
                    'active' => 'Active',
                    'pending_review' => 'Pending Review',
                    'pending_payment' => 'Pending Payment',
                    'paused' => 'Paused',
                    'rejected' => 'Rejected',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->visible(fn (AdCampaign $record): bool => $record->moderation_status !== AdCampaign::MOD_APPROVED)
                    ->action(function (AdCampaign $record): void {
                        app(AdModerationService::class)->approveCampaign($record, auth()->user());
                        Notification::make()->title('Campaign approved')->success()->send();
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->form([
                        Textarea::make('reason')
                            ->label('Rejection Reason (shown to advertiser)')
                            ->required()
                            ->minLength(3)
                            ->maxLength(500),
                    ])
                    ->visible(fn (AdCampaign $record): bool => $record->moderation_status !== AdCampaign::MOD_REJECTED)
                    ->action(function (AdCampaign $record, array $data): void {
                        app(AdModerationService::class)->rejectCampaign($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Campaign rejected')->warning()->send();
                    }),

                Action::make('pause')
                    ->label('Pause')
                    ->color('warning')
                    ->visible(fn (AdCampaign $record): bool => $record->status === AdCampaign::STATUS_ACTIVE)
                    ->action(function (AdCampaign $record): void {
                        app(AdModerationService::class)->pauseCampaign($record, auth()->user());
                        Notification::make()->title('Campaign paused')->success()->send();
                    }),

                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAdCampaigns::route('/'),
        ];
    }
}
