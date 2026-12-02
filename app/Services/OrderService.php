<?php

namespace App\Services;

use App\Models\CustomerAddress;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemMix;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\ProductPrice;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly HppCalculatorService $hppCalculator,
        private readonly ActivityLogService $activityLog,
        private readonly PaymentService $paymentService,
        private readonly InternalNotificationService $internalNotifications
    ) {}

    /**
     * Generate a unique server-side order number: BS-YYYYMMDD-0001.
     */
    public function generateOrderNumber(string $dateString): string
    {
        $compactDate = str_replace('-', '', $dateString);
        $prefix = "BS-{$compactDate}-";

        $lastOrder = Order::query()
            ->where('order_number', 'like', "{$prefix}%")
            ->orderByDesc('order_number')
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($lastOrder) {
            $suffix = (int) substr($lastOrder->order_number, strlen($prefix));
            $nextSeq = $suffix + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a POS or PO order atomically with historical price and HPP snapshots.
     */
    public function createOrder(User $actor, array $data): Order
    {
        $order = DB::transaction(function () use ($actor, $data): Order {
            $type = $data['type'];
            $orderDate = $data['order_date'] ?? now()->toDateString();
            $deliveryDate = $type === 'pos' ? $orderDate : ($data['delivery_date'] ?? null);

            if ($type === 'po' && empty($data['customer_id'])) {
                throw new InvalidArgumentException('Pelanggan wajib dipilih untuk pesanan Pre-Order (PO).');
            }
            if ($type === 'po' && empty($deliveryDate)) {
                throw new InvalidArgumentException('Tanggal penyerahan wajib diisi untuk pesanan Pre-Order (PO).');
            }

            $itemsInput = $data['items'] ?? [];
            if (empty($itemsInput)) {
                throw new InvalidArgumentException('Pesanan harus memiliki minimal 1 item.');
            }

            $preparedItems = [];
            $subtotal = 0.0;

            foreach ($itemsInput as $rawItem) {
                $package = ProductPackage::find($rawItem['package_id'] ?? null);
                if (! $package || ! $package->is_active || $package->quantity === 4) {
                    throw new InvalidArgumentException('Ukuran paket tidak valid atau sedang nonaktif.');
                }

                $qty = (int) ($rawItem['quantity'] ?? 0);
                if ($qty < 1) {
                    throw new InvalidArgumentException('Jumlah paket minimal 1.');
                }

                $isMix = (bool) ($rawItem['is_mix'] ?? false);

                if ($isMix) {
                    if (! $package->allow_mix) {
                        throw new InvalidArgumentException("Paket {$package->name} tidak mendukung komposisi campuran.");
                    }
                    if ($package->mix_selling_price === null || (float) $package->mix_selling_price <= 0) {
                        throw new InvalidArgumentException("Harga jual paket campuran {$package->name} belum diatur oleh Pemilik.");
                    }

                    $mixCalc = $this->hppCalculator->calculateMixHpp(
                        $package,
                        $rawItem['mix_composition'] ?? []
                    );

                    $unitPrice = (float) $package->mix_selling_price;
                    $hppSnapshot = (float) $mixCalc['hpp_total'];
                    $lineSubtotal = round($unitPrice * $qty, 2);

                    $preparedItems[] = [
                        'product_id' => null,
                        'package_id' => $package->id,
                        'product_name_snapshot' => "Paket Mix ({$package->name})",
                        'package_name_snapshot' => $package->name,
                        'package_qty_snapshot' => $package->quantity,
                        'is_mix' => true,
                        'quantity' => $qty,
                        'unit_price_snapshot' => $unitPrice,
                        'hpp_snapshot' => $hppSnapshot,
                        'subtotal' => $lineSubtotal,
                        'notes' => $rawItem['notes'] ?? null,
                        'mix_items' => $mixCalc['items'],
                    ];
                } else {
                    $product = Product::find($rawItem['product_id'] ?? null);
                    if (! $product || ! $product->is_active) {
                        throw new InvalidArgumentException('Varian produk tidak valid atau sedang nonaktif.');
                    }

                    $price = ProductPrice::query()
                        ->where('product_id', $product->id)
                        ->where('package_id', $package->id)
                        ->first();

                    if (! $price || ! $price->is_active || (float) $price->selling_price <= 0) {
                        throw new InvalidArgumentException(
                            "Harga jual untuk {$product->name} ({$package->name}) belum diatur oleh Pemilik."
                        );
                    }

                    $unitPrice = (float) $price->selling_price;
                    $hppSnapshot = (float) $price->hpp_total;
                    $lineSubtotal = round($unitPrice * $qty, 2);

                    $preparedItems[] = [
                        'product_id' => $product->id,
                        'package_id' => $package->id,
                        'product_name_snapshot' => $product->name,
                        'package_name_snapshot' => $package->name,
                        'package_qty_snapshot' => $package->quantity,
                        'is_mix' => false,
                        'quantity' => $qty,
                        'unit_price_snapshot' => $unitPrice,
                        'hpp_snapshot' => $hppSnapshot,
                        'subtotal' => $lineSubtotal,
                        'notes' => $rawItem['notes'] ?? null,
                        'mix_items' => [],
                    ];
                }

                $subtotal = round($subtotal + $lineSubtotal, 2);
            }

            $discount = round((float) ($data['discount'] ?? 0), 2);
            if ($discount < 0 || $discount > $subtotal) {
                throw new InvalidArgumentException('Diskon tidak boleh negatif atau melebihi subtotal pesanan.');
            }

            $totalAmount = round($subtotal - $discount, 2);
            $initialStatus = $type === 'pos' ? 'selesai' : 'pending';

            $order = Order::create([
                'order_number' => $this->generateOrderNumber($orderDate),
                'type' => $type,
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $actor->id,
                'order_date' => $orderDate,
                'delivery_date' => $deliveryDate,
                'delivery_time' => $data['delivery_time'] ?? null,
                'status' => $initialStatus,
                'payment_status' => 'belum_dibayar',
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'amount_paid' => 0,
                'amount_due' => $totalAmount,
            ]);

            foreach ($preparedItems as $itemPayload) {
                $mixItems = $itemPayload['mix_items'];
                unset($itemPayload['mix_items']);

                $orderItem = $order->items()->create($itemPayload);

                foreach ($mixItems as $mixRow) {
                    OrderItemMix::create([
                        'order_item_id' => $orderItem->id,
                        'product_id' => $mixRow['product_id'],
                        'product_name_snapshot' => $mixRow['product_name'],
                        'quantity' => $mixRow['quantity'],
                        'hpp_per_unit_snapshot' => $mixRow['hpp_per_unit'],
                    ]);
                }
            }

            $deliveryMethod = $data['delivery_method'] ?? 'pickup';
            $addressId = $data['address_id'] ?? null;
            $deliveryAddress = $data['delivery_address'] ?? null;

            if ($deliveryMethod === 'delivery' && $addressId && empty($deliveryAddress)) {
                $addressModel = CustomerAddress::find($addressId);
                $deliveryAddress = $addressModel?->address;
            }

            Delivery::create([
                'order_id' => $order->id,
                'delivery_method' => $deliveryMethod,
                'address_id' => $addressId,
                'delivery_address' => $deliveryAddress,
                'delivery_status' => $type === 'pos' ? 'selesai' : 'menunggu',
                'delivered_at' => $type === 'pos' ? now() : null,
                'notes' => $data['delivery_notes'] ?? null,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $actor->id,
                'old_status' => null,
                'new_status' => $initialStatus,
                'notes' => $type === 'pos' ? 'Transaksi POS dibuat dan diserahkan.' : 'Pesanan Pre-Order dibuat.',
                'created_at' => now(),
            ]);

            $this->activityLog->log(
                'order.created',
                "Membuat pesanan {$order->order_number} ({$type})",
                $order,
                ['type' => $type, 'total_amount' => $totalAmount]
            );

            if (preg_match('/[1-9]/', (string) ($data['initial_payment_amount'] ?? '0')) === 1) {
                $this->paymentService->recordPayment($actor, $order, [
                    'transaction_type' => 'payment',
                    'amount' => $data['initial_payment_amount'],
                    'payment_method' => $data['initial_payment_method'],
                    'payment_date' => now()->toDateString(),
                ], 'initial_payment_amount');
            }

            return $order->fresh(['customer', 'items.mixItems', 'delivery', 'statusHistories.user', 'payments.user']);
        });

        DB::afterCommit(function () use ($order): void {
            $this->runNotificationSafely('order_created', $order->id);
        });

        return $order;
    }

    /**
     * Update process status and record immutable history.
     */
    public function updateOrderStatus(User $actor, Order $order, string $newStatus, ?string $notes = null): Order
    {
        $updatedOrder = DB::transaction(function () use ($actor, $order, $newStatus, $notes): Order {
            if (! in_array($newStatus, Order::STATUSES, true)) {
                throw new InvalidArgumentException('Status pesanan tidak valid.');
            }

            $oldStatus = $order->status;
            if ($oldStatus === 'dibatalkan' && $newStatus !== 'dibatalkan') {
                throw new InvalidArgumentException('Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.');
            }

            if ($oldStatus === $newStatus && empty($notes)) {
                return $order;
            }

            $order->update(['status' => $newStatus]);

            // Sync delivery state when order is ready or handed over.
            if ($order->delivery) {
                if ($newStatus === 'siap' && $order->delivery->delivery_status === 'menunggu') {
                    $order->delivery->update(['delivery_status' => 'siap']);
                } elseif (in_array($newStatus, ['diserahkan', 'selesai'], true)) {
                    $order->delivery->update([
                        'delivery_status' => 'selesai',
                        'delivered_at' => $order->delivery->delivered_at ?? now(),
                    ]);
                }
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $actor->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'notes' => $notes,
                'created_at' => now(),
            ]);

            $this->activityLog->log(
                'order.status_updated',
                "Mengubah status {$order->order_number} dari {$oldStatus} ke {$newStatus}",
                $order,
                ['old_status' => $oldStatus, 'new_status' => $newStatus, 'notes' => $notes]
            );

            return $order->fresh(['customer', 'items.mixItems', 'delivery', 'statusHistories.user']);
        });

        if ($updatedOrder->status === 'siap' || $updatedOrder->delivery?->delivery_status === 'siap') {
            DB::afterCommit(function () use ($updatedOrder): void {
                $this->runNotificationSafely('ready_for_pickup', $updatedOrder->id);
            });
        }

        return $updatedOrder;
    }

    /**
     * Update delivery details and status independently from process/payment status.
     */
    public function updateDelivery(User $actor, Order $order, array $data): Delivery
    {
        $delivery = DB::transaction(function () use ($actor, $order, $data): Delivery {
            $delivery = $order->delivery ?? Delivery::create([
                'order_id' => $order->id,
                'delivery_method' => 'pickup',
                'delivery_status' => 'menunggu',
            ]);

            $oldDeliveryStatus = $delivery->delivery_status;
            $newDeliveryStatus = $data['delivery_status'];

            $delivery->update([
                'delivery_method' => $data['delivery_method'],
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivery_status' => $newDeliveryStatus,
                'delivered_at' => $newDeliveryStatus === 'selesai'
                    ? ($delivery->delivered_at ?? now())
                    : null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($oldDeliveryStatus !== $newDeliveryStatus) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'user_id' => $actor->id,
                    'old_status' => $order->status,
                    'new_status' => $order->status,
                    'notes' => "Status penyerahan diperbarui: {$oldDeliveryStatus} -> {$newDeliveryStatus}.",
                    'created_at' => now(),
                ]);
            }

            $this->activityLog->log(
                'order.delivery_updated',
                "Memperbarui info penyerahan {$order->order_number}",
                $order,
                ['delivery_status' => $newDeliveryStatus, 'delivery_method' => $data['delivery_method']]
            );

            return $delivery;
        });

        if ($delivery->delivery_status === 'siap') {
            DB::afterCommit(function () use ($order): void {
                $this->runNotificationSafely('ready_for_pickup', $order->id);
            });
        }

        return $delivery;
    }

    private function runNotificationSafely(string $event, int $orderId): void
    {
        try {
            if ($event === 'order_created') {
                $this->internalNotifications->recordOrderCreated($orderId);

                return;
            }

            $this->internalNotifications->recordReadyForPickup($orderId);
        } catch (QueryException $exception) {
            Log::error('Operational notification failed after the order transaction committed.', [
                'event' => $event,
                'order_id' => $orderId,
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Update mix item composition and record change in order history (PRD section 5).
     */
    public function updateMixComposition(
        User $actor,
        Order $order,
        OrderItem $item,
        array $composition,
        ?string $notes = null
    ): OrderItem {
        return DB::transaction(function () use ($actor, $order, $item, $composition, $notes): OrderItem {
            if ($item->order_id !== $order->id || ! $item->is_mix) {
                throw new InvalidArgumentException('Item ini bukan paket campuran milik pesanan tersebut.');
            }
            if (in_array($order->status, ['selesai', 'dibatalkan'], true)) {
                throw new InvalidArgumentException('Komposisi tidak dapat diubah untuk pesanan yang sudah selesai atau dibatalkan.');
            }

            $package = ProductPackage::findOrFail($item->package_id);
            $mixCalc = $this->hppCalculator->calculateMixHpp($package, $composition);

            $oldSummary = $item->mixItems()
                ->get()
                ->map(fn (OrderItemMix $m) => "{$m->quantity}x {$m->product_name_snapshot}")
                ->implode(', ');

            $newSummary = collect($mixCalc['items'])
                ->map(fn (array $m) => "{$m['quantity']}x {$m['product_name']}")
                ->implode(', ');

            $item->update([
                'hpp_snapshot' => $mixCalc['hpp_total'],
            ]);

            $item->mixItems()->delete();
            foreach ($mixCalc['items'] as $mixRow) {
                OrderItemMix::create([
                    'order_item_id' => $item->id,
                    'product_id' => $mixRow['product_id'],
                    'product_name_snapshot' => $mixRow['product_name'],
                    'quantity' => $mixRow['quantity'],
                    'hpp_per_unit_snapshot' => $mixRow['hpp_per_unit'],
                ]);
            }

            $historyNote = "Perubahan komposisi {$item->package_name_snapshot}: [{$oldSummary}] -> [{$newSummary}]";
            if (! empty($notes)) {
                $historyNote .= " ({$notes})";
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $actor->id,
                'old_status' => $order->status,
                'new_status' => $order->status,
                'notes' => $historyNote,
                'created_at' => now(),
            ]);

            $this->activityLog->log(
                'order.mix_updated',
                "Mengubah komposisi paket mix pada {$order->order_number}",
                $order,
                ['old' => $oldSummary, 'new' => $newSummary]
            );

            return $item->fresh('mixItems');
        });
    }
}
