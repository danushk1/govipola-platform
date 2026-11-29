<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Services\RatingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class RatingController extends Controller
{
    public function __construct(
        protected RatingService $ratingService
    ) {}

    /**
     * Submit a rating and review for a won bid.
     */
    public function store(Request $request, Bid $bid): RedirectResponse
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'කරුණාකර පළමුව ලොගින් වන්න.');
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->ratingService->submitRating(
                bid: $bid,
                rater: $user,
                score: (int) $validated['score'],
                comment: $validated['comment'] ?? null,
                ip: $request->ip()
            );

            return back()->with('success', 'ඔබගේ සමාලෝචනය සාර්ථකව සටහන් විය! ස්තූතියි.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
