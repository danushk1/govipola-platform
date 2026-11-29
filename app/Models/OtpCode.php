<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'phone',
        'hashed_code',
        'purpose',
        'expires_at',
        'attempts_count',
        'is_used',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'is_used' => 'boolean',
            'attempts_count' => 'integer',
        ];
    }

    /**
     * Validate candidate code against the stored hash in constant time.
     */
    public function verify(string $plainCode): bool
    {
        if ($this->is_used) {
            return false;
        }

        if (Carbon::now()->isAfter($this->expires_at)) {
            return false;
        }

        if ($this->attempts_count >= 5) {
            return false;
        }

        $this->increment('attempts_count');

        $computedHash = hash('sha256', trim($plainCode));

        if (hash_equals($this->hashed_code, $computedHash)) {
            $this->update(['is_used' => true]);
            return true;
        }

        return false;
    }
}
