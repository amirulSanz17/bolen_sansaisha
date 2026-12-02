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
                    <h1 class="font-serif text-2xl font-bold text-[#5C3317]">Laporan Operasional</h1>
                    <p class="mt-1 text-sm text-[#7A6F68]">
                        Omzet mengikuti pesanan yang telah diserahkan. Laporan ini untuk pemantauan operasional, bukan pembukuan pajak.
                    </p>
                </div>
                <Link
                    href="/owner/expenses"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#EADBCE] bg-white px-4 py-2 text-sm font-semibold text-[#5C3317] transition-colors hover:bg-[#FDF8F3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                >
                    Kelola pengeluaran
                </Link>
            </header>

            <form class="grid gap-4 rounded-lg border border-[#EADBCE] bg-white p-5 sm:grid-cols-2 xl:grid-cols-[minmax(13rem,0.8fr)_minmax(12rem,1fr)_minmax(12rem,1fr)_auto]" @submit.prevent="applyFilters">
                <div class="space-y-1.5">
                    <label for="report-period" class="text-sm font-semibold text-[#5C3317]">Periode laporan</label>
                    <select
                        id="report-period"
                        v-model="filterForm.period"
                        class="min-h-[44px] w-full rounded-md border border-[#CDBBAE] bg-white px-3 text-sm text-[#2C2420] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                    >
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                        <option value="custom">Rentang tanggal</option>
                    </select>
                </div>

                <div v-if="filterForm.period !== 'custom'" class="space-y-1.5">
                    <label for="report-date" class="text-sm font-semibold text-[#5C3317]">Tanggal acuan</label>
                    <input
                        id="report-date"
                        v-model="filterForm.date"
                        type="date"
                        required
                        class="min-h-[44px] w-full rounded-md border border-[#CDBBAE] bg-white px-3 text-sm text-[#2C2420] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                    />
                    <p v-if="filterForm.errors.date" class="text-sm text-rose-800" role="alert">{{ filterForm.errors.date }}</p>
                </div>
                <template v-else>
                    <div class="space-y-1.5">
                        <label for="report-start" class="text-sm font-semibold text-[#5C3317]">Dari tanggal</label>
                        <input
                            id="report-start"
                            v-model="filterForm.start_date"
                            type="date"
                            required
                            class="min-h-[44px] w-full rounded-md border border-[#CDBBAE] bg-white px-3 text-sm text-[#2C2420] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                        />
                        <p v-if="filterForm.errors.start_date" class="text-sm text-rose-800" role="alert">{{ filterForm.errors.start_date }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="report-end" class="text-sm font-semibold text-[#5C3317]">Sampai tanggal</label>
                        <input
                            id="report-end"
                            v-model="filterForm.end_date"
                            type="date"
                            required
                            class="min-h-[44px] w-full rounded-md border border-[#CDBBAE] bg-white px-3 text-sm text-[#2C2420] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                        />
                        <p v-if="filterForm.errors.end_date" class="text-sm text-rose-800" role="alert">{{ filterForm.errors.end_date }}</p>
                    </div>
                </template>

                <button
                    type="submit"
                    :disabled="filterForm.processing"
                    class="min-h-[44px] self-end rounded-md bg-[#B35425] px-5 py-2 text-sm font-bold text-white transition-colors hover:bg-[#99431A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#5C3317] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ filterForm.processing ? 'Memuat laporan...' : 'Tampilkan' }}
                </button>
            </form>

            <section aria-labelledby="period-heading" class="space-y-4">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="period-heading" class="font-serif text-lg font-bold text-[#5C3317]">Ringkasan periode</h2>
                        <p class="text-sm text-[#6B5E56]">{{ periodLabel }}, {{ summary.deliveredOrderCount }} pesanan diserahkan</p>
                    </div>
                    <p class="text-xs text-[#6B5E56]">Piutang aktif menunjukkan saldo saat ini, tidak dibatasi periode.</p>
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <article class="rounded-lg border border-[#EADBCE] bg-white p-5">
                        <p class="text-sm font-semibold text-[#6B5E56]">Omzet pesanan diserahkan</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-[#5C3317]">{{ formatRupiahExact(summary.revenue) }}</p>
                    </article>
                    <article class="rounded-lg border border-[#EADBCE] bg-[#F4E9DF] p-5">
                        <p class="text-sm font-semibold text-[#5C3317]">Laba kotor</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-[#5C3317]">{{ formatRupiahExact(summary.grossProfit) }}</p>
                        <p class="mt-1 text-xs text-[#5C3317]">Omzet dikurangi HPP snapshot item</p>
                    </article>
                    <article class="rounded-lg border border-[#B35425] bg-[#B35425] p-5 text-white">
                        <p class="text-sm font-semibold text-white">Estimasi laba operasional</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-white">{{ formatRupiahExact(summary.estimatedOperatingProfit) }}</p>
                        <p class="mt-1 text-xs text-white">Laba kotor dikurangi pengeluaran tercatat</p>
                    </article>
                </div>
            </section>

            <section aria-label="Rincian indikator keuangan" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <article class="rounded-lg border border-[#EADBCE] bg-white p-4">
                    <h3 class="text-sm font-semibold text-[#5C3317]">Pembayaran diterima</h3>
                    <p class="mt-2 text-lg font-bold text-[#2C2420]">{{ formatRupiahExact(summary.receivedPayments) }}</p>
                    <p class="mt-1 text-xs text-[#6B5E56]">Berdasarkan tanggal pembayaran</p>
                </article>
                <article class="rounded-lg border border-[#EADBCE] bg-white p-4">
                    <h3 class="text-sm font-semibold text-[#5C3317]">Refund</h3>
                    <p class="mt-2 text-lg font-bold text-[#2C2420]">{{ formatRupiahExact(summary.refundedPayments) }}</p>
                    <p class="mt-1 text-xs text-[#6B5E56]">Dicatat terpisah dari penerimaan</p>
                </article>
                <article class="rounded-lg border border-[#EADBCE] bg-white p-4">
                    <h3 class="text-sm font-semibold text-[#5C3317]">Pembayaran bersih</h3>
                    <p class="mt-2 text-lg font-bold text-[#2C2420]">{{ formatRupiahExact(summary.netPayments) }}</p>
                    <p class="mt-1 text-xs text-[#6B5E56]">Penerimaan dikurangi refund</p>
                </article>
                <article class="rounded-lg border border-[#EADBCE] bg-white p-4">
                    <h3 class="text-sm font-semibold text-[#5C3317]">Piutang aktif saat ini</h3>
                    <p class="mt-2 text-lg font-bold text-[#2C2420]">{{ formatRupiahExact(summary.currentReceivables) }}</p>
                    <p class="mt-1 text-xs text-[#6B5E56]">Saldo tagihan pesanan yang belum dibatalkan</p>
                </article>
                <article class="rounded-lg border border-[#EADBCE] bg-white p-4">
                    <h3 class="text-sm font-semibold text-[#5C3317]">HPP penjualan</h3>
                    <p class="mt-2 text-lg font-bold text-[#2C2420]">{{ formatRupiahExact(summary.costOfGoods) }}</p>
                    <p class="mt-1 text-xs text-[#6B5E56]">HPP snapshot dikali jumlah item terjual</p>
                </article>
                <article class="rounded-lg border border-[#EADBCE] bg-white p-4">
                    <h3 class="text-sm font-semibold text-[#5C3317]">Pengeluaran operasional</h3>
                    <p class="mt-2 text-lg font-bold text-[#2C2420]">{{ formatRupiahExact(summary.operatingExpenses) }}</p>
                    <p class="mt-1 text-xs text-[#6B5E56]">Tanggal pengeluaran dalam periode</p>
                </article>
            </section>

            <section class="space-y-3 rounded-lg border border-[#EADBCE] bg-white p-5" aria-labelledby="expense-breakdown-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 id="expense-breakdown-heading" class="font-serif text-lg font-bold text-[#5C3317]">Pengeluaran per kategori</h2>
                        <p class="mt-1 text-sm text-[#6B5E56]">Total biaya yang tercatat pada rentang laporan.</p>
                    </div>
                    <Link href="/owner/expenses" class="min-h-[44px] inline-flex items-center rounded-md px-3 text-sm font-semibold text-[#99431A] hover:bg-[#FDF8F3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]">
                        Buka pengeluaran
                    </Link>
                </div>

                <div v-if="expenseCategories.length" class="overflow-x-auto">
                    <table class="w-full min-w-[24rem] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#CDBBAE] text-xs text-[#5C3317]">
                                <th scope="col" class="px-3 py-3 font-bold">Kategori</th>
                                <th scope="col" class="px-3 py-3 text-right font-bold">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EADBCE]">
                            <tr v-for="category in expenseCategories" :key="category.id">
                                <th scope="row" class="px-3 py-3 font-medium text-[#2C2420]">{{ category.name }}</th>
                                <td class="px-3 py-3 text-right font-semibold text-[#5C3317]">{{ formatRupiahExact(category.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="rounded-md bg-[#FDF8F3] p-4 text-sm text-[#5C3317]">
                    Belum ada pengeluaran pada periode ini. Catat pengeluaran untuk melihat rincian kategori.
                </p>
            </section>
        </div>
    </AppLayout>
</template>
