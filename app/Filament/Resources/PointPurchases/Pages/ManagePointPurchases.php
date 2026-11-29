<?php

namespace App\Filament\Resources\PointPurchases\Pages;

use App\Filament\Resources\PointPurchases\PointPurchaseResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Artisan;

class ManagePointPurchases extends ManageRecords
{
    protected static string $resource = PointPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('purge_old_receipts')
                ->label('Purge Approved Receipts (7d+)')
                ->icon('heroicon-m-trash')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Permanently delete bank slip PDFs and images that were approved or rejected more than 7 days ago.')
                ->action(function (): void {
                    Artisan::call('receipts:purge-old');
                    Notification::make()
                        ->title('Receipt Cleanup Complete')
                        ->body(trim(Artisan::output()) ?: 'Expired receipt files purged.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
