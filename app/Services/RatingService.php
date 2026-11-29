<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bid;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RatingService
{
    public function __construct(
        protected AuditLogger $auditLogger
    ) {}

    /**
     * Submit a rating for a won transaction.
     * Either party (farmer or buyer) can rate once per won bid.
     *
     * @throws InvalidArgumentException
     */
    public function submitRating(Bid $bid, User $rater, int $score, ?string $comment = null, ?string $ip = null): Rating
    {
        if ($score < 1 || $score > 5) {
            throw new InvalidArgumentException('Score must be between 1 and 5 stars.');
        }

        if ($bid->status !== Bid::STATUS_WON) {
            throw new InvalidArgumentException('Ratings can only be submitted for completed/won transactions.');
        }

        $listing = $bid->listing;
        if (!$listing) {
            throw new InvalidArgumentException('Associated harvest listing not found.');
        }

        // Determine roles: rater must be buyer or farmer
        $rateeId = null;
        if ($rater->id === $bid->buyer_id) {
            $rateeId = $listing->farmer_id;
        } elseif ($rater->id === $listing->farmer_id) {
            $rateeId = $bid->buyer_id;
        } else {
            throw new InvalidArgumentException('You are not authorized to rate this transaction.');
        }

        // Check if rater has already rated this bid
        $alreadyRated = Rating::where('bid_id', $bid->id)
            ->where('rater_id', $rater->id)
            ->exists();

        if ($alreadyRated) {
            throw new InvalidArgumentException('You have already submitted a rating for this transaction.');
        }

        return DB::transaction(function () use ($bid, $rater, $rateeId, $score, $comment, $ip) {
            $sanitizedComment = $comment !== null ? trim(strip_tags($comment)) : null;

            $rating = Rating::create([
                'bid_id' => (string) $bid->id,
                'rater_id' => (string) $rater->id,
                'ratee_id' => (string) $rateeId,
                'score' => $score,
                'comment' => $sanitizedComment,
                'is_approved' => true,
            ]);

            AuditLogger::log(
                action: 'rating.submitted',
                subject: $rating,
                oldValues: null,
                newValues: [
                    'bid_id' => $bid->id,
                    'score' => $score,
                    'ratee_id' => $rateeId,
                ],
                actor: $rater
            );

            return $rating;
        }, 3);
    }

    /**
     * Moderator approves a customer review.
     */
    public function approveRating(Rating $rating, User $moderator, ?string $ip = null): void
    {
        $rating->is_approved = true;
        $rating->save();

        AuditLogger::log(
            action: 'rating.approved',
            subject: $rating,
            actor: $moderator
        );
    }

    /**
     * Moderator rejects/hides a customer review.
     */
    public function rejectRating(Rating $rating, User $moderator, string $reason, ?string $ip = null): void
    {
        $rating->is_approved = false;
        $rating->save();

        AuditLogger::log(
            action: 'rating.rejected',
            subject: $rating,
            oldValues: null,
            newValues: ['reason' => $reason],
            actor: $moderator
        );
    }
}
