<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    ShieldCheck,
    UserCheck,
    Users,
    Package,
    Tag,
    ShoppingBag,
    ClipboardList,
    ArrowRight,
    CalendarDays,
    AlertTriangle,
    PackageCheck,
} from 'lucide-vue-next';
import type { CatalogSummary, DashboardReminder, OperationalSummary, PageProps } from '@/types';
import { formatRupiahExact } from '@/utils/currency';

const props = defineProps<{
    catalogSummary: CatalogSummary | null;
    operationalSummary: OperationalSummary;
    todayDate: string;
}>();

const page = usePage<PageProps>();
const user = page.props.auth.user;

const reminderLabel = (reminder: DashboardReminder): string => {
    if (reminder.kind === 'overdue') {
        return 'Terlambat';
    }

    if (reminder.kind === 'ready') {
        return 'Siap diserahkan';
    }

    return 'Jadwal besok';
};

const formatDate = (date: string | null): string => {
    if (!date) {
        return 'Tanggal belum diatur';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
    }).format(new Date(`${date}T00:00:00`));
};
</script>

<template>
    <AppLayout>
        <Head title="Dashboard Utama - Bolen Sansaisha" />

        <div class="space-y-6">
            <!-- Greeting Banner -->
            <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-8 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#5C3317]">
                            Selamat Datang, {{ user?.name }}
                        </h1>
                        <p class="text-xs sm:text-sm text-[#7A6F68] mt-1">
                            Anda masuk ke sistem operasional Bolen Sansaisha.
                        </p>
                    </div>

                    <div class="shrink-0">
                        <div
                            v-if="user?.role === 'owner'"
                            class="px-4 py-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] flex items-center gap-3"
                        >
                            <ShieldCheck class="w-6 h-6 text-[#B35425]" aria-hidden="true" />
                            <div>
                                <span class="text-[11px] font-bold text-[#7A6F68] uppercase block">Peran Aktif</span>
                                <span class="text-sm font-bold text-[#5C3317] block">Pemilik (Full Access)</span>
                            </div>
                        </div>
                        <div
                            v-else
                            class="px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 flex items-center gap-3"
                        >
                            <UserCheck class="w-6 h-6 text-amber-800" aria-hidden="true" />
                            <div>
                                <span class="text-[11px] font-bold text-amber-800 uppercase block">Peran Aktif</span>
                                <span class="text-sm font-bold text-amber-950 block">Staf Operasional</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="space-y-3" aria-labelledby="schedule-heading">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="schedule-heading" class="font-serif text-xl font-bold text-[#5C3317]">
                            Jadwal operasional
                        </h2>
                        <p class="mt-1 text-sm text-[#5C3317]">
                            Ringkasan tenggat pesanan, termasuk yang perlu ditindaklanjuti.
                        </p>
                    </div>
                    <Link
                        :href="`/calendar?view=month&date=${props.todayDate}`"
                        class="min-h-[44px] inline-flex items-center justify-center gap-2 rounded-lg border border-[#99431A] px-4 py-2 text-sm font-semibold text-[#5C3317] hover:bg-[#F4E9DF] active:bg-[#EADBCE]"
                    >
                        <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        Kalender Pesanan
                    </Link>
                </div>

                <dl class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    <div class="rounded-lg border border-[#EADBCE] bg-white p-4">
                        <dt class="text-sm font-medium text-[#5C3317]">Hari ini</dt>
                        <dd class="mt-1 font-serif text-2xl font-bold text-[#5C3317]">
                            {{ operationalSummary.todayOrders }}
                        </dd>
                    </div>
                    <div class="rounded-lg border border-[#EADBCE] bg-white p-4">
                        <dt class="text-sm font-medium text-[#5C3317]">Besok</dt>
                        <dd class="mt-1 font-serif text-2xl font-bold text-[#5C3317]">
                            {{ operationalSummary.tomorrowOrders }}
                        </dd>
                    </div>
                    <div class="rounded-lg border border-[#EADBCE] bg-white p-4">
                        <dt class="text-sm font-medium text-[#5C3317]">7 hari ke depan</dt>
                        <dd class="mt-1 font-serif text-2xl font-bold text-[#5C3317]">
                            {{ operationalSummary.nextSevenDaysOrders }}
                        </dd>
                    </div>
                    <div class="rounded-lg border border-[#EADBCE] bg-white p-4">
                        <dt class="flex items-center gap-2 text-sm font-medium text-[#5C3317]">
                            <AlertTriangle class="h-4 w-4 text-[#99431A]" aria-hidden="true" />
                            Terlambat
                        </dt>
                        <dd class="mt-1 font-serif text-2xl font-bold text-[#5C3317]">
                            {{ operationalSummary.overdueOrders }}
                        </dd>
                    </div>
                    <div class="rounded-lg border border-[#EADBCE] bg-white p-4">
                        <dt class="flex items-center gap-2 text-sm font-medium text-[#5C3317]">
                            <PackageCheck class="h-4 w-4 text-[#99431A]" aria-hidden="true" />
                            Siap diserahkan
                        </dt>
                        <dd class="mt-1 font-serif text-2xl font-bold text-[#5C3317]">
                            {{ operationalSummary.readyOrders }}
                        </dd>
                    </div>
                </dl>
            </section>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.65fr)]">
                <section class="rounded-xl border border-[#EADBCE] bg-white p-5 sm:p-6" aria-labelledby="reminders-heading">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 id="reminders-heading" class="font-serif text-lg font-bold text-[#5C3317]">
                                Perlu ditindaklanjuti
                            </h2>
                            <p class="mt-1 text-sm text-[#5C3317]">
                                Pesanan terlambat, siap diserahkan, atau dijadwalkan besok.
                            </p>
                        </div>
                        <Link
                            href="/orders"
                            class="min-h-[44px] inline-flex items-center rounded-md px-3 text-sm font-semibold text-[#5C3317] underline decoration-[#B35425] underline-offset-4 hover:bg-[#FDF8F3] active:bg-[#F4E9DF]"
                        >
                            Semua pesanan
                        </Link>
                    </div>

                    <ul v-if="operationalSummary.reminders.length" class="mt-4 divide-y divide-[#EADBCE]">
                        <li
                            v-for="reminder in operationalSummary.reminders"
                            :key="reminder.id"
                            class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0">
                                <Link
                                    :href="`/orders/${reminder.id}`"
                                    class="font-semibold text-[#5C3317] underline decoration-[#B35425] underline-offset-4 hover:text-[#99431A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                                >
                                    {{ reminder.order_number }}
                                </Link>
                                <p class="mt-1 break-words text-sm text-[#5C3317]">
                                    {{ reminder.customer_name }} · {{ formatDate(reminder.delivery_date) }}
                                </p>
                            </div>
                            <span class="w-fit rounded-md border border-[#99431A] px-2.5 py-1 text-sm font-semibold text-[#5C3317]">
                                {{ reminderLabel(reminder) }}
                            </span>
                        </li>
                    </ul>
                    <p v-else class="mt-4 rounded-lg bg-[#FDF8F3] p-4 text-sm text-[#5C3317]">
                        Tidak ada pesanan yang perlu ditindaklanjuti saat ini.
                    </p>
                </section>

                <section class="rounded-xl border border-[#EADBCE] bg-[#F4E9DF] p-5 sm:p-6" aria-labelledby="finance-heading">
                    <h2 id="finance-heading" class="font-serif text-lg font-bold text-[#5C3317]">
                        Keuangan hari ini
                    </h2>
                    <dl class="mt-4 space-y-3">
                        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-[#D7B99F] pb-3">
                            <dt class="text-sm font-medium text-[#5C3317]">Omzet diserahkan</dt>
                            <dd class="font-semibold text-[#5C3317]">
                                {{ formatRupiahExact(operationalSummary.todayRevenue) }}
                            </dd>
                        </div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-[#D7B99F] pb-3">
                            <dt class="text-sm font-medium text-[#5C3317]">Pembayaran diterima</dt>
                            <dd class="font-semibold text-[#5C3317]">
                                {{ formatRupiahExact(operationalSummary.todayPaymentsReceived) }}
                            </dd>
                        </div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <dt class="text-sm font-medium text-[#5C3317]">Piutang aktif</dt>
                            <dd class="font-serif text-lg font-bold text-[#5C3317]">
                                {{ formatRupiahExact(operationalSummary.totalReceivable) }}
                            </dd>
                        </div>
                    </dl>
                    <Link
                        href="/receivables"
                        class="mt-4 inline-flex min-h-[44px] items-center rounded-md px-3 text-sm font-semibold text-[#5C3317] underline decoration-[#B35425] underline-offset-4 hover:bg-white/60 active:bg-white"
                    >
                        Buka daftar piutang
                    </Link>
                </section>
            </div>

            <!-- Operational Shortcuts (Owner & Staff) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#99431A]">Penjualan Langsung</span>
                            <ShoppingBag class="w-5 h-5 text-[#B35425]" aria-hidden="true" />
                        </div>
                        <h2 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Kasir POS</h2>
                        <p class="text-xs text-[#7A6F68] leading-relaxed mb-4">
                            Buat transaksi penjualan langsung di tempat untuk pelanggan walk-in atau pelanggan terdaftar, termasuk paket campuran.
                        </p>
                    </div>
                    <Link
                        href="/pos"
                        class="min-h-[44px] inline-flex items-center justify-between px-4 py-2.5 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold transition-colors shadow-xs"
                    >
                        <span>Buka Kasir POS</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>

                <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#99431A]">Jadwal &amp; Pesanan</span>
                            <ClipboardList class="w-5 h-5 text-[#B35425]" aria-hidden="true" />
                        </div>
                        <h2 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Pre-Order (PO) &amp; Daftar Pesanan</h2>
                        <p class="text-xs text-[#7A6F68] leading-relaxed mb-3">
                            Catat pesanan pre-order baru, pantau jadwal penyerahan, ubah status proses, dan kelola komposisi paket campuran.
                        </p>
                        <div class="mb-4 p-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] text-sm text-[#5C3317]">
                            PO berjalan: <strong>{{ operationalSummary.activePreOrders }}</strong>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            href="/orders/create"
                            class="min-h-[44px] flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold transition-colors"
                        >
                            <span>Buat PO Baru</span>
                        </Link>
                        <Link
                            href="/orders"
                            class="min-h-[44px] flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[#5C3317] text-xs font-bold transition-colors"
                        >
                            <span>Lihat Semua</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Owner Operational Modules -->
            <div v-if="user?.role === 'owner'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#99431A]">Katalog Usaha</span>
                            <Package class="w-5 h-5 text-[#B35425]" aria-hidden="true" />
                        </div>
                        <h2 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Varian Bolen &amp; Ukuran Paket</h2>
                        <div v-if="catalogSummary" class="my-3 p-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] text-xs text-[#5C3317] flex justify-between">
                            <span>{{ catalogSummary.activeProducts }} varian aktif</span>
                            <span class="font-semibold">{{ catalogSummary.activePackages }} ukuran paket</span>
                        </div>
                    </div>
                    <Link
                        href="/owner/products"
                        class="min-h-[44px] inline-flex items-center justify-between px-4 py-2.5 rounded-lg border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[#5C3317] text-xs font-bold transition-colors"
                    >
                        <span>Kelola Varian &amp; Paket</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>

                <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#99431A]">HPP &amp; Margin</span>
                            <Tag class="w-5 h-5 text-[#B35425]" aria-hidden="true" />
                        </div>
                        <h2 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Harga Jual &amp; Paket Mix</h2>
                        <div v-if="catalogSummary" class="my-3 p-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] text-xs text-[#5C3317] flex justify-between">
                            <span>Harga terisi:</span>
                            <span class="font-semibold">
                                {{ catalogSummary.configuredPrices }} / {{ catalogSummary.totalPriceSlots }} kombinasi
                            </span>
                        </div>
                    </div>
                    <Link
                        href="/owner/pricing"
                        class="min-h-[44px] inline-flex items-center justify-between px-4 py-2.5 rounded-lg border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[#5C3317] text-xs font-bold transition-colors"
                    >
                        <span>Buka Matriks Harga &amp; HPP</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>

                <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#99431A]">Akun &amp; Akses</span>
                            <Users class="w-5 h-5 text-[#B35425]" aria-hidden="true" />
                        </div>
                        <h2 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Manajemen Staf &amp; Pengguna</h2>
                        <p class="text-xs text-[#7A6F68] leading-relaxed my-3">
                            Kelola akun anggota keluarga atau staf operasional serta hak aksesnya.
                        </p>
                    </div>
                    <Link
                        href="/owner/users"
                        class="min-h-[44px] inline-flex items-center justify-between px-4 py-2.5 rounded-lg border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[#5C3317] text-xs font-bold transition-colors"
                    >
                        <span>Buka Manajemen Pengguna</span>
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
