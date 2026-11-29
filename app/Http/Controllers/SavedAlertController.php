<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\District;
use App\Models\SavedAlert;
use App\Services\SavedAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class SavedAlertController extends Controller
{
    public function __construct(
        protected SavedAlertService $alertService
    ) {}

    /**
     * Display the authenticated user's saved alerts.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $alerts = $user->savedAlerts()->latest('created_at')->get();
        $crops = Crop::all();
        $districts = District::all();

        return view('alerts.index', compact('alerts', 'crops', 'districts'));
    }

    /**
     * Store a new saved crop/district alert.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'crop_name' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $this->alertService->createAlert(
                user: $user,
                cropName: $validated['crop_name'],
                district: $validated['district'] ?? null,
                ip: $request->ip()
            );

            return back()->with('success', 'නව අස්වනු විමසුම් ඇඟවීම (Alert) සාර්ථකව සක්‍රිය කරන ලදී!');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Delete an existing saved alert.
     */
    public function destroy(Request $request, SavedAlert $alert): RedirectResponse
    {
        $user = $request->user();

        try {
            $this->alertService->deleteAlert($user, $alert->id, $request->ip());

            return back()->with('success', 'විමසුම් ඇඟවීම සාර්ථකව ඉවත් කරන ලදී.');
        } catch (\Throwable $e) {
            return back()->with('error', 'ඇඟවීම ඉවත් කිරීමට නොහැකි විය.');
        }
    }
}
