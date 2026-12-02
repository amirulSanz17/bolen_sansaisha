<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact } from '@/utils/currency';

type ReportPeriod = 'daily' | 'weekly' | 'monthly' | 'yearly' | 'custom';

interface ReportProps {
    filters: {
        period: ReportPeriod;
        date: string;
        start_date: string;
        end_date: string;
    };
    periodStart: string;
    periodEnd: string;
    summary: {
        revenue: number;
        receivedPayments: number;
        refundedPayments: number;
        netPayments: number;
        currentReceivables: number;
        costOfGoods: number;
        grossProfit: number;
        operatingExpenses: number;
        estimatedOperatingProfit: number;
        deliveredOrderCount: number;
    };
    expenseCategories: Array<{ id: number; name: string; total: number }>;
}

const props = defineProps<ReportProps>();

const filterForm = useForm({
    period: props.filters.period,
    date: props.filters.date,
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
});

const periodLabel = computed(() => {
    if (props.periodStart === props.periodEnd) {
        return props.periodStart;
    }

    return `${props.periodStart} sampai ${props.periodEnd}`;
});

function applyFilters(): void {
    filterForm.get('/owner/reports', {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Laporan Operasional - Bolen Sansaisha" />

        <div class="space-y-6">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Laporan Operasional</h1>
                    <p class="mt-1 text-sm text-artisan-muted">
                        Omzet mengikuti pesanan yang telah diserahkan. Laporan ini untuk pemantauan operasional, bukan pembukuan pajak.
                    </p>
                </div>
                <Link
                    href="/owner/expenses"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-artisan-border bg-white px-4 py-2 text-sm font-semibold text-artisan-brown transition-colors hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                >
                    Kelola pengeluaran
                </Link>
            </header>

            <form class="grid gap-4 rounded-lg border border-artisan-border bg-white p-5 sm:grid-cols-2 xl:grid-cols-[minmax(13rem,0.8fr)_minmax(12rem,1fr)_minmax(12rem,1fr)_auto]" @submit.prevent="applyFilters">
                <div class="space-y-1.5">
                    <label for="report-period" class="text-sm font-semibold text-artisan-brown">Periode laporan</label>
                    <select
                        id="report-period"
                        v-model="filterForm.period"
                        class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                    >
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                        <option value="custom">Rentang tanggal</option>
                    </select>
                </div>

                <div v-if="filterForm.period !== 'custom'" class="space-y-1.5">
                    <label for="report-date" class="text-sm font-semibold text-artisan-brown">Tanggal acuan</label>
                    <input
                        id="report-date"
                        v-model="filterForm.date"
                        type="date"
                        required
                        class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                    />
                    <p v-if="filterForm.errors.date" class="text-sm text-rose-800" role="alert">{{ filterForm.errors.date }}</p>
                </div>
                <template v-else>
                    <div class="space-y-1.5">
                        <label for="report-start" class="text-sm font-semibold text-artisan-brown">Dari tanggal</label>
                        <input
                            id="report-start"
                            v-model="filterForm.start_date"
                            type="date"
                            required
                            class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                        />
                        <p v-if="filterForm.errors.start_date" class="text-sm text-rose-800" role="alert">{{ filterForm.errors.start_date }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="report-end" class="text-sm font-semibold text-artisan-brown">Sampai tanggal</label>
                        <input
                            id="report-end"
                            v-model="filterForm.end_date"
                            type="date"
                            required
                            class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                        />
                        <p v-if="filterForm.errors.end_date" class="text-sm text-rose-800" role="alert">{{ filterForm.errors.end_date }}</p>
                    </div>
                </template>

                <button
                    type="submit"
                    :disabled="filterForm.processing"
                    class="min-h-11 self-end rounded-md bg-artisan-primary px-5 py-2 text-sm font-bold text-white transition-colors hover:bg-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-brown disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ filterForm.processing ? 'Memuat laporan...' : 'Tampilkan' }}
                </button>
            </form>

            <section aria-labelledby="period-heading" class="space-y-4">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="period-heading" class="font-serif text-lg font-bold text-artisan-brown">Ringkasan periode</h2>
                        <p class="text-sm text-artisan-muted-contrast">{{ periodLabel }}, {{ summary.deliveredOrderCount }} pesanan diserahkan</p>
                    </div>
                    <p class="text-xs text-artisan-muted-contrast">Piutang aktif menunjukkan saldo saat ini, tidak dibatasi periode.</p>
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <article class="rounded-lg border border-artisan-border bg-white p-5">
                        <p class="text-sm font-semibold text-artisan-muted-contrast">Omzet pesanan diserahkan</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-artisan-brown">{{ formatRupiahExact(summary.revenue) }}</p>
                    </article>
                    <article class="rounded-lg border border-artisan-border bg-artisan-surface-soft p-5">
                        <p class="text-sm font-semibold text-artisan-brown">Laba kotor</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-artisan-brown">{{ formatRupiahExact(summary.grossProfit) }}</p>
                        <p class="mt-1 text-xs text-artisan-brown">Omzet dikurangi HPP snapshot item</p>
                    </article>
                    <article class="rounded-lg border border-artisan-primary bg-artisan-primary p-5 text-white">
                        <p class="text-sm font-semibold text-white">Estimasi laba operasional</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-white">{{ formatRupiahExact(summary.estimatedOperatingProfit) }}</p>
                        <p class="mt-1 text-xs text-white">Laba kotor dikurangi pengeluaran tercatat</p>
                    </article>
                </div>
            </section>

            <section aria-label="Rincian indikator keuangan" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <article class="rounded-lg border border-artisan-border bg-white p-4">
                    <h3 class="text-sm font-semibold text-artisan-brown">Pembayaran diterima</h3>
                    <p class="mt-2 text-lg font-bold text-artisan-text">{{ formatRupiahExact(summary.receivedPayments) }}</p>
                    <p class="mt-1 text-xs text-artisan-muted-contrast">Berdasarkan tanggal pembayaran</p>
                </article>
                <article class="rounded-lg border border-artisan-border bg-white p-4">
                    <h3 class="text-sm font-semibold text-artisan-brown">Refund</h3>
                    <p class="mt-2 text-lg font-bold text-artisan-text">{{ formatRupiahExact(summary.refundedPayments) }}</p>
                    <p class="mt-1 text-xs text-artisan-muted-contrast">Dicatat terpisah dari penerimaan</p>
                </article>
                <article class="rounded-lg border border-artisan-border bg-white p-4">
                    <h3 class="text-sm font-semibold text-artisan-brown">Pembayaran bersih</h3>
                    <p class="mt-2 text-lg font-bold text-artisan-text">{{ formatRupiahExact(summary.netPayments) }}</p>
                    <p class="mt-1 text-xs text-artisan-muted-contrast">Penerimaan dikurangi refund</p>
                </article>
                <article class="rounded-lg border border-artisan-border bg-white p-4">
                    <h3 class="text-sm font-semibold text-artisan-brown">Piutang aktif saat ini</h3>
                    <p class="mt-2 text-lg font-bold text-artisan-text">{{ formatRupiahExact(summary.currentReceivables) }}</p>
                    <p class="mt-1 text-xs text-artisan-muted-contrast">Saldo tagihan pesanan yang belum dibatalkan</p>
                </article>
                <article class="rounded-lg border border-artisan-border bg-white p-4">
                    <h3 class="text-sm font-semibold text-artisan-brown">HPP penjualan</h3>
                    <p class="mt-2 text-lg font-bold text-artisan-text">{{ formatRupiahExact(summary.costOfGoods) }}</p>
                    <p class="mt-1 text-xs text-artisan-muted-contrast">HPP snapshot dikali jumlah item terjual</p>
                </article>
                <article class="rounded-lg border border-artisan-border bg-white p-4">
                    <h3 class="text-sm font-semibold text-artisan-brown">Pengeluaran operasional</h3>
                    <p class="mt-2 text-lg font-bold text-artisan-text">{{ formatRupiahExact(summary.operatingExpenses) }}</p>
                    <p class="mt-1 text-xs text-artisan-muted-contrast">Tanggal pengeluaran dalam periode</p>
                </article>
            </section>

            <section class="space-y-3 rounded-lg border border-artisan-border bg-white p-5" aria-labelledby="expense-breakdown-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 id="expense-breakdown-heading" class="font-serif text-lg font-bold text-artisan-brown">Pengeluaran per kategori</h2>
                        <p class="mt-1 text-sm text-artisan-muted-contrast">Total biaya yang tercatat pada rentang laporan.</p>
                    </div>
                    <Link href="/owner/expenses" class="min-h-11 inline-flex items-center rounded-md px-3 text-sm font-semibold text-artisan-primary-hover hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover">
                        Buka pengeluaran
                    </Link>
                </div>

                <div v-if="expenseCategories.length" class="overflow-x-auto">
                    <table class="w-full min-w-[24rem] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-artisan-border-warm text-xs text-artisan-brown">
                                <th scope="col" class="px-3 py-3 font-bold">Kategori</th>
                                <th scope="col" class="px-3 py-3 text-right font-bold">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-artisan-border">
                            <tr v-for="category in expenseCategories" :key="category.id">
                                <th scope="row" class="px-3 py-3 font-medium text-artisan-text">{{ category.name }}</th>
                                <td class="px-3 py-3 text-right font-semibold text-artisan-brown">{{ formatRupiahExact(category.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="rounded-md bg-artisan-cream p-4 text-sm text-artisan-brown">
                    Belum ada pengeluaran pada periode ini. Catat pengeluaran untuk melihat rincian kategori.
                </p>
            </section>
        </div>
    </AppLayout>
</template>
