<?php

namespace App\Models;

use Database\Factories\InternalNotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalNotification extends Model
{
    /** @use HasFactory<InternalNotificationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_id',
        'event_key',
        'event_type',
        'title',
        'summary',
        'priority',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
