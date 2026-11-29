<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\WantedOffer;
use App\Models\WantedRequest;
use App\Services\AuditLogger;
use App\Services\ContentGuard;
use App\Services\PointsService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class WantedController extends Controller
{
    public function __construct(
        protected ContentGuard $guard,
        protected PointsService $pointsService,
        protected SettingsService $settings
    ) {}

    public function index(Request $request): View
    {
        $query = WantedRequest::with('buyer')->where('status', WantedRequest::STATUS_OPEN);

        if ($crop = $request->input('crop')) {
            $query->where('crop_name', $crop);
        }

        if ($district = $request->input('district')) {
            $query->where('district', $district);
        }

        $requests = $query->latest()->paginate(15);
        $districts = District::where('is_active', true)->orderBy('name_en')->get();

        return view('wanted.index', compact('requests', 'districts'));
    }

    public function create(): View
    {
        $districts = District::where('is_active', true)->orderBy('name_en')->get();
        $cost = 5; // wanted_post_cost_points default 5

        return view('wanted.create', compact('districts', 'cost'));
    }

    public function store(Request $request): RedirectResponse
    {
        $buyer = $request->user();
        if (! $buyer) {
            return redirect()->route('login');
        }

        // Max 3 active per buyer
        $activeCount = WantedRequest::where('buyer_id', $buyer->id)
            ->where('status', WantedRequest::STATUS_OPEN)
            ->count();

        if ($activeCount >= 3) {
            throw ValidationException::withMessages([
                'crop_name' => 'ඔබට එකවර සක්‍රීයව තබාගත හැක්කේ තොග ඉල්ලීම් 3ක් පමණි.',
            ]);
        }

        $validated = $request->validate([
            'crop_name' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:60'],
            'quantity_kg' => ['required', 'numeric', 'min:50', 'max:1000000'],
            'target_price_per_kg' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'needed_by' => ['required', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $notes = $validated['notes'] ?? '';
        if ($notes && $this->guard->containsContactDetails($notes)) {
            throw ValidationException::withMessages([
                'notes' => 'සටහන් තුළ දුරකථන අංක හෝ සම්බන්ධතා තොරතුරු ඇතුළත් කිරීම තහනම් වේ.',
            ]);
        }

        $cost = 5;

        $created = DB::transaction(function () use ($buyer, $validated, $cost, $notes, $request) {
            $lockedBuyer = User::where('id', $buyer->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedBuyer->points_balance < $cost) {
                throw new RuntimeException(__('points.insufficient_points') . " ({$cost} Points required).");
            }

            $before = (int) $lockedBuyer->points_balance;
            $after = $before - $cost;
            $lockedBuyer->points_balance = $after;
            $lockedBuyer->save();

            $wanted = WantedRequest::create([
                'buyer_id' => $lockedBuyer->id,
                'crop_name' => $validated['crop_name'],
                'district' => $validated['district'],
                'quantity_kg' => $validated['quantity_kg'],
                'target_price_per_kg' => $validated['target_price_per_kg'] ?? null,
                'needed_by' => $validated['needed_by'],
                'notes' => e($notes),
                'status' => WantedRequest::STATUS_OPEN,
            ]);

            $this->pointsService->recordLedger(
                user: $lockedBuyer,
                type: PointTransaction::TYPE_WANTED_POST,
                delta: -$cost,
                before: $before,
                after: $after,
                reason: "Wanted board post fee ({$cost} Points)",
                refType: 'wanted_request',
                refId: $wanted->id,
                ip: $request->ip(),
                ua: $request->userAgent()
            );

            AuditLogger::log(
                action: 'wanted.created',
                subject: $wanted,
                oldValues: [],
                newValues: ['crop' => $wanted->crop_name, 'kg' => $wanted->quantity_kg],
                actor: $lockedBuyer
            );

            return $wanted;
        }, 3);

        return redirect()->route('wanted.show', $created)->with('success', 'ඔබගේ තොග ඉල්ලීම සාර්ථකව පළ කරන ලදී.');
    }

    public function show(WantedRequest $wantedRequest): View
    {
        $wantedRequest->load(['buyer', 'offers.farmer']);
        return view('wanted.show', compact('wantedRequest'));
    }

    public function submitOffer(Request $request, WantedRequest $wantedRequest): RedirectResponse
    {
        $farmer = $request->user();
        if (! $farmer || ! $farmer->isFarmer()) {
            return back()->with('error', 'මිල ගණන් ඉදිරිපත් කළ හැක්කේ ගොවි මහත්වරුන්ට පමණි.');
        }

        if ($wantedRequest->status !== WantedRequest::STATUS_OPEN) {
            return back()->with('error', 'මෙම ඉල්ලීම දැනට විවෘතව නොමැත.');
        }

        $validated = $request->validate([
            'offered_quantity_kg' => ['required', 'numeric', 'min:1'],
            'offered_price_per_kg' => ['required', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $message = $validated['message'] ?? '';
        if ($message && $this->guard->containsContactDetails($message)) {
            throw ValidationException::withMessages([
                'message' => 'පණිවිඩය තුළ දුරකථන අංක හෝ සම්බන්ධතා තොරතුරු ඇතුළත් කිරීම තහනම් වේ.',
            ]);
        }

        $offer = WantedOffer::create([
            'wanted_request_id' => $wantedRequest->id,
            'farmer_id' => $farmer->id,
            'offered_quantity_kg' => $validated['offered_quantity_kg'],
            'offered_price_per_kg' => $validated['offered_price_per_kg'],
            'message' => e($message),
            'status' => WantedOffer::STATUS_PENDING,
        ]);

        AuditLogger::log(
            action: 'wanted.offer_submitted',
            subject: $offer,
            oldValues: [],
            newValues: ['wanted_id' => $wantedRequest->id, 'price' => $offer->offered_price_per_kg],
            actor: $farmer
        );

        return back()->with('success', 'ඔබගේ මිල සහ ප්‍රමාණ දීමනාව සාර්ථකව ගැනුම්කරු වෙත යොමු කරන ලදී.');
    }

    public function acceptOffer(WantedRequest $wantedRequest, WantedOffer $wantedOffer): RedirectResponse
    {
        $user = auth()->user();
        if ($user->id !== $wantedRequest->buyer_id) {
            abort(403, 'Unauthorized.');
        }

        DB::transaction(function () use ($wantedRequest, $wantedOffer, $user) {
            $wantedOffer->status = WantedOffer::STATUS_ACCEPTED;
            $wantedOffer->save();

            $wantedRequest->status = WantedRequest::STATUS_FULFILLED;
            $wantedRequest->save();

            AuditLogger::log(
                action: 'wanted.offer_accepted',
                subject: $wantedOffer,
                oldValues: ['status' => WantedOffer::STATUS_PENDING],
                newValues: [
                    'status' => WantedOffer::STATUS_ACCEPTED,
                    'farmer_id' => $wantedOffer->farmer_id,
                    'buyer_id' => $wantedRequest->buyer_id,
                ],
                actor: $user
            );
        }, 3);

        return back()->with('success', 'දීමනාව පිළිගන්නා ලදී! ගොවි මහතාගේ දුරකථන අංකය දැන් ඔබට දැකගත හැක.');
    }
}
