<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
        private readonly InternalNotificationService $internalNotifications
    ) {}

    public function recordPayment(
        User $actor,
        Order $order,
        array $data,
        string $amountErrorKey = 'amount'
    ): Payment {
        $payment = DB::transaction(function () use ($actor, $order, $data, $amountErrorKey): Payment {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $amountCents = $this->toMinorUnits($data['amount'] ?? null, $amountErrorKey);
            $isRefund = ($data['transaction_type'] ?? 'payment') === 'refund';

            if ($amountCents <= 0) {
                $this->fail($amountErrorKey, 'Jumlah transaksi harus lebih dari Rp0.');
            }

            $receivedCents = 0;
            $refundedCents = 0;

            foreach ($lockedOrder->payments()->get(['payment_type', 'amount']) as $existingPayment) {
                $existingAmount = $this->toMinorUnits($existingPayment->amount, $amountErrorKey);

                if ($existingPayment->payment_type === 'refund') {
                    $refundedCents += $existingAmount;
                } else {
                    $receivedCents += $existingAmount;
                }
            }

            $netReceivedCents = $receivedCents - $refundedCents;
            $totalCents = $this->toMinorUnits($lockedOrder->total_amount, $amountErrorKey);

            if ($isRefund) {
                if ($amountCents > $netReceivedCents) {
                    $this->fail($amountErrorKey, 'Jumlah refund tidak boleh melebihi pembayaran bersih yang sudah diterima.');
                }
                $paymentType = 'refund';
                $refundedCents += $amountCents;
            } else {
                if ($lockedOrder->status === 'dibatalkan') {
                    $this->fail($amountErrorKey, 'Pesanan yang dibatalkan tidak dapat menerima pembayaran baru.');
                }

                if ($amountCents > $totalCents - $netReceivedCents) {
                    $this->fail($amountErrorKey, 'Jumlah pembayaran tidak boleh melebihi sisa tagihan.');
                }

                $paymentType = $netReceivedCents === 0
                    ? ($amountCents === $totalCents ? 'lunas' : 'dp')
                    : 'pelunasan';
                $receivedCents += $amountCents;
            }

            $netReceivedCents = $receivedCents - $refundedCents;
            $payment = $lockedOrder->payments()->create([
                'user_id' => $actor->id,
                'payment_type' => $paymentType,
                'payment_method' => $data['payment_method'],
                'amount' => $this->fromMinorUnits($amountCents),
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $paymentStatus = match (true) {
                $netReceivedCents === 0 && $refundedCents > 0 => 'refund',
                $netReceivedCents >= $totalCents => 'lunas',
                $netReceivedCents > 0 => 'dp_sebagian',
                default => 'belum_dibayar',
            };

            $lockedOrder->update([
                'amount_paid' => $this->fromMinorUnits($netReceivedCents),
                'amount_due' => $this->fromMinorUnits(max(0, $totalCents - $netReceivedCents)),
                'payment_status' => $paymentStatus,
            ]);

            $this->activityLog->log(
                $isRefund ? 'payment.refunded' : 'payment.received',
                ($isRefund ? 'Mencatat refund ' : 'Mencatat pembayaran ')
                    .$this->fromMinorUnits($amountCents)." untuk pesanan {$lockedOrder->order_number}",
                $lockedOrder,
                [
                    'payment_id' => $payment->id,
                    'payment_type' => $paymentType,
                    'payment_method' => $payment->payment_method,
                    'amount' => $payment->amount,
                    'payment_date' => $payment->payment_date,
                ]
            );

            return $payment->load('user:id,name');
        });

        DB::afterCommit(function () use ($payment): void {
            try {
                $this->internalNotifications->recordPaymentRecorded($payment->id);
            } catch (QueryException $exception) {
                Log::error('Payment notification failed after the payment transaction committed.', [
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'exception' => $exception,
                ]);
            }
        });

        return $payment;
    }

    private function toMinorUnits(mixed $amount, string $errorKey): int
    {
        $amount = trim((string) $amount);
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $amount)) {
            $this->fail($errorKey, 'Jumlah transaksi harus berupa angka dengan maksimal dua angka desimal.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function fail(string $errorKey, string $message): never
    {
        throw ValidationException::withMessages([$errorKey => $message]);
    }
}
