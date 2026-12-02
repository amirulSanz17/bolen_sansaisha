<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/Orders/StatusBadge.vue';
import MixComposerModal from '@/Components/Orders/MixComposerModal.vue';
import { formatRupiahExact } from '@/utils/currency';
import {
    ArrowLeft,
    Calendar,
    UserRound,
    Truck,
    History,
    Edit3,
    Save,
    Printer,
} from 'lucide-vue-next';
import type { Order, OrderItem, Product, ProductPackage, Payment, PaymentMethod } from '@/types';

const props = defineProps<{
    order: Order;
    products: Product[];
    canViewHpp: boolean;
    todayDate: string;
}>();

const statusForm = useForm({
    status: props.order.status,
    notes: '',
});

const submitStatus = () => {
    statusForm.patch(`/orders/${props.order.id}/status`, {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.notes = '';
        },
    });
};

const deliveryForm = useForm({
    delivery_method: props.order.delivery?.delivery_method ?? 'pickup',
    delivery_address: props.order.delivery?.delivery_address ?? '',
    delivery_status: props.order.delivery?.delivery_status ?? 'menunggu',
    notes: props.order.delivery?.notes ?? '',
});

const submitDelivery = () => {
    deliveryForm.patch(`/orders/${props.order.id}/delivery`, {
        preserveScroll: true,
    });
};

const paymentMethods: Array<{ value: PaymentMethod; label: string }> = [
    { value: 'tunai', label: 'Tunai' },
    { value: 'transfer', label: 'Transfer bank' },
    { value: 'qris', label: 'QRIS' },
    { value: 'lainnya', label: 'Lainnya' },
];

const paymentForm = useForm({
    transaction_type: 'payment' as 'payment' | 'refund',
    amount: Number(props.order.amount_due),
    payment_method: 'tunai' as PaymentMethod,
    payment_date: props.todayDate,
    notes: '',
});

const updatePaymentType = () => {
    paymentForm.amount = paymentForm.transaction_type === 'refund'
        ? Number(props.order.amount_paid)
        : Number(props.order.amount_due);
    paymentForm.clearErrors();
};

const submitPayment = () => {
    paymentForm.post(`/orders/${props.order.id}/payments`, {
        preserveScroll: true,
        onSuccess: () => {
            paymentForm.amount = Number(props.order.amount_due);
            paymentForm.notes = '';
        },
    });
};

const paymentTypeLabel = (payment: Payment): string => {
    if (payment.payment_type === 'refund') return 'Refund';
    if (payment.payment_type === 'dp') return 'DP';
    if (payment.payment_type === 'pelunasan') return 'Pelunasan';
    return 'Lunas';
};

const paymentMethodLabel = (method: PaymentMethod): string => {
    return paymentMethods.find((item) => item.value === method)?.label ?? method;
};

// Edit Mix Composition Modal
const editMixOpen = ref(false);
const editingMixItem = ref<OrderItem | null>(null);
const editingMixPkg = ref<ProductPackage | null>(null);
const editingInitialComp = ref<Record<number, number>>({});

const openMixEditor = (item: OrderItem) => {
    editingMixItem.value = item;
    editingMixPkg.value = {
        id: item.package_id,
        name: item.package_name_snapshot,
        quantity: item.package_qty_snapshot,
        allow_mix: true,
        mix_selling_price: item.unit_price_snapshot,
        is_active: true,
        sort_order: 0,
    };

    const comp: Record<number, number> = {};
    for (const m of item.mix_items ?? []) {
        if (m.product_id) {
            comp[m.product_id] = m.quantity;
        }
    }
    editingInitialComp.value = comp;
    editMixOpen.value = true;
};

const handleMixUpdate = ({ composition, notes }: { composition: Record<number, number>; notes: string }) => {
    if (!editingMixItem.value) return;

    router.put(
        `/orders/${props.order.id}/items/${editingMixItem.value.id}/mix`,
        {
            mix_composition: composition,
            notes: notes || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                editMixOpen.value = false;
                editingMixItem.value = null;
            },
        }
    );
};
</script>

<template>
    <AppLayout>
        <Head :title="`Detail Pesanan ${order.order_number} - Bolen Sansaisha`" />

        <div class="max-w-5xl mx-auto space-y-6">
            <!-- Top Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link
                        href="/orders"
                        class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg border border-artisan-border bg-white text-artisan-brown hover:bg-artisan-cream"
                        aria-label="Kembali ke daftar pesanan"
                    >
                        <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="font-serif text-xl sm:text-2xl font-bold text-artisan-brown">{{ order.order_number }}</h1>
                            <StatusBadge kind="type" :value="order.type" />
                        </div>
                        <p class="text-xs text-artisan-muted mt-0.5">
                            Dicatat pada {{ order.order_date }} oleh {{ order.user?.name || 'Sistem' }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <StatusBadge kind="order" :value="order.status" />
                    <StatusBadge kind="payment" :value="order.payment_status" />
                    <StatusBadge v-if="order.delivery" kind="delivery" :value="order.delivery.delivery_status" />
                    <Link
                        :href="`/orders/${order.id}/receipt`"
                        class="min-h-11 inline-flex items-center gap-2 rounded-lg border border-artisan-border bg-white px-3 text-xs font-bold text-artisan-brown hover:bg-artisan-cream"
                    >
                        <Printer class="w-4 h-4" aria-hidden="true" />
                        <span>Cetak Struk</span>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Column: Items & Status History -->
                <div class="lg:col-span-7 space-y-5">
                    <!-- Customer & Schedule Info -->
                    <div class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="flex items-start gap-2.5">
                            <UserRound class="w-4 h-4 text-artisan-primary shrink-0 mt-0.5" aria-hidden="true" />
                            <div>
                                <span class="text-artisan-muted block">Pelanggan</span>
                                <span class="font-bold text-sm text-artisan-brown">
                                    {{ order.customer?.name || 'Pelanggan Umum (Walk-in)' }}
                                </span>
                                <span v-if="order.customer?.phone" class="block text-artisan-muted mt-0.5">
                                    {{ order.customer.phone }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <Calendar class="w-4 h-4 text-artisan-primary shrink-0 mt-0.5" aria-hidden="true" />
                            <div>
                                <span class="text-artisan-muted block">Jadwal Penyerahan</span>
                                <span class="font-bold text-sm text-artisan-brown">
                                    {{ order.delivery_date || order.order_date }}
                                    {{ order.delivery_time ? `(${order.delivery_time.slice(0, 5)})` : '' }}
                                </span>
                            </div>
                        </div>

                        <div v-if="order.notes" class="sm:col-span-2 pt-3 border-t border-artisan-surface-soft">
                            <span class="text-artisan-muted block">Catatan Pesanan:</span>
                            <p class="text-artisan-brown font-medium mt-0.5">{{ order.notes }}</p>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="bg-white border border-artisan-border rounded-xl shadow-xs overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-artisan-border bg-artisan-cream">
                            <h2 class="font-serif text-base font-bold text-artisan-brown">Rincian Item Pesanan</h2>
                        </div>

                        <div class="divide-y divide-artisan-border">
                            <div v-for="item in order.items" :key="item.id" class="p-4 sm:p-5 space-y-2">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-bold text-sm text-artisan-brown">
                                            {{ item.quantity }}&times; {{ item.product_name_snapshot }}
                                        </div>
                                        <div class="text-xs text-artisan-muted">
                                            {{ item.package_name_snapshot }} ({{ item.package_qty_snapshot }} pcs) &bull;
                                            Harga satuan: {{ formatRupiahExact(item.unit_price_snapshot) }}
                                        </div>
                                        <div v-if="canViewHpp && item.hpp_snapshot !== undefined" class="text-[11px] text-artisan-muted mt-0.5">
                                            Snapshot HPP per paket: <strong>{{ formatRupiahExact(item.hpp_snapshot) }}</strong>
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <div class="font-bold text-sm text-artisan-brown">
                                            {{ formatRupiahExact(item.subtotal) }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Mix Composition Breakdown -->
                                <div v-if="item.is_mix && item.mix_items" class="p-3 rounded-lg bg-artisan-cream border border-artisan-border space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-artisan-brown">Komposisi Rasa Paket Mix:</span>
                                        <button
                                            v-if="!['selesai', 'dibatalkan'].includes(order.status)"
                                            type="button"
                                            @click="openMixEditor(item)"
                                            class="text-xs font-bold text-artisan-primary-hover hover:underline inline-flex items-center gap-1"
                                        >
                                            <Edit3 class="w-3.5 h-3.5" aria-hidden="true" />
                                            <span>Ubah Komposisi</span>
                                        </button>
                                    </div>

                                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1 text-xs text-artisan-brown">
                                        <li v-for="m in item.mix_items" :key="m.id">
                                            &bull; {{ m.quantity }}&times; {{ m.product_name_snapshot }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Totals Footer -->
                        <div class="p-5 border-t border-artisan-border bg-artisan-cream space-y-1.5 text-xs">
                            <div class="flex justify-between text-artisan-muted">
                                <span>Subtotal</span>
                                <span class="font-semibold text-artisan-brown">{{ formatRupiahExact(order.subtotal) }}</span>
                            </div>
                            <div v-if="Number(order.discount) > 0" class="flex justify-between text-artisan-muted">
                                <span>Diskon</span>
                                <span class="font-semibold text-rose-700">-{{ formatRupiahExact(order.discount) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-artisan-border text-base font-bold text-artisan-brown">
                                <span>Total Tagihan</span>
                                <span>{{ formatRupiahExact(order.total_amount) }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-artisan-muted pt-1">
                                <span>Sudah Dibayar: {{ formatRupiahExact(order.amount_paid) }}</span>
                                <span class="font-bold text-rose-800">Sisa Tagihan: {{ formatRupiahExact(order.amount_due) }}</span>
                            </div>
                        </div>
                    </div>

                    <section class="bg-white border border-artisan-border rounded-xl shadow-xs overflow-hidden" aria-labelledby="payments-heading">
                        <div class="px-5 py-3.5 border-b border-artisan-border bg-artisan-cream">
                            <h2 id="payments-heading" class="font-serif text-base font-bold text-artisan-brown">Riwayat Pembayaran</h2>
                        </div>
                        <div v-if="!order.payments?.length" class="p-4 text-xs text-artisan-brown">
                            Belum ada pembayaran atau refund yang dicatat.
                        </div>
                        <ul v-else class="divide-y divide-artisan-border">
                            <li v-for="payment in order.payments" :key="payment.id" class="flex flex-wrap items-start justify-between gap-2 p-4 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-artisan-brown">
                                        {{ paymentTypeLabel(payment) }} · {{ paymentMethodLabel(payment.payment_method) }}
                                    </p>
                                    <p class="mt-1 text-artisan-brown">
                                        {{ payment.payment_date }} · Dicatat {{ payment.user?.name ?? 'Sistem' }}
                                    </p>
                                    <p v-if="payment.notes" class="mt-1 break-words text-artisan-brown">{{ payment.notes }}</p>
                                </div>
                                <strong :class="payment.payment_type === 'refund' ? 'text-rose-800' : 'text-artisan-brown'">
                                    {{ payment.payment_type === 'refund' ? '-' : '' }}{{ formatRupiahExact(payment.amount) }}
                                </strong>
                            </li>
                        </ul>
                    </section>

                    <!-- Status & Change History -->
                    <div class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs space-y-4">
                        <h2 class="font-serif text-base font-bold text-artisan-brown flex items-center gap-2">
                            <History class="w-4 h-4 text-artisan-primary" aria-hidden="true" />
                            <span>Riwayat Status &amp; Perubahan</span>
                        </h2>

                        <div class="space-y-3">
                            <div
                                v-for="hist in order.status_histories"
                                :key="hist.id"
                                class="p-3 rounded-lg bg-artisan-cream border border-artisan-border text-xs space-y-1"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold text-artisan-brown">
                                        {{ hist.old_status ? `${hist.old_status} → ${hist.new_status}` : `Dibuat (${hist.new_status})` }}
                                    </span>
                                    <span class="text-[11px] text-artisan-muted">
                                        {{ hist.user?.name || 'Sistem' }}
                                    </span>
                                </div>
                                <p v-if="hist.notes" class="text-artisan-brown">{{ hist.notes }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Process Status & Delivery Management -->
                <div class="lg:col-span-5 space-y-5">
                    <section
                        v-if="order.status !== 'dibatalkan' || Number(order.amount_paid) > 0"
                        class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs space-y-4"
                        aria-labelledby="payment-form-heading"
                    >
                        <div>
                            <h2 id="payment-form-heading" class="font-serif text-base font-bold text-artisan-brown">
                                Pembayaran &amp; Refund
                            </h2>
                            <p class="mt-1 text-xs text-artisan-brown">
                                Sisa tagihan: <strong>{{ formatRupiahExact(order.amount_due) }}</strong>
                            </p>
                        </div>

                        <form @submit.prevent="submitPayment" class="space-y-3">
                            <div>
                                <label for="payment-transaction-type" class="block text-xs font-semibold text-artisan-brown mb-1">Jenis transaksi</label>
                                <select
                                    id="payment-transaction-type"
                                    v-model="paymentForm.transaction_type"
                                    @change="updatePaymentType"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                >
                                    <option value="payment" :disabled="order.status === 'dibatalkan' || Number(order.amount_due) <= 0">
                                        Catat pembayaran
                                    </option>
                                    <option v-if="Number(order.amount_paid) > 0" value="refund">Catat refund</option>
                                </select>
                                <p v-if="paymentForm.errors.transaction_type" role="alert" class="mt-1 text-xs text-rose-800">
                                    {{ paymentForm.errors.transaction_type }}
                                </p>
                            </div>

                            <div>
                                <label for="payment-amount" class="block text-xs font-semibold text-artisan-brown mb-1">Jumlah (Rp)</label>
                                <input
                                    id="payment-amount"
                                    v-model.number="paymentForm.amount"
                                    type="number"
                                    min="0.01"
                                    :max="paymentForm.transaction_type === 'refund' ? Number(order.amount_paid) : Number(order.amount_due)"
                                    step="0.01"
                                    required
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                    aria-describedby="payment-amount-error"
                                />
                                <p v-if="paymentForm.errors.amount" id="payment-amount-error" role="alert" class="mt-1 text-xs text-rose-800">
                                    {{ paymentForm.errors.amount }}
                                </p>
                            </div>

                            <div>
                                <label for="payment-method" class="block text-xs font-semibold text-artisan-brown mb-1">Metode pembayaran</label>
                                <select
                                    id="payment-method"
                                    v-model="paymentForm.payment_method"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                >
                                    <option v-for="method in paymentMethods" :key="method.value" :value="method.value">
                                        {{ method.label }}
                                    </option>
                                </select>
                                <p v-if="paymentForm.errors.payment_method" role="alert" class="mt-1 text-xs text-rose-800">
                                    {{ paymentForm.errors.payment_method }}
                                </p>
                            </div>

                            <div>
                                <label for="payment-date" class="block text-xs font-semibold text-artisan-brown mb-1">Tanggal transaksi</label>
                                <input
                                    id="payment-date"
                                    v-model="paymentForm.payment_date"
                                    type="date"
                                    required
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                />
                                <p v-if="paymentForm.errors.payment_date" role="alert" class="mt-1 text-xs text-rose-800">
                                    {{ paymentForm.errors.payment_date }}
                                </p>
                            </div>

                            <div>
                                <label for="payment-notes" class="block text-xs font-semibold text-artisan-brown mb-1">
                                    Catatan{{ paymentForm.transaction_type === 'refund' ? ' / alasan refund (wajib)' : ' (opsional)' }}
                                </label>
                                <textarea
                                    id="payment-notes"
                                    v-model="paymentForm.notes"
                                    rows="2"
                                    maxlength="1000"
                                    class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                ></textarea>
                                <p v-if="paymentForm.errors.notes" role="alert" class="mt-1 text-xs text-rose-800">
                                    {{ paymentForm.errors.notes }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="paymentForm.processing || (paymentForm.transaction_type === 'payment' && Number(order.amount_due) <= 0)"
                                class="min-h-11 w-full rounded-lg bg-artisan-primary px-4 py-2.5 text-xs font-bold text-white hover:bg-artisan-primary-hover disabled:opacity-50"
                            >
                                {{ paymentForm.processing ? 'Menyimpan transaksi...' : paymentForm.transaction_type === 'refund' ? 'Simpan Refund' : 'Simpan Pembayaran' }}
                            </button>
                        </form>
                    </section>

                    <!-- Process Status Updater -->
                    <div class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs space-y-4">
                        <h2 class="font-serif text-base font-bold text-artisan-brown">Perbarui Status Proses</h2>

                        <form @submit.prevent="submitStatus" class="space-y-3">
                            <div>
                                <label for="st-select" class="block text-xs font-semibold text-artisan-brown mb-1">Status Pesanan</label>
                                <select
                                    id="st-select"
                                    v-model="statusForm.status"
                                    :disabled="order.status === 'dibatalkan'"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg disabled:opacity-60"
                                >
                                    <option value="pending">Pending</option>
                                    <option value="dikonfirmasi">Dikonfirmasi</option>
                                    <option value="diproses">Diproses</option>
                                    <option value="siap">Siap Diambil / Dikirim</option>
                                    <option value="diserahkan">Diserahkan</option>
                                    <option value="selesai">Selesai</option>
                                    <option value="dibatalkan">Dibatalkan</option>
                                </select>
                            </div>

                            <div>
                                <label for="st-notes" class="block text-xs font-semibold text-artisan-brown mb-1">Catatan Perubahan (Opsional)</label>
                                <input
                                    id="st-notes"
                                    v-model="statusForm.notes"
                                    type="text"
                                    placeholder="Keterangan proses atau alasan pembatalan"
                                    class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="statusForm.processing || order.status === 'dibatalkan'"
                                class="min-h-11 w-full py-2.5 px-4 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center justify-center gap-2 disabled:opacity-50"
                            >
                                <Save class="w-4 h-4" aria-hidden="true" />
                                <span>Simpan Status Pesanan</span>
                            </button>
                        </form>
                    </div>

                    <!-- Delivery Status Updater -->
                    <div class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs space-y-4">
                        <h2 class="font-serif text-base font-bold text-artisan-brown flex items-center gap-2">
                            <Truck class="w-4 h-4 text-artisan-primary" aria-hidden="true" />
                            <span>Informasi Penyerahan</span>
                        </h2>

                        <form @submit.prevent="submitDelivery" class="space-y-3">
                            <div>
                                <label for="del-method" class="block text-xs font-semibold text-artisan-brown mb-1">Metode Penyerahan</label>
                                <select
                                    id="del-method"
                                    v-model="deliveryForm.delivery_method"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                >
                                    <option value="pickup">Ambil di Tempat (Pickup)</option>
                                    <option value="delivery">Kirim ke Alamat (Delivery)</option>
                                </select>
                            </div>

                            <div>
                                <label for="del-status" class="block text-xs font-semibold text-artisan-brown mb-1">Status Penyerahan</label>
                                <select
                                    id="del-status"
                                    v-model="deliveryForm.delivery_status"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                >
                                    <option value="menunggu">Menunggu Penyerahan</option>
                                    <option value="siap">Siap Diserahkan</option>
                                    <option value="selesai">Sudah Diserahkan</option>
                                </select>
                            </div>

                            <div v-if="deliveryForm.delivery_method === 'delivery'">
                                <label for="del-addr" class="block text-xs font-semibold text-artisan-brown mb-1">Alamat Pengiriman</label>
                                <textarea
                                    id="del-addr"
                                    v-model="deliveryForm.delivery_address"
                                    rows="2"
                                    class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                ></textarea>
                            </div>

                            <div>
                                <label for="del-notes" class="block text-xs font-semibold text-artisan-brown mb-1">Catatan Penyerahan</label>
                                <input
                                    id="del-notes"
                                    v-model="deliveryForm.notes"
                                    type="text"
                                    placeholder="Nama kurir / penerima"
                                    class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="deliveryForm.processing"
                                class="min-h-11 w-full py-2.5 px-4 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-xs font-bold inline-flex items-center justify-center gap-2"
                            >
                                <Save class="w-4 h-4" aria-hidden="true" />
                                <span>Perbarui Penyerahan</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <MixComposerModal
            :open="editMixOpen"
            :pkg="editingMixPkg"
            :products="products"
            :initial-composition="editingInitialComp"
            :show-notes-field="true"
            confirm-label="Simpan Perubahan Komposisi"
            @close="editMixOpen = false"
            @confirm="handleMixUpdate"
        />
    </AppLayout>
</template>
