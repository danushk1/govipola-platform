<?php

namespace App\Policies;

use App\Models\Bid;
use App\Models\User;

class BidPolicy
{
    public function view(User $user, Bid $bid): bool
    {
        if ($user->id === $bid->buyer_id) {
            return true;
        }

        return $user->id === $bid->listing->farmer_id;
    }

    public function accept(User $user, Bid $bid): bool
    {
        return $user->id === $bid->listing->farmer_id
            && $bid->status === 'active'
            && $bid->listing->isOpen();
    }

    public function report(User $user, Bid $bid): bool
    {
        return $user->id === $bid->listing->farmer_id
            && in_array($bid->status, ['active', 'won'], true);
    }
}
