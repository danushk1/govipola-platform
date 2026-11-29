<?php

namespace Modules\Advertising\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdRolePermission extends Model
{
    public $timestamps = false;

    protected $table = 'ad_role_permissions';

    protected $fillable = [
        'user_id',
        'role',
        'permission',
        'granted_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
