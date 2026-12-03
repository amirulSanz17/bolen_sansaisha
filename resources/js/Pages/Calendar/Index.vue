<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { CalendarDay, CalendarOrder, PageProps } from '@/types';

type CalendarView = 'day' | 'week' | 'month';

const props = defineProps<{
    view: CalendarView;
    selectedDate: string;
    periodStart: string;
    periodEnd: string;
    todayDate: string;
    previousDate: string;
    nextDate: string;
    days: CalendarDay[];
}>();

const page = usePage<PageProps & { errors?: Record<string, string> }>();
const navigationLoading = ref(false);
const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const views: { value: CalendarView; label: string }[] = [
    { value: 'day', label: 'Hari' },
    { value: 'week', label: 'Minggu' },
    { value: 'month', label: 'Bulan' },
];
const ordersByDate = computed(() => props.days.filter((day) => day.orders.length > 0));
const hasOrders = computed(() => ordersByDate.value.length > 0);
const dateError = computed(() => page.props.errors?.date);

const removeStartListener = router.on('start', () => {
    navigationLoading.value = true;
});
const removeFinishListener = router.on('finish', () => {
    navigationLoading.value = false;
});

onUnmounted(() => {
    removeStartListener();
    removeFinishListener();
});

const formatDate = (date: string, options: Intl.DateTimeFormatOptions = {}): string => {
    return new Intl.DateTimeFormat('id-ID', options).format(new Date(`${date}T00:00:00`));
};

const periodLabel = computed(() => {
    if (props.view === 'day') {
        return formatDate(props.selectedDate, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    if (props.view === 'week') {
        return `${formatDate(props.periodStart, { day: 'numeric', month: 'short' })} - ${formatDate(props.periodEnd, {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        })}`;
    }

    return formatDate(props.selectedDate, { month: 'long', year: 'numeric' });
});

const statusLabels: Record<string, string> = {
    pending: 'Menunggu konfirmasi',
    dikonfirmasi: 'Dikonfirmasi',
    diproses: 'Diproses',
    siap: 'Siap diserahkan',
    diserahkan: 'Diserahkan',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
};

const paymentLabels: Record<string, string> = {
    belum_dibayar: 'Belum dibayar',
    dp_sebagian: 'DP / sebagian',
    lunas: 'Lunas',
    refund: 'Refund',
};

const orderTypeLabels: Record<CalendarOrder['type'], string> = {
    pos: 'POS',
    po: 'PO',
};

const formatTime = (time: string | null): string => {
    return time ? time.slice(0, 5) : 'Waktu belum diatur';
};

const handleDateChange = (event: Event): void => {
    const target = event.target;

    if (target instanceof HTMLInputElement && target.value) {
        router.get('/calendar', {
            view: props.view,
            date: target.value,
        }, {
            preserveScroll: true,
        });
    }
};

const dayLink = (date: string): string => `/calendar?view=day&date=${date}`;
const viewLink = (view: CalendarView): string => `/calendar?view=${view}&date=${props.selectedDate}`;
</script>

<template>
    <AppLayout>
        <Head title="Kalender Pesanan - Bolen Sansaisha" />

        <div class="space-y-5" :aria-busy="navigationLoading">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-sm font-semibold text-artisan-primary-hover">
                        <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        Jadwal penyerahan
                    </div>
                    <h1 class="mt-1 font-serif text-2xl font-bold text-artisan-brown sm:text-3xl">
                        Kalender Pesanan
                    </h1>
                    <p v-if="view !== 'day'" class="mt-1 text-sm text-artisan-brown">
                        {{ periodLabel }}
                    </p>
                </div>

                <nav aria-label="Tampilan kalender" class="flex min-h-11 w-fit rounded-lg border border-artisan-primary-hover bg-white p-1">
                    <Link
                        v-for="option in views"
                        :key="option.value"
                        :href="viewLink(option.value)"
                        :aria-current="view === option.value ? 'page' : undefined"
                        :class="[
                            'inline-flex min-h-[40px] items-center justify-center rounded-md px-3 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover',
                            view === option.value
                                ? 'bg-artisan-primary text-white'
                                : 'text-artisan-brown hover:bg-artisan-cream active:bg-artisan-surface-soft',
                        ]"
                    >
                        {{ option.label }}
                    </Link>
                </nav>
            </header>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-artisan-border bg-white p-3 sm:p-4">
                <div class="flex min-h-11 flex-1 items-center justify-between gap-1 sm:flex-none sm:justify-start sm:gap-3">
                    <Link
                        :href="`/calendar?view=${view}&date=${previousDate}`"
                        aria-label="Periode sebelumnya"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1 rounded-md px-2 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream active:bg-artisan-surface-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover sm:px-3"
                    >
                        <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </Link>
                    <Link
                        :href="`/calendar?view=${view}&date=${todayDate}`"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-artisan-primary-hover px-4 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream active:bg-artisan-surface-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                    >
                        Hari ini
                    </Link>
                    <Link
                        :href="`/calendar?view=${view}&date=${nextDate}`"
                        aria-label="Periode berikutnya"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1 rounded-md px-2 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream active:bg-artisan-surface-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover sm:px-3"
                    >
                        <span class="hidden sm:inline">Berikutnya</span>
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
                <div class="w-full sm:w-auto sm:min-w-48">
                    <label for="calendar-date" class="mb-1 block text-xs font-semibold text-artisan-brown">
                        Pilih tanggal
                    </label>
                    <input
                        id="calendar-date"
                        type="date"
                        :value="selectedDate"
                        :aria-invalid="dateError ? 'true' : undefined"
                        :aria-describedby="dateError ? 'calendar-date-error' : undefined"
                        @change="handleDateChange"
                        class="min-h-11 w-full rounded-md border border-artisan-border-strong bg-artisan-cream px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover sm:w-48"
                    />
                </div>
            </div>

            <div v-if="view === 'day'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-artisan-border bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-artisan-muted">Tanggal penyerahan</p>
                    <p class="mt-1 font-serif text-lg font-bold text-artisan-brown">{{ periodLabel }}</p>
                </div>
                <div class="rounded-xl border border-artisan-primary-hover bg-artisan-cream p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-artisan-brown">Jumlah pesanan</p>
                    <p class="mt-1 font-serif text-lg font-bold text-artisan-brown">
                        {{ days[0]?.orders.length ?? 0 }} pesanan
                    </p>
                </div>
            </div>

            <p v-if="navigationLoading" role="status" aria-live="polite" class="text-sm font-medium text-artisan-brown">
                Memuat jadwal pesanan...
            </p>
            <p v-if="dateError" id="calendar-date-error" role="alert" class="rounded-lg border border-artisan-primary-hover bg-white p-3 text-sm font-medium text-artisan-brown">
                {{ dateError }}
            </p>

            <section v-if="view === 'month'" aria-label="Kalender bulanan" class="overflow-hidden rounded-xl border border-artisan-border bg-white">
                <div class="grid grid-cols-7 border-b border-artisan-border bg-artisan-surface-soft">
                    <div
                        v-for="weekday in weekdays"
                        :key="weekday"
                        class="px-1 py-3 text-center text-xs font-bold text-artisan-brown sm:text-sm"
                    >
                        {{ weekday }}
                    </div>
                </div>
                <div class="grid grid-cols-7">
                    <Link
                        v-for="day in days"
                        :key="day.date"
                        :href="dayLink(day.date)"
                        :aria-current="day.date === selectedDate ? 'date' : undefined"
                        :aria-label="`Buka jadwal ${formatDate(day.date, { day: 'numeric', month: 'long', year: 'numeric' })}, ${day.orders.length} pesanan`"
                        :class="[
                            'flex min-h-[58px] min-w-0 flex-col items-center justify-center gap-1 border-b border-r border-artisan-border px-1 py-2 text-sm transition-colors hover:bg-artisan-cream active:bg-artisan-surface-soft focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-artisan-primary-hover sm:min-h-[76px] sm:items-start sm:justify-start sm:p-2',
                            day.isToday ? 'bg-artisan-surface-soft font-bold' : 'bg-white',
                            day.isCurrentMonth ? 'text-artisan-brown' : 'text-artisan-muted',
                            day.date === selectedDate ? 'ring-2 ring-inset ring-artisan-primary' : '',
                        ]"
                    >
                        <span class="font-bold">{{ day.day }}</span>
                        <span
                            :class="[
                                'inline-flex max-w-full items-center rounded px-1 py-0.5 text-[9px] font-semibold leading-3 sm:text-[11px]',
                                day.orders.length
                                    ? 'bg-artisan-primary text-white'
                                    : 'bg-artisan-surface-soft text-artisan-brown',
                            ]"
                        >
                            <span class="sm:hidden">{{ day.orders.length }}</span>
                            <span class="hidden sm:inline">{{ day.orders.length }} pesanan</span>
                        </span>
                    </Link>
                </div>
            </section>

            <section v-if="view === 'week'" class="space-y-3" aria-label="Agenda mingguan">
                <article
                    v-for="day in days"
                    :key="day.date"
                    :class="[
                        'rounded-xl border p-4 sm:p-5',
                        day.isToday ? 'border-artisan-primary-hover bg-artisan-cream' : 'border-artisan-border bg-white',
                    ]"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-serif text-lg font-bold text-artisan-brown">
                                {{ formatDate(day.date, { weekday: 'long', day: 'numeric', month: 'long' }) }}
                            </h2>
                            <p class="mt-1 text-sm font-semibold text-artisan-brown">
                                {{ day.orders.length }} pesanan
                            </p>
                        </div>
                        <Link
                            :href="dayLink(day.date)"
                            class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-semibold text-artisan-brown underline decoration-artisan-primary underline-offset-4 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                        >
                            Lihat hari
                        </Link>
                    </div>
                    <p v-if="!day.orders.length" class="mt-2 text-sm text-artisan-brown">Belum ada pesanan.</p>
                    <ul v-else class="mt-2 divide-y divide-artisan-border">
                        <li v-for="order in day.orders" :key="order.id" class="flex flex-col gap-2 py-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <Link
                                    :href="`/orders/${order.id}`"
                                    class="font-semibold text-artisan-brown underline decoration-artisan-primary underline-offset-4 hover:text-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                >
                                    {{ order.order_number }}
                                </Link>
                                <p class="mt-1 break-words text-sm text-artisan-brown">
                                    {{ order.customer_name }} · {{ orderTypeLabels[order.type] }} · {{ formatTime(order.delivery_time) }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <span class="rounded-md border border-artisan-primary-hover px-2 py-1 font-semibold text-artisan-brown">
                                    {{ statusLabels[order.status] || order.status }}
                                </span>
                                <span class="rounded-md border border-artisan-muted px-2 py-1 font-semibold text-artisan-brown">
                                    {{ paymentLabels[order.payment_status] || order.payment_status }}
                                </span>
                            </div>
                        </li>
                    </ul>
                </article>
            </section>

            <section v-if="view === 'day'" class="rounded-xl border border-artisan-border bg-white p-4 sm:p-6" aria-label="Agenda harian">
                <ul v-if="days[0]?.orders.length" class="divide-y divide-artisan-border">
                    <li v-for="order in days[0].orders" :key="order.id" class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <Link
                                :href="`/orders/${order.id}`"
                                class="font-semibold text-artisan-brown underline decoration-artisan-primary underline-offset-4 hover:text-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            >
                                {{ order.order_number }}
                            </Link>
                            <p class="mt-1 break-words text-sm text-artisan-brown">
                                {{ order.customer_name }} · {{ orderTypeLabels[order.type] }} · {{ formatTime(order.delivery_time) }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span class="rounded-md border border-artisan-primary-hover px-2 py-1 font-semibold text-artisan-brown">
                                {{ statusLabels[order.status] || order.status }}
                            </span>
                            <span class="rounded-md border border-artisan-muted px-2 py-1 font-semibold text-artisan-brown">
                                {{ paymentLabels[order.payment_status] || order.payment_status }}
                            </span>
                        </div>
                    </li>
                </ul>
                <p v-else class="rounded-lg bg-artisan-cream p-4 text-sm text-artisan-brown">
                    Tidak ada pesanan aktif pada tanggal ini.
                </p>
            </section>

            <section v-if="view === 'month'" aria-labelledby="month-agenda-heading" class="rounded-xl border border-artisan-border bg-white p-4 sm:p-6">
                <h2 id="month-agenda-heading" class="font-serif text-lg font-bold text-artisan-brown">
                    Agenda bulan ini
                </h2>
                <div v-if="hasOrders" class="mt-3 space-y-4">
                    <div v-for="day in ordersByDate" :key="day.date">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="font-semibold text-artisan-brown">
                                {{ formatDate(day.date, { weekday: 'long', day: 'numeric', month: 'long' }) }}
                            </h3>
                            <span class="text-sm font-semibold text-artisan-brown">{{ day.orders.length }} pesanan</span>
                        </div>
                        <ul class="mt-1 divide-y divide-artisan-border">
                            <li v-for="order in day.orders" :key="order.id" class="flex flex-col gap-2 py-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <Link
                                        :href="`/orders/${order.id}`"
                                        class="font-semibold text-artisan-brown underline decoration-artisan-primary underline-offset-4 hover:text-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                    >
                                        {{ order.order_number }}
                                    </Link>
                                    <p class="mt-1 break-words text-sm text-artisan-brown">
                                        {{ order.customer_name }} · {{ orderTypeLabels[order.type] }} · {{ formatTime(order.delivery_time) }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2 text-xs">
                                    <span class="rounded-md border border-artisan-primary-hover px-2 py-1 font-semibold text-artisan-brown">
                                        {{ statusLabels[order.status] || order.status }}
                                    </span>
                                    <span class="rounded-md border border-artisan-muted px-2 py-1 font-semibold text-artisan-brown">
                                        {{ paymentLabels[order.payment_status] || order.payment_status }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
                <p v-else class="mt-3 rounded-lg bg-artisan-cream p-4 text-sm text-artisan-brown">
                    Belum ada pesanan aktif pada bulan ini. Pesanan yang dibuat akan muncul berdasarkan tanggal penyerahannya.
                </p>
            </section>
        </div>
    </AppLayout>
</template>
