<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasUlids, Notifiable;

    public const ROLE_FARMER = 'farmer';
    public const ROLE_BUYER = 'buyer';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_FINANCE = 'finance';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const RESERVED_SLUGS = [
        'admin', 'administrator', 'api', 'app', 'auth', 'bids', 'boost', 'buyer',
        'cart', 'checkout', 'contact', 'credit', 'credits', 'dashboard', 'dambulla',
        'farmer', 'finance', 'govipola', 'help', 'home', 'legal', 'listing', 'listings',
        'login', 'logout', 'market', 'marketplace', 'meegoda', 'moderator', 'notification',
        'notifications', 'order', 'orders', 'pack', 'packs', 'payment', 'payout', 'points',
        'policy', 'privacy', 'purchase', 'purchases', 'register', 'report', 'reports',
        'setting', 'settings', 'shop', 'shops', 'signin', 'signout', 'signup', 'superadmin',
        'support', 'terms', 'user', 'users', 'verify', 'wallet',
    ];

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_banned' => false,
        'points_balance' => 0,
        'extra_listing_slots' => 0,
        'complaint_strikes' => 0,
        'role' => self::ROLE_BUYER,
    ];

    /**
     * The attributes that are mass assignable.
     * STRICT MASS ASSIGNMENT GUARD:
     * Role, points_balance, extra_listing_slots, complaint_strikes, is_banned,
     * and phone_verified_at are NEVER in $fillable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'nic_encrypted',
        'nic_hash',
        'district',
        'city',
        'shop_name',
        'shop_slug',
        'referral_code',
        'referred_by',
        'preferred_crop',
        'device_hash',
        'consent_version',
        'consent_at',
        'consent_ip',
        'last_login_ip',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'nic_encrypted',
        'nic_hash',
        'device_hash',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'nic_encrypted' => 'encrypted',
            'phone_verified_at' => 'datetime',
            'banned_at' => 'datetime',
            'consent_at' => 'datetime',
            'is_banned' => 'boolean',
            'is_verified' => 'boolean',
            'points_balance' => 'integer',
            'extra_listing_slots' => 'integer',
            'complaint_strikes' => 'integer',
        ];
    }

    /* -------------------------------------------------------------------------- */
    /*                              Role Capabilities                             */
    /* -------------------------------------------------------------------------- */

    public function isFarmer(): bool
    {
        return $this->role === self::ROLE_FARMER;
    }

    public function isBuyer(): bool
    {
        return $this->role === self::ROLE_BUYER;
    }

    public function isModerator(): bool
    {
        return $this->role === self::ROLE_MODERATOR;
    }

    public function isFinance(): bool
    {
        return $this->role === self::ROLE_FINANCE;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return in_array($this->role, $roles, true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->is_banned) {
            return false;
        }

        return $this->isSuperAdmin() || $this->isModerator() || $this->isFinance();
    }

    /* -------------------------------------------------------------------------- */
    /*                            Identity & Security                             */
    /* -------------------------------------------------------------------------- */

    /**
     * Normalise Sri Lankan phone number to +94XXXXXXXXX format.
     */
    public static function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));

        if (str_starts_with($cleaned, '+94')) {
            return '+94' . substr($cleaned, 3);
        }

        if (str_starts_with($cleaned, '94')) {
            return '+94' . substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '0')) {
            return '+94' . substr($cleaned, 1);
        }

        return '+94' . $cleaned;
    }

    /**
     * Normalise Sri Lankan NIC (9 digits + V/X or 12 digits).
     * For 9-digit NICs, standardises to uppercase letter.
     */
    public static function normalizeNic(string $nic): string
    {
        $cleaned = strtoupper(trim($nic));
        return $cleaned;
    }

    /**
     * Generate an HMAC blind index hash for NIC lookup & duplicate check.
     */
    public static function generateNicHash(string $nic): string
    {
        $normalized = self::normalizeNic($nic);
        $key = config('app.key') ?: 'govipola-secure-key-32-chars-long!';
        return hash_hmac('sha256', $normalized, $key);
    }

    /**
     * Sri Lanka PDPA compliant NIC assignment.
     * Stores encrypted ciphertext and HMAC blind-index hash.
     */
    public function setNic(string $nic): self
    {
        $normalized = self::normalizeNic($nic);
        $this->nic_encrypted = $normalized;
        $this->nic_hash = self::generateNicHash($normalized);
        return $this;
    }

    /**
     * Find a user by NIC using the blind index (zero plaintext SQL scanning).
     */
    public static function findByNic(string $nic): ?self
    {
        $hash = self::generateNicHash($nic);
        return self::where('nic_hash', $hash)->first();
    }

    /**
     * Check if a shop slug is reserved.
     */
    public static function isReservedShopSlug(string $slug): bool
    {
        return in_array(strtolower(trim($slug)), self::RESERVED_SLUGS, true);
    }

    public function openListingsCount(): int
    {
        return $this->listings()->where('status', 'open')->count();
    }

    public function freeSlotsUsed(): int
    {
        return $this->openListingsCount();
    }

    public function pointsBalance(): int
    {
        return (int) ($this->points_balance ?? 0);
    }

    public function publicCreditBalance(): int
    {
        return $this->pointsBalance();
    }

    public function maskedName(): string
    {
        $parts = explode(' ', trim($this->name));
        $first = $parts[0] ?? 'User';
        $initial = isset($parts[1]) ? ' ' . strtoupper(substr($parts[1], 0, 1)) . '.' : '';
        return $first . $initial;
    }

    public function maskedPhone(): string
    {
        $clean = preg_replace('/[^\d]/', '', $this->phone);
        if (strlen($clean) >= 9) {
            return substr($clean, 0, 3) . '****' . substr($clean, -3);
        }
        return '077****000';
    }

    /* -------------------------------------------------------------------------- */
    /*                                Relationships                               */
    /* -------------------------------------------------------------------------- */

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'farmer_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'buyer_id');
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class, 'user_id');
    }

    public function pointPurchases(): HasMany
    {
        return $this->hasMany(PointPurchase::class, 'user_id');
    }

    public function isVerifiedFarmer(): bool
    {
        return $this->isFarmer() && (bool) $this->is_verified;
    }

    public function averageRating(): float
    {
        $avg = $this->ratingsReceived()->where('is_approved', true)->avg('score');
        return $avg ? round((float) $avg, 1) : 0.0;
    }

    public function ratingsCount(): int
    {
        return $this->ratingsReceived()->where('is_approved', true)->count();
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'ratee_id');
    }

    public function ratingsGiven(): HasMany
    {
        return $this->hasMany(Rating::class, 'rater_id');
    }

    public function savedAlerts(): HasMany
    {
        return $this->hasMany(SavedAlert::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (empty($user->referral_code)) {
                $user->referral_code = strtoupper(\Illuminate\Support\Str::random(8));
            }
        });
    }
}
