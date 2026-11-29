<?php

namespace App\Console\Commands;

use App\Services\ListingPromotionService;
use Illuminate\Console\Command;

class ExpireListingDeadlines extends Command
{
    protected $signature = 'listings:expire-deadlines';

    protected $description = 'Automatically expire open listings past their deadline ends_at and notify losing bidders without price leak.';

    public function handle(ListingPromotionService $promotionService): int
    {
        $this->info('Checking for open listings past their bidding deadline...');

        $expired = $promotionService->expireDeadlines();

        $this->info("Successfully expired {$expired} listings past their deadline.");

        return Command::SUCCESS;
    }
}
