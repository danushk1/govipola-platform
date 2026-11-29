<?php

namespace App\Console\Commands;

use App\Services\ListingPromotionService;
use Illuminate\Console\Command;

class CleanupPromotions extends Command
{
    protected $signature = 'promotions:cleanup';

    protected $description = 'Cleanup expired listing boosts, featured flags, and urgent badges.';

    public function handle(ListingPromotionService $promotionService): int
    {
        $this->info('Cleaning up expired promotions (Boosts, Featured, Urgent)...');

        $result = $promotionService->cleanupPromotions();

        $this->info("Promotion cleanup complete: {$result['boosts_cleared']} boosts cleared, {$result['featured_cleared']} featured badges removed, {$result['urgent_cleared']} urgent badges cleared.");

        return Command::SUCCESS;
    }
}
