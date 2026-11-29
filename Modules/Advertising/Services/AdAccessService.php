<?php

namespace Modules\Advertising\Services;

use App\Models\User;
use App\Services\AuditLogger;
use Modules\Advertising\Models\AdRolePermission;

class AdAccessService
{
    public const ROLE_ADVERTISER = 'advertiser';
    public const PERMISSION_MANAGE = 'ads.manage';
    public const PERMISSION_MODERATE = 'ads.moderate';
    public const PERMISSION_FINANCE = 'ads.finance';
    public const PERMISSION_ADVERTISER = 'ads.advertiser';

    public function grant(User $targetUser, string $role, string $permission, ?User $actor = null): AdRolePermission
    {
        $grant = AdRolePermission::firstOrCreate(
            [
                'user_id' => $targetUser->id,
                'role' => $role,
                'permission' => $permission,
            ],
            [
                'granted_by' => $actor?->id,
                'created_at' => now(),
            ]
        );

        AuditLogger::log(
            action: 'ads.role_granted',
            subject: $targetUser,
            oldValues: null,
            newValues: ['role' => $role, 'permission' => $permission],
            actor: $actor
        );

        return $grant;
    }

    public function grantAdvertiserRole(User $user, ?User $actor = null): AdRolePermission
    {
        return $this->grant($user, self::ROLE_ADVERTISER, self::PERMISSION_ADVERTISER, $actor);
    }

    public function userHasRole(User $user, string $role): bool
    {
        return AdRolePermission::where('user_id', $user->id)
            ->where('role', $role)
            ->exists();
    }
}
