<?php

namespace Modules\Advertising\Support;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Modules\Advertising\Models\AdRolePermission;

class AdFeature
{
    public static function isKillSwitchActive(): bool
    {
        return (bool) config('advertising.kill_switch', false);
    }

    public static function isEnabled(): bool
    {
        if (self::isKillSwitchActive()) {
            return false;
        }

        return (bool) config('modules.advertising.enabled', false);
    }

    public static function userHasPermission(?User $user, string $permission): bool
    {
        if (! $user || $user->is_banned) {
            return false;
        }

        if ($user->isSuperAdmin() && $permission === 'ads.manage') {
            return true;
        }
        if ($user->isSuperAdmin() && in_array($permission, ['ads.moderate', 'ads.finance'], true)) {
            return true;
        }
        if ($user->isModerator() && $permission === 'ads.moderate') {
            return true;
        }
        if ($user->isFinance() && $permission === 'ads.finance') {
            return true;
        }

        try {
            if (Schema::hasTable('ad_role_permissions')) {
                return AdRolePermission::where('user_id', $user->id)
                    ->where('permission', $permission)
                    ->exists();
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    public static function userCanAccessAdmin(?User $user): bool
    {
        return self::userHasPermission($user, 'ads.manage')
            || self::userHasPermission($user, 'ads.moderate')
            || self::userHasPermission($user, 'ads.finance');
    }
}
