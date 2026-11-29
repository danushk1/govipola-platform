<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class QaSwitcherController extends Controller
{
    /**
     * Section 12.13: QA role switcher (development only).
     */
    public function switchTo(string $role): RedirectResponse
    {
        // Strictly forbid in production
        if (config('app.env') === 'production') {
            abort(404);
        }

        // Governance roles routing directly to /admin
        if (in_array($role, ['admin', 'super_admin', User::ROLE_SUPER_ADMIN], true)) {
            $user = User::where('role', User::ROLE_SUPER_ADMIN)->first();
            if (! $user) {
                abort(404, 'No super admin found. Please run database seeders.');
            }
            Auth::login($user);
            return redirect('/admin')->with('success', 'Logged in as Super Administrator: ' . $user->name);
        }

        if (in_array($role, ['moderator', User::ROLE_MODERATOR], true)) {
            $user = User::where('role', User::ROLE_MODERATOR)->first();
            if (! $user) {
                abort(404, 'No moderator found. Please run database seeders.');
            }
            Auth::login($user);
            return redirect('/admin')->with('success', 'Logged in as Moderator: ' . $user->name);
        }

        if (in_array($role, ['finance', User::ROLE_FINANCE], true)) {
            $user = User::where('role', User::ROLE_FINANCE)->first();
            if (! $user) {
                abort(404, 'No finance officer found. Please run database seeders.');
            }
            Auth::login($user);
            return redirect('/admin')->with('success', 'Logged in as Finance Officer: ' . $user->name);
        }

        $user = User::where('role', $role)->first();
        if (! $user) {
            abort(404, 'No seeded demo user found for role: ' . $role);
        }

        Auth::login($user);

        return redirect()->route('marketplace.index')->with('success', "Switched to demo {$role}: {$user->name}");
    }
}
