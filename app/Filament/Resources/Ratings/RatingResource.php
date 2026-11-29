<?php

namespace App\Filament\Resources\Ratings;

use App\Filament\Resources\Ratings\Pages\ManageRatings;
use App\Models\Rating;
use App\Services\AuditLogger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RatingResource extends Resource
{
    protected static ?string $model = Rating::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function getNavigationGroup(): ?string
    {
        return 'Marketplace Management';
    }

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false; // Submitted via bidding lifecycle only
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('rater.name')
                    ->label('Rater (ගැණුම්කරු/ගොවි)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ratee.name')
                    ->label('Ratee (අදාළ පාර්ශවය)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('score')
                    ->label('Score (තරු)')
                    ->formatStateUsing(fn (int $state) => str_repeat('★', $state) . str_repeat('☆', 5 - $state) . " ({$state}/5)")
                    ->weight('bold')
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('comment')
                    ->label('Review Text')
                    ->limit(50)
                    ->tooltip(fn (Rating $record) => $record->comment),
                IconColumn::make('is_approved')
                    ->label('Approved')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('අනුමත කරන්න (Approve)')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (Rating $record) => !$record->is_approved)
                    ->action(function (Rating $record) {
                        $record->is_approved = true;
                        $record->save();

                        app(AuditLogger::class)->log(
                            action: 'rating.approved',
                            actor: auth()->user(),
                            subject: $record
                        );

                        Notification::make()
                            ->title('සමාලෝචනය අනුමත කරන ලදී')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('සඟවන්න (Reject/Hide)')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->visible(fn (Rating $record) => $record->is_approved)
                    ->action(function (Rating $record) {
                        $record->is_approved = false;
                        $record->save();

                        app(AuditLogger::class)->log(
                            action: 'rating.rejected',
                            actor: auth()->user(),
                            subject: $record
                        );

                        Notification::make()
                            ->title('සමාලෝචනය සඟවන ලදී')
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRatings::route('/'),
        ];
    }
}
