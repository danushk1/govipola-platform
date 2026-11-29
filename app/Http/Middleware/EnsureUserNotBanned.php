<?php

namespace App\Http\Middleware;

use App\Models\BannedIdentifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ip = $request->ip();
        $device = $request->header('X-Device-Hash') ?: $request->cookie('device_hash');

        // 1. Check if authenticated user account is banned
        if ($user && ($user->getAttribute('is_banned') ?? false)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', __('auth.account_banned'));
        }

        // 2. Check if user's phone, NIC, IP, or device appears in banned_identifiers
        $isBanned = BannedIdentifier::isBanned(
            phone: $user?->phone,
            nic: null, // User NIC is encrypted, checked upon specific actions
            ip: $ip,
            device: $device
        );

        if ($isBanned) {
            if ($user) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('marketplace.index')
                ->with('error', __('auth.identifier_banned'));
        }

        return $next($request);
    }
}
