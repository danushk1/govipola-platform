<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminAdjustPointsRequest;
use App\Models\PointPurchase;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        protected PointsService $pointsService
    ) {}

    /**
     * Pending bank slips queue for Finance Officer approval.
     */
    public function bankSlips(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isFinance() || $user->isSuperAdmin(), 403);

        $pendingSlips = PointPurchase::where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
            ->where('status', PointPurchase::STATUS_PENDING)
            ->with(['user', 'pack'])
            ->latest()
            ->paginate(15);

        $recentProcessed = PointPurchase::where('gateway', PointPurchase::GATEWAY_BANK_SLIP)
            ->whereIn('status', [PointPurchase::STATUS_PAID, PointPurchase::STATUS_REJECTED])
            ->with(['user', 'pack'])
            ->latest()
            ->take(20)
            ->get();

        return view('finance.bank-slips', [
            'pendingSlips' => $pendingSlips,
            'recentProcessed' => $recentProcessed,
        ]);
    }

    /**
     * Approve bank slip and credit points to buyer/farmer.
     */
    public function approveSlip(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isFinance() || $user->isSuperAdmin(), 403);

        try {
            $this->pointsService->approveBankSlipPurchase(
                $id,
                $user,
                $request->input('notes')
            );

            return back()->with('success', 'බැංකු තැන්පතු පත්‍රිකාව අනුමත කර ලකුණු බැර කරන ලදී. (Bank slip approved and points credited).');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reject bank slip with mandatory reason.
     */
    public function rejectSlip(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isFinance() || $user->isSuperAdmin(), 403);

        $reason = (string) $request->input('reason');
        if (empty(trim($reason))) {
            return back()->with('error', 'ප්‍රතික්ෂේප කිරීමට හේතුවක් ඇතුළත් කිරීම අනිවාර්යයි.');
        }

        try {
            $this->pointsService->rejectBankSlipPurchase($id, $user, $reason);

            return back()->with('success', 'බැංකු තැන්පතු පත්‍රිකාව ප්‍රතික්ෂේප කරන ලදී.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Manual admin points adjustment with mandatory audit log.
     */
    public function adjustPoints(AdminAdjustPointsRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $targetUser = User::findOrFail($request->input('user_id'));
        $delta = (int) $request->input('delta');
        $reason = $request->input('reason');

        try {
            $this->pointsService->adminAdjustPoints(
                $targetUser,
                $delta,
                $reason,
                $admin,
                $request->ip(),
                $request->userAgent()
            );

            return back()->with('success', "පරිශීලක {$targetUser->name} ගේ ලකුණු {$delta} කින් සංශෝධනය කරන ලදී.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
