<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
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
        deliveredOrderCount: number;
    };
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
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <article class="rounded-lg border border-artisan-border bg-white p-5">
                        <p class="text-sm font-semibold text-artisan-muted-contrast">Omzet pesanan diserahkan</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-artisan-brown">{{ formatRupiahExact(summary.revenue) }}</p>
                    </article>
                    <article class="rounded-lg border border-artisan-border bg-artisan-surface-soft p-5">
                        <p class="text-sm font-semibold text-artisan-brown">Pembayaran diterima</p>
                        <p class="mt-2 font-serif text-2xl font-bold text-artisan-brown">{{ formatRupiahExact(summary.receivedPayments) }}</p>
                        <p class="mt-1 text-xs text-artisan-brown">Berdasarkan tanggal penerimaan</p>
                    </article>
                </div>
            </section>

            <section aria-label="Rincian pembayaran" class="grid gap-3 sm:grid-cols-2">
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
            </section>
        </div>
    </AppLayout>
</template>
