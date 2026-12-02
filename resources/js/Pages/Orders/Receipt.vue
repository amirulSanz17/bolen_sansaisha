<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { formatRupiahExact } from '@/utils/currency';
import type { Order, PaymentMethod } from '@/types';

defineProps<{
    order: Order;
}>();

const paymentMethodLabel = (method: PaymentMethod): string => {
    const labels: Record<PaymentMethod, string> = {
        tunai: 'Tunai',
        transfer: 'Transfer bank',
        qris: 'QRIS',
        lainnya: 'Lainnya',
    };

    return labels[method];
};

const paymentTypeLabel = (type: string): string => {
    const labels: Record<string, string> = {
        lunas: 'Pembayaran lunas',
        dp: 'Uang muka (DP)',
        pelunasan: 'Pelunasan',
        refund: 'Refund',
    };

    return labels[type] ?? type;
};

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <main class="receipt-print-root mx-auto w-full max-w-[80mm] p-4 text-artisan-text sm:my-6 sm:p-6">
        <Head :title="`Struk ${order.order_number} - Bolen Sansaisha`" />

        <nav class="receipt-screen-actions mb-4 flex flex-wrap items-center justify-between gap-2">
            <Link
                :href="`/orders/${order.id}`"
                class="min-h-11 inline-flex items-center rounded-lg border border-artisan-border bg-white px-3 text-xs font-bold text-artisan-brown hover:bg-artisan-cream"
            >
                Kembali ke pesanan
            </Link>
            <button
                type="button"
                @click="printReceipt"
                class="min-h-11 rounded-lg bg-artisan-primary px-4 text-xs font-bold text-white hover:bg-artisan-primary-hover"
            >
                Cetak Struk
            </button>
        </nav>

        <article class="rounded-lg border border-artisan-border bg-white p-5 text-xs">
            <header class="border-b border-dashed border-artisan-muted pb-4 text-center">
                <h1 class="font-serif text-lg font-bold text-artisan-brown">Bolen Sansaisha</h1>
                <p class="mt-1 text-artisan-brown">Struk transaksi</p>
                <p class="mt-3 font-bold text-artisan-text">{{ order.order_number }}</p>
                <p class="mt-1 text-artisan-text">Tanggal: {{ order.order_date }}</p>
                <p class="text-artisan-text">Kasir: {{ order.user?.name ?? 'Sistem' }}</p>
            </header>

            <section class="space-y-1 border-b border-dashed border-artisan-muted py-3" aria-label="Informasi pelanggan">
                <p class="font-semibold text-artisan-text">Pelanggan</p>
                <p class="break-words text-artisan-text">{{ order.customer?.name ?? 'Pelanggan Umum (Walk-in)' }}</p>
                <p v-if="order.customer?.phone" class="text-artisan-text">{{ order.customer.phone }}</p>
            </section>

            <section class="space-y-3 border-b border-dashed border-artisan-muted py-3" aria-label="Item pesanan">
                <div v-for="item in order.items" :key="item.id" class="space-y-1">
                    <div class="flex justify-between gap-3">
                        <p class="min-w-0 break-words font-semibold text-artisan-text">
                            {{ item.quantity }} × {{ item.product_name_snapshot }}
                        </p>
                        <p class="shrink-0 text-artisan-text">{{ formatRupiahExact(item.subtotal) }}</p>
                    </div>
                    <p class="text-artisan-text">
                        {{ item.package_name_snapshot }} ({{ item.package_qty_snapshot }} pcs) ·
                        {{ formatRupiahExact(item.unit_price_snapshot) }} / paket
                    </p>
                    <ul v-if="item.is_mix && item.mix_items?.length" class="pl-3 text-artisan-text">
                        <li v-for="mix in item.mix_items" :key="mix.id">
                            {{ mix.quantity }} × {{ mix.product_name_snapshot }}
                        </li>
                    </ul>
                    <p v-if="item.notes" class="break-words text-artisan-text">Catatan: {{ item.notes }}</p>
                </div>
            </section>

            <section class="space-y-1 border-b border-dashed border-artisan-muted py-3" aria-label="Ringkasan tagihan">
                <div class="flex justify-between gap-3">
                    <span>Subtotal</span>
                    <span>{{ formatRupiahExact(order.subtotal) }}</span>
                </div>
                <div v-if="Number(order.discount) > 0" class="flex justify-between gap-3">
                    <span>Diskon</span>
                    <span>-{{ formatRupiahExact(order.discount) }}</span>
                </div>
                <div class="flex justify-between gap-3 pt-1 font-bold">
                    <span>Total</span>
                    <span>{{ formatRupiahExact(order.total_amount) }}</span>
                </div>
            </section>

            <section class="space-y-2 border-b border-dashed border-artisan-muted py-3" aria-label="Pembayaran">
                <p class="font-semibold text-artisan-text">Pembayaran</p>
                <p v-if="!order.payments?.length" role="status" class="text-artisan-text">
                    Belum ada pembayaran yang dicatat.
                </p>
                <div v-for="payment in order.payments" :key="payment.id" class="flex justify-between gap-3">
                    <div class="min-w-0">
                        <p class="break-words">{{ paymentTypeLabel(payment.payment_type) }} · {{ paymentMethodLabel(payment.payment_method) }}</p>
                        <p>{{ payment.payment_date }}</p>
                    </div>
                    <p class="shrink-0">
                        {{ payment.payment_type === 'refund' ? '-' : '' }}{{ formatRupiahExact(payment.amount) }}
                    </p>
                </div>
            </section>

            <footer class="space-y-1 pt-3">
                <div class="flex justify-between gap-3">
                    <span>Diterima bersih</span>
                    <span>{{ formatRupiahExact(order.amount_paid) }}</span>
                </div>
                <div class="flex justify-between gap-3 font-bold">
                    <span>Sisa tagihan</span>
                    <span>{{ formatRupiahExact(order.amount_due) }}</span>
                </div>
                <p class="pt-4 text-center text-artisan-text">Terima kasih telah berbelanja.</p>
            </footer>
        </article>
    </main>
</template>

<style>
@page {
    size: 80mm auto;
    margin: 4mm;
}

@media print {
    body {
        background: #fff !important;
    }

    .receipt-print-root {
        max-width: none !important;
        padding: 0 !important;
    }

    .receipt-screen-actions {
        display: none !important;
    }

    .receipt-print-root article {
        border: 0 !important;
        border-radius: 0 !important;
        padding: 0 !important;
    }
}
</style>
