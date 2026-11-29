<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WantedOffer extends Model
{
    use HasFactory, HasUlids;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'wanted_request_id',
        'farmer_id',
        'offered_quantity_kg',
        'offered_price_per_kg',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'offered_quantity_kg' => 'decimal:2',
            'offered_price_per_kg' => 'decimal:2',
        ];
    }

    public function wantedRequest(): BelongsTo
    {
        return $this->belongsTo(WantedRequest::class, 'wanted_request_id');
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }
}
