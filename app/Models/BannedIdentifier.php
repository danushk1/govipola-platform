<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BannedIdentifier extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'hash',
        'reason',
    ];

    /**
     * Compute SHA-256 hash for identifier checking.
     */
    public static function hashValue(string $value): string
    {
        return hash('sha256', strtolower(trim($value)));
    }

    /**
     * Check if any given identifier is present in banned_identifiers.
     */
    public static function isBanned(
        ?string $phone = null,
        ?string $nic = null,
        ?string $ip = null,
        ?string $device = null
    ): bool {
        $hashes = [];

        if ($phone) {
            $normalizedPhone = User::normalizePhone($phone);
            $hashes[] = ['type' => 'phone', 'hash' => self::hashValue($normalizedPhone)];
        }

        if ($nic) {
            $normalizedNic = User::normalizeNic($nic);
            $hashes[] = ['type' => 'nic', 'hash' => self::hashValue($normalizedNic)];
        }

        if ($ip) {
            $hashes[] = ['type' => 'ip', 'hash' => self::hashValue($ip)];
        }

        if ($device) {
            $hashes[] = ['type' => 'device', 'hash' => self::hashValue($device)];
        }

        if (empty($hashes)) {
            return false;
        }

        return self::where(function ($query) use ($hashes) {
            foreach ($hashes as $item) {
                $query->orWhere(function ($q) use ($item) {
                    $q->where('type', $item['type'])
                      ->where('hash', $item['hash']);
                });
            }
        })->exists();
    }

    /**
     * Add a banned identifier.
     */
    public static function addBan(string $type, string $rawValue, ?string $reason = null): self
    {
        $normalized = match ($type) {
            'phone' => User::normalizePhone($rawValue),
            'nic' => User::normalizeNic($rawValue),
            default => trim($rawValue),
        };

        return self::firstOrCreate(
            [
                'type' => $type,
                'hash' => self::hashValue($normalized),
            ],
            [
                'reason' => $reason,
            ]
        );
    }
}
