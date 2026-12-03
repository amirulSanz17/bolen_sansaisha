<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/Orders/StatusBadge.vue';
import { formatRupiahExact } from '@/utils/currency';
import { Plus, Search, ClipboardList, ShoppingBag, Eye } from 'lucide-vue-next';
import type { Customer, Order } from '@/types';

type ExportFormat = 'xlsx' | 'pdf' | 'csv';

const props = defineProps<{
    orders: {
        data: Order[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    customers: Customer[];
    filters: {
        search?: string;
        type?: string;
        status?: string;
        customer_id?: string | number;
        date_from?: string;
        date_to?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const type = ref(props.filters.type ?? '');
const status = ref(props.filters.status ?? '');
const customerId = ref(props.filters.customer_id ?? '');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');
const exportDateFrom = ref('');
const exportDateTo = ref('');
const exportDateRangeInvalid = computed(
    () => Boolean(exportDateFrom.value && exportDateTo.value && exportDateFrom.value > exportDateTo.value)
);
const canExport = computed(
    () => Boolean(exportDateFrom.value && exportDateTo.value && !exportDateRangeInvalid.value)
);
const exportFormats: { value: ExportFormat; label: string }[] = [
    { value: 'xlsx', label: 'Excel (.xlsx)' },
    { value: 'pdf', label: 'PDF' },
    { value: 'csv', label: 'CSV' },
];

let searchTimer: ReturnType<typeof setTimeout>;

const applyFilters = () => {
    router.get(
        '/orders',
        {
            search: search.value || undefined,
            type: type.value || undefined,
            status: status.value || undefined,
            customer_id: customerId.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 300);
});

watch([type, status, customerId, dateFrom, dateTo], applyFilters);

const resetFilters = () => {
    search.value = '';
    type.value = '';
    status.value = '';
    customerId.value = '';
    dateFrom.value = '';
    dateTo.value = '';
};

const downloadExport = (format: ExportFormat): void => {
    if (!canExport.value) {
        return;
    }

    const params = new URLSearchParams({
        date_from: exportDateFrom.value,
        date_to: exportDateTo.value,
    });

    window.location.assign(`/orders/export/${format}?${params.toString()}`);
};
</script>

<template>
    <AppLayout>
        <Head title="Daftar Pesanan & PO - Bolen Sansaisha" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Daftar Pesanan (POS &amp; Pre-Order)</h1>
                    <p class="text-xs sm:text-sm text-artisan-muted mt-0.5">
                        Cari dan pantau seluruh transaksi penjualan langsung maupun jadwal pre-order.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/pos"
                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-artisan-border bg-white hover:bg-artisan-cream text-artisan-brown text-xs font-bold"
                    >
                        <ShoppingBag class="w-4 h-4 text-artisan-primary" aria-hidden="true" />
                        <span>Kasir POS</span>
                    </Link>

                    <Link
                        href="/orders/create"
                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold shadow-xs"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        <span>Buat Pre-Order (PO)</span>
                    </Link>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div class="lg:col-span-2 relative">
                        <label for="ord-search" class="sr-only">Cari nomor pesanan atau pelanggan</label>
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-artisan-muted">
                            <Search class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <input
                            id="ord-search"
                            v-model="search"
                            type="text"
                            placeholder="Cari no. pesanan, nama, atau HP..."
                            class="w-full pl-9 pr-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        />
                    </div>

                    <div>
                        <label for="ord-type" class="sr-only">Model Penjualan</label>
                        <select
                            id="ord-type"
                            v-model="type"
                            class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                        >
                            <option value="">Semua Model</option>
                            <option value="pos">POS Langsung</option>
                            <option value="po">Pre-Order (PO)</option>
                        </select>
                    </div>

                    <div>
                        <label for="ord-status" class="sr-only">Status Pesanan</label>
                        <select
                            id="ord-status"
                            v-model="status"
                            class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Pending</option>
                            <option value="dikonfirmasi">Dikonfirmasi</option>
                            <option value="diproses">Diproses</option>
                            <option value="siap">Siap Diambil/Kirim</option>
                            <option value="diserahkan">Diserahkan</option>
                            <option value="selesai">Selesai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </div>

                    <div>
                        <label for="ord-date-from" class="sr-only">Tanggal Kirim Dari</label>
                        <input
                            id="ord-date-from"
                            v-model="dateFrom"
                            type="date"
                            aria-label="Tanggal penyerahan dari"
                            class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                        />
                    </div>

                    <div>
                        <label for="ord-date-to" class="sr-only">Tanggal Kirim Sampai</label>
                        <input
                            id="ord-date-to"
                            v-model="dateTo"
                            type="date"
                            aria-label="Tanggal penyerahan sampai"
                            class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="w-full sm:w-64">
                        <label for="ord-customer" class="sr-only">Filter Pelanggan</label>
                        <select
                            id="ord-customer"
                            v-model="customerId"
                            class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                        >
                            <option value="">Semua Pelanggan</option>
                            <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </div>

                    <button
                        type="button"
                        @click="resetFilters"
                        class="text-xs font-semibold text-artisan-primary-hover hover:underline px-2 py-1"
                    >
                        Reset Filter
                    </button>
                </div>
            </div>

            <section aria-labelledby="transaction-export-heading" class="rounded-xl border border-artisan-border bg-white p-4 sm:p-5">
                <div>
                    <h2 id="transaction-export-heading" class="font-serif text-lg font-bold text-artisan-brown">
                        Ekspor laporan transaksi
                    </h2>
                    <p class="mt-1 text-sm text-artisan-brown">
                        Pilih rentang tanggal transaksi. Rentang ini memakai tanggal transaksi, bukan jadwal penyerahan.
                    </p>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="export-date-from" class="mb-1 block text-sm font-semibold text-artisan-brown">
                            Tanggal transaksi dari
                        </label>
                        <input
                            id="export-date-from"
                            v-model="exportDateFrom"
                            type="date"
                            :max="exportDateTo || undefined"
                            required
                            class="min-h-11 w-full rounded-lg border border-artisan-border bg-white px-3 text-sm text-artisan-brown focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                        />
                    </div>
                    <div>
                        <label for="export-date-to" class="mb-1 block text-sm font-semibold text-artisan-brown">
                            Tanggal transaksi sampai
                        </label>
                        <input
                            id="export-date-to"
                            v-model="exportDateTo"
                            type="date"
                            :min="exportDateFrom || undefined"
                            :aria-invalid="exportDateRangeInvalid"
                            :aria-describedby="exportDateRangeInvalid ? 'export-date-range-error' : undefined"
                            required
                            class="min-h-11 w-full rounded-lg border border-artisan-border bg-white px-3 text-sm text-artisan-brown focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                        />
                    </div>
                </div>

                <p
                    v-if="exportDateRangeInvalid"
                    id="export-date-range-error"
                    role="alert"
                    class="mt-2 text-sm font-medium text-artisan-brown"
                >
                    Tanggal akhir harus sama dengan atau setelah tanggal awal.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="format in exportFormats"
                        :key="format.value"
                        type="button"
                        :disabled="!canExport"
                        class="min-h-11 cursor-pointer rounded-lg border border-artisan-primary-hover px-4 py-2 text-sm font-semibold text-artisan-brown transition-colors hover:bg-artisan-cream active:bg-artisan-surface-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover disabled:cursor-not-allowed disabled:bg-artisan-surface-soft disabled:hover:bg-artisan-surface-soft"
                        @click="downloadExport(format.value)"
                    >
                        {{ format.label }}
                    </button>
                </div>
            </section>

            <!-- Empty State -->
            <div v-if="orders.data.length === 0" class="bg-white border border-artisan-border rounded-xl p-8 text-center">
                <ClipboardList class="w-10 h-10 mx-auto text-artisan-muted mb-3" aria-hidden="true" />
                <h2 class="font-serif text-base font-bold text-artisan-brown">Belum ada pesanan yang sesuai</h2>
                <p class="text-xs text-artisan-muted mt-1 mb-4">
                    Buat transaksi POS baru atau catat pesanan Pre-Order pelanggan.
                </p>
                <div class="flex flex-wrap justify-center gap-2">
                    <Link
                        href="/pos"
                        class="min-h-11 inline-flex items-center px-4 py-2 rounded-lg border border-artisan-border bg-artisan-cream text-artisan-brown text-xs font-bold"
                    >
                        Buka Kasir POS
                    </Link>
                    <Link
                        href="/orders/create"
                        class="min-h-11 inline-flex items-center px-4 py-2 rounded-lg bg-artisan-primary text-white text-xs font-bold"
                    >
                        Buat Pre-Order (PO)
                    </Link>
                </div>
            </div>

            <!-- Mobile Cards -->
            <div v-else class="space-y-3 md:hidden">
                <div
                    v-for="ord in orders.data"
                    :key="ord.id"
                    class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs space-y-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-artisan-brown">{{ ord.order_number }}</div>
                            <div class="text-xs text-artisan-muted">
                                {{ ord.customer?.name || 'Pelanggan Umum (Walk-in)' }}
                            </div>
                        </div>
                        <StatusBadge kind="type" :value="ord.type" />
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <StatusBadge kind="order" :value="ord.status" />
                        <StatusBadge kind="payment" :value="ord.payment_status" />
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-artisan-surface-soft text-xs">
                        <div>
                            <span class="text-artisan-muted block text-[11px]">Jadwal Penyerahan</span>
                            <span class="font-semibold text-artisan-brown">
                                {{ ord.delivery_date || ord.order_date }}
                            </span>
                        </div>
                        <div>
                            <span class="text-artisan-muted block text-[11px]">Total Tagihan</span>
                            <span class="font-bold text-artisan-brown">{{ formatRupiahExact(ord.total_amount) }}</span>
                        </div>
                    </div>

                    <Link
                        :href="`/orders/${ord.id}`"
                        class="min-h-11 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-xs font-bold"
                    >
                        <Eye class="w-4 h-4" aria-hidden="true" />
                        <span>Lihat Detail Pesanan</span>
                    </Link>
                </div>
            </div>

            <!-- Desktop Table -->
            <div v-if="orders.data.length > 0" class="hidden md:block bg-white border border-artisan-border rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-artisan-cream border-b border-artisan-border text-artisan-brown font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-4 py-3.5">No. Pesanan</th>
                                <th class="px-4 py-3.5">Model &amp; Pelanggan</th>
                                <th class="px-4 py-3.5">Jadwal Kirim/Ambil</th>
                                <th class="px-4 py-3.5">Status Proses</th>
                                <th class="px-4 py-3.5">Pembayaran</th>
                                <th class="px-4 py-3.5">Total</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-artisan-border">
                            <tr v-for="ord in orders.data" :key="ord.id" class="hover:bg-artisan-cream/60">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-artisan-brown">{{ ord.order_number }}</div>
                                    <div class="text-[11px] text-artisan-muted">{{ ord.items_count ?? 0 }} item paket</div>
                                </td>
                                <td class="px-4 py-4">
                                    <StatusBadge kind="type" :value="ord.type" />
                                    <div class="font-bold text-artisan-brown mt-1">
                                        {{ ord.customer?.name || 'Pelanggan Umum (Walk-in)' }}
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-artisan-brown">
                                    <div class="font-semibold">{{ ord.delivery_date || ord.order_date }}</div>
                                    <div v-if="ord.delivery_time" class="text-[11px] text-artisan-muted">Pukul {{ ord.delivery_time.slice(0, 5) }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <StatusBadge kind="order" :value="ord.status" />
                                </td>
                                <td class="px-4 py-4">
                                    <StatusBadge kind="payment" :value="ord.payment_status" />
                                </td>
                                <td class="px-4 py-4 font-bold text-artisan-brown">
                                    {{ formatRupiahExact(ord.total_amount) }}
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <Link
                                        :href="`/orders/${ord.id}`"
                                        class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-artisan-border text-artisan-brown hover:bg-artisan-cream font-semibold text-xs"
                                    >
                                        <Eye class="w-3.5 h-3.5" aria-hidden="true" />
                                        <span>Detail</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="orders.links.length > 3" class="px-5 py-3 border-t border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <span class="text-xs text-artisan-muted">Total: {{ orders.total }} pesanan</span>
                    <div class="flex gap-1">
                        <Link
                            v-for="(link, i) in orders.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1 rounded text-xs font-semibold',
                                link.active ? 'bg-artisan-primary text-white' : 'text-artisan-brown hover:bg-white',
                                !link.url ? 'opacity-40 pointer-events-none' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
