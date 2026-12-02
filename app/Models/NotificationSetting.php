<?php

namespace App\Models;

use Database\Factories\NotificationSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    /** @use HasFactory<NotificationSettingFactory> */
    use HasFactory;

    public const TRIGGERS = [
        'new_order' => 'Pesanan baru',
        'h1_reminder' => 'Pengingat H-1 penyerahan',
        'order_due_soon' => 'Mendekati tenggat penyerahan',
        'order_overdue' => 'Pesanan terlambat',
        'ready_for_pickup' => 'Pesanan siap diserahkan',
        'unpaid_balance' => 'Saldo pembayaran belum lunas',
        'payment_refund_recorded' => 'Pembayaran atau refund dicatat',
    ];

    public const PRIORITY_MODES = [
        'mixed' => 'Campuran (terlambat prioritas tinggi)',
        'normal' => 'Semua normal',
        'high' => 'Semua tinggi',
    ];

    public const RECIPIENT_ROLES = [
        'owner' => 'Owner',
        'staff' => 'Staf',
    ];

    protected $fillable = [
        'triggers',
        'priority_mode',
        'recipient_roles',
        'due_soon_hours',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'triggers' => 'array',
            'recipient_roles' => 'array',
            'due_soon_hours' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'triggers' => array_keys(self::TRIGGERS),
                'priority_mode' => 'mixed',
                'recipient_roles' => array_keys(self::RECIPIENT_ROLES),
                'due_soon_hours' => 1,
            ]
        );
    }
}
