<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingComment;
use App\Services\AuditLogger;
use App\Services\ContentGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public function __construct(
        protected ContentGuard $guard
    ) {}

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login')->with('error', 'ප්‍රශ්න ඇසීම සඳහා කරුණාකර පළමුව ලොග් වන්න.');
        }

        // Rate limiting: 5 comments per 10 mins
        $key = 'comments:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'comment' => "කරුණාකර තත්පර {$seconds}කින් නැවත උත්සාහ කරන්න.",
            ]);
        }
        RateLimiter::hit($key, 600);

        $request->validate([
            'comment' => ['required', 'string', 'min:3', 'max:500'],
            'parent_id' => ['nullable', 'string'],
        ]);

        $rawComment = trim($request->input('comment'));

        // 1. Anti-contact details guard (Section 12.5)
        if ($this->guard->containsContactDetails($rawComment)) {
            throw ValidationException::withMessages([
                'comment' => 'දුරකථන අංක, සමාජ මාධ්‍ය සබැඳි හෝ සම්බන්ධතා තොරතුරු සටහන් කිරීම සම්පූර්ණයෙන්ම තහනම් වේ.',
            ]);
        }

        // 2. Bid-leak guard (Section 12.5)
        $isPendingModeration = $this->guard->isBidLeak($rawComment);

        $comment = ListingComment::create([
            'listing_id' => $listing->id,
            'user_id' => $user->id,
            'parent_id' => $request->input('parent_id'),
            'comment' => e($rawComment), // Escaped
            'is_pending_moderation' => $isPendingModeration,
        ]);

        AuditLogger::log(
            action: 'listing.comment_created',
            subject: $comment,
            oldValues: [],
            newValues: [
                'listing_id' => $listing->id,
                'is_pending_moderation' => $isPendingModeration,
            ],
            actor: $user
        );

        if ($isPendingModeration) {
            return redirect()->route('listings.show', $listing)->with('info', 'ඔබගේ ප්‍රශ්නය මිල යෝජනාවක් පිළිබඳව සඳහන් වන බැවින් පරිපාලන අනුමැතිය සඳහා යොමු කරන ලදී.');
        }

        return redirect()->route('listings.show', $listing)->with('success', 'ඔබගේ ප්‍රශ්නය සාර්ථකව පළ කරන ලදී.');
    }
}
