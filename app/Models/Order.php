<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending',
        'dikonfirmasi',
        'diproses',
        'siap',
        'diserahkan',
        'selesai',
        'dibatalkan',
    ];

    public const PAYMENT_STATUSES = [
        'belum_dibayar',
        'dp_sebagian',
        'lunas',
        'refund',
    ];

    protected $fillable = [
        'order_number',
        'type',
        'customer_id',
        'user_id',
        'order_date',
        'delivery_date',
        'delivery_time',
        'status',
        'payment_status',
        'notes',
        'subtotal',
        'discount',
        'total_amount',
        'amount_paid',
        'amount_due',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date:Y-m-d',
            'delivery_date' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'amount_due' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }
}
