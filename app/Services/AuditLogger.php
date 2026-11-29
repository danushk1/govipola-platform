<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    protected const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'nic',
        'nic_encrypted',
        'hashed_code',
        'code',
        'otp',
        'token',
        'remember_token',
        'secret',
        'key',
    ];

    /**
     * Write an immutable audit log entry.
     */
    public static function log(
        string $action,
        ?Model $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null
    ): AuditLog {
        $actorUser = $actor ?? auth()->user();

        return AuditLog::create([
            'actor_id' => $actorUser?->id,
            'actor_role' => $actorUser?->role ?? ($actorUser ? 'user' : 'guest/system'),
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject ? (string) $subject->getKey() : null,
            'old_values' => self::sanitize($oldValues),
            'new_values' => self::sanitize($newValues),
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'user_agent' => substr(Request::userAgent() ?? 'CLI/System', 0, 500),
            'created_at' => now(),
        ]);
    }

    /**
     * Recursively mask sensitive keys in audit payloads.
     */
    protected static function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $sanitized = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitize($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
