<?php

namespace App\Services;

use App\Models\InternalNotification;
use App\Models\NotificationSetting;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class InternalNotificationService
{
    private const TERMINAL_ORDER_STATUSES = ['diserahkan', 'selesai', 'dibatalkan'];

    public function recordOrderCreated(int $orderId): void
    {
        $this->runSafely('order_created', $orderId, function () use ($orderId): void {
            $order = Order::query()->with('customer:id,name')->findOrFail($orderId);
            $settings = NotificationSetting::current();
            $recipients = $this->recipients($settings);

            if ($recipients->isEmpty()) {
                return;
            }

            if ($this->isEnabled($settings, 'new_order')) {
                $this->createForRecipients(
                    $recipients,
                    $settings,
                    $order,
                    'new_order',
                    "new_order:{$order->id}",
                    'Pesanan baru',
                    "Pesanan {$order->order_number} dari ".($order->customer?->name ?? 'Pelanggan Umum').' telah dibuat.'
                );
            }

            $this->notifyUnpaidBalance($settings, $recipients, $order);
        });
    }

    public function recordPaymentRecorded(int $paymentId): void
    {
        $this->runSafely('payment_recorded', null, function () use ($paymentId): void {
            $payment = Payment::query()
                ->with('order.customer:id,name')
                ->findOrFail($paymentId);
            $order = $payment->order;
            $settings = NotificationSetting::current();
            $recipients = $this->recipients($settings);

            if ($recipients->isEmpty()) {
                return;
            }

            if ($this->isEnabled($settings, 'payment_refund_recorded')) {
                $isRefund = $payment->payment_type === 'refund';
                $amount = number_format((float) $payment->amount, 2, ',', '.');
                $title = $isRefund ? 'Refund dicatat' : 'Pembayaran dicatat';
                $summary = ($isRefund ? 'Refund' : 'Pembayaran')
                    ." Rp{$amount} melalui {$payment->payment_method} untuk pesanan {$order->order_number}.";

                $this->createForRecipients(
                    $recipients,
                    $settings,
                    $order,
                    'payment_refund_recorded',
                    "payment_refund_recorded:{$payment->id}",
                    $title,
                    $summary
                );
            }

            $this->notifyUnpaidBalance($settings, $recipients, $order);
        });
    }

    public function recordReadyForPickup(int $orderId): void
    {
        $this->runSafely('ready_for_pickup', $orderId, function () use ($orderId): void {
            $order = Order::query()->with(['customer:id,name', 'delivery:id,order_id,delivery_status'])->findOrFail($orderId);
            $settings = NotificationSetting::current();
            $recipients = $this->recipients($settings);

            if (
                $recipients->isEmpty()
                || ! $this->isEnabled($settings, 'ready_for_pickup')
                || ! $this->isReadyForPickup($order)
            ) {
                return;
            }

            $this->createForRecipients(
                $recipients,
                $settings,
                $order,
                'ready_for_pickup',
                "ready_for_pickup:{$order->id}",
                'Pesanan siap diserahkan',
                "Pesanan {$order->order_number} siap diserahkan kepada pelanggan."
            );
        });
    }

    public function syncScheduledNotifications(): void
    {
        $this->runSafely('scheduled_scan', null, function (): void {
            $settings = NotificationSetting::current();
            $recipients = $this->recipients($settings);

            if ($recipients->isEmpty()) {
                return;
            }

            $now = CarbonImmutable::now(config('app.timezone'));
            $today = $now->startOfDay();

            if ($this->isEnabled($settings, 'h1_reminder')) {
                $tomorrow = $today->addDay()->toDateString();
                $this->forEachOrder(
                    $this->activeOrders()->where('delivery_date', $tomorrow),
                    function (Order $order) use ($recipients, $settings): void {
                        $this->createForRecipients(
                            $recipients,
                            $settings,
                            $order,
                            'h1_reminder',
                            "h1_reminder:{$order->id}:{$order->delivery_date->format('Y-m-d')}",
                            'Penyerahan besok',
                            "Pesanan {$order->order_number} dijadwalkan diserahkan besok."
                        );
                    }
                );
            }

            if ($this->isEnabled($settings, 'order_due_soon')) {
                $deadline = $now->addHours($settings->due_soon_hours);
                $this->forEachOrder(
                    $this->activeOrders()
                        ->whereBetween('delivery_date', [$today->toDateString(), $deadline->toDateString()])
                        ->whereNotNull('delivery_time'),
                    function (Order $order) use ($now, $deadline, $recipients, $settings): void {
                        $deliveryDeadline = $this->deliveryDeadline($order);

                        if ($deliveryDeadline === null || $deliveryDeadline->lt($now) || $deliveryDeadline->gt($deadline)) {
                            return;
                        }

                        $date = $order->delivery_date->format('Y-m-d');
                        $this->createForRecipients(
                            $recipients,
                            $settings,
                            $order,
                            'order_due_soon',
                            "order_due_soon:{$order->id}:{$date}",
                            'Penyerahan mendekati tenggat',
                            "Pesanan {$order->order_number} perlu diserahkan dalam {$settings->due_soon_hours} jam."
                        );
                    }
                );
            }

            if ($this->isEnabled($settings, 'order_overdue')) {
                $this->forEachOrder(
                    $this->activeOrders()->where('delivery_date', '<=', $today->toDateString()),
                    function (Order $order) use ($now, $recipients, $settings): void {
                        $deliveryDeadline = $this->deliveryDeadline($order);

                        if ($deliveryDeadline === null || $deliveryDeadline->gte($now)) {
                            return;
                        }

                        $date = $order->delivery_date->format('Y-m-d');
                        $this->createForRecipients(
                            $recipients,
                            $settings,
                            $order,
                            'order_overdue',
                            "order_overdue:{$order->id}:{$date}",
                            'Pesanan terlambat',
                            "Pesanan {$order->order_number} melewati waktu penyerahan."
                        );
                    }
                );
            }

            if ($this->isEnabled($settings, 'ready_for_pickup')) {
                $this->forEachOrder(
                    $this->activeOrders()->where(function (Builder $query): void {
                        $query->where('status', 'siap')
                            ->orWhereHas('delivery', fn (Builder $delivery) => $delivery->where('delivery_status', 'siap'));
                    }),
                    function (Order $order) use ($recipients, $settings): void {
                        $this->createForRecipients(
                            $recipients,
                            $settings,
                            $order,
                            'ready_for_pickup',
                            "ready_for_pickup:{$order->id}",
                            'Pesanan siap diserahkan',
                            "Pesanan {$order->order_number} siap diserahkan kepada pelanggan."
                        );
                    }
                );
            }

            if ($this->isEnabled($settings, 'unpaid_balance')) {
                $this->forEachOrder(
                    Order::query()
                        ->with(['customer:id,name', 'delivery:id,order_id,delivery_status'])
                        ->where('status', '!=', 'dibatalkan')
                        ->where('amount_due', '>', 0),
                    fn (Order $order) => $this->notifyUnpaidBalance($settings, $recipients, $order)
                );
            }
        });
    }

    private function activeOrders(): Builder
    {
        return Order::query()
            ->with(['customer:id,name', 'delivery:id,order_id,delivery_status'])
            ->whereNotIn('status', self::TERMINAL_ORDER_STATUSES)
            ->whereDoesntHave('delivery', fn (Builder $query) => $query->where('delivery_status', 'selesai'));
    }

    private function forEachOrder(Builder $query, callable $callback): void
    {
        $query->chunkById(100, function (EloquentCollection $orders) use ($callback): void {
            foreach ($orders as $order) {
                $callback($order);
            }
        });
    }

    private function notifyUnpaidBalance(
        NotificationSetting $settings,
        EloquentCollection $recipients,
        Order $order
    ): void {
        if (! $this->isEnabled($settings, 'unpaid_balance') || $order->amount_due <= 0) {
            return;
        }

        $amountDue = number_format((float) $order->amount_due, 2, ',', '.');
        $this->createForRecipients(
            $recipients,
            $settings,
            $order,
            'unpaid_balance',
            "unpaid_balance:{$order->id}",
            'Saldo pembayaran belum lunas',
            "Pesanan {$order->order_number} masih memiliki saldo Rp{$amountDue}."
        );
    }

    private function createForRecipients(
        EloquentCollection $recipients,
        NotificationSetting $settings,
        Order $order,
        string $eventType,
        string $eventKey,
        string $title,
        string $summary
    ): void {
        foreach ($recipients as $recipient) {
            try {
                InternalNotification::query()->firstOrCreate(
                    [
                        'user_id' => $recipient->id,
                        'event_key' => $eventKey,
                    ],
                    [
                        'order_id' => $order->id,
                        'event_type' => $eventType,
                        'title' => $title,
                        'summary' => $summary,
                        'priority' => $this->priorityFor($settings, $eventType),
                    ]
                );
            } catch (QueryException $exception) {
                Log::error('Internal notification could not be stored.', [
                    'event_type' => $eventType,
                    'event_key' => $eventKey,
                    'recipient_id' => $recipient->id,
                    'exception' => $exception,
                ]);
            }
        }
    }

    private function recipients(NotificationSetting $settings): EloquentCollection
    {
        if ($settings->recipient_roles === []) {
            return new EloquentCollection;
        }

        return User::query()
            ->whereIn('role', $settings->recipient_roles)
            ->where('is_active', true)
            ->get(['id']);
    }

    private function isEnabled(NotificationSetting $settings, string $eventType): bool
    {
        return in_array($eventType, $settings->triggers, true);
    }

    private function isReadyForPickup(Order $order): bool
    {
        return $order->status === 'siap' || $order->delivery?->delivery_status === 'siap';
    }

    private function deliveryDeadline(Order $order): ?CarbonImmutable
    {
        if ($order->delivery_date === null) {
            return null;
        }

        $date = $order->delivery_date->format('Y-m-d');
        $deadline = $order->delivery_time
            ? CarbonImmutable::parse("{$date} {$order->delivery_time}", config('app.timezone'))
            : CarbonImmutable::parse($date, config('app.timezone'))->endOfDay();

        return $deadline;
    }

    private function priorityFor(NotificationSetting $settings, string $eventType): string
    {
        if ($settings->priority_mode === 'high') {
            return 'high';
        }

        if ($settings->priority_mode === 'mixed' && $eventType === 'order_overdue') {
            return 'high';
        }

        return 'normal';
    }

    private function runSafely(string $source, ?int $orderId, callable $callback): void
    {
        try {
            $callback();
        } catch (QueryException $exception) {
            Log::error('Internal notifications could not be processed.', [
                'source' => $source,
                'order_id' => $orderId,
                'exception' => $exception,
            ]);
        }
    }
}
