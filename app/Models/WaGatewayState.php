<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaGatewayState extends Model
{
    protected $table = 'wa_gateway_state';
    protected $primaryKey = 'id';
    public $incrementing = false;

    public const STATUS_DISCONNECTED = 'disconnected';
    public const STATUS_WAITING_QR = 'waiting_qr';
    public const STATUS_CONNECTING = 'connecting';
    public const STATUS_CONNECTED = 'connected';

    protected $fillable = [
        'id',
        'status',
        'connected_phone',
        'connected_at',
        'last_heartbeat_at',
    ];

    protected function casts(): array
    {
        return [
            'connected_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
        ];
    }

    public static function instance(): self
    {
        return self::firstOrCreate(
            ['id' => 1],
            ['status' => self::STATUS_DISCONNECTED]
        );
    }
}
