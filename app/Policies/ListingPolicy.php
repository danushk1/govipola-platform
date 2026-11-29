<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Listing $listing): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isFarmer() && ! $user->is_banned;
    }

    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id && ! $user->is_banned;
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id;
    }

    public function viewUnmaskedBids(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id;
    }

    public function acceptBids(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id && $listing->isOpen() && ! $user->is_banned;
    }

    public function reportBuyer(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id && ! $user->is_banned;
    }

    public function close(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id && $listing->isOpen();
    }

    public function bump(User $user, Listing $listing): bool
    {
        return $user->id === $listing->farmer_id;
    }
}
