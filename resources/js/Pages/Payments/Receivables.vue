<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact } from '@/utils/currency';
import type { Order, PageProps } from '@/types';

const props = defineProps<{
    orders: {
        data: Order[];
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    totalReceivable: string | number;
    receivableCount: number;
    filters: { search?: string };
}>();

const page = usePage<PageProps>();
const searchTerm = ref(props.filters.search ?? '');
const searching = ref(false);

const searchReceivables = () => {
    router.get(
        '/receivables',
        { search: searchTerm.value || undefined },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => {
                searching.value = true;
            },
            onFinish: () => {
                searching.value = false;
            },
        }
    );
};
</script>

<template>
    <AppLayout>
        <Head title="Piutang Pesanan - Bolen Sansaisha" />

        <div class="mx-auto max-w-6xl space-y-5">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Piutang Pesanan</h1>
                    <p class="mt-1 text-xs text-artisan-brown">
                        Sisa tagihan dari pesanan aktif, dihitung dari pembayaran bersih yang tercatat.
                    </p>
                </div>
                <Link
                    href="/orders"
                    class="min-h-11 inline-flex items-center justify-center rounded-lg border border-artisan-border bg-white px-4 py-2 text-xs font-bold text-artisan-brown hover:bg-artisan-cream"
                >
                    Buka daftar pesanan
                </Link>
            </header>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(16rem,auto)]">
                <div class="rounded-xl border border-artisan-border bg-white p-5">
                    <p class="text-xs font-semibold text-artisan-brown">Total piutang aktif</p>
                    <p class="mt-2 font-serif text-2xl font-bold text-artisan-brown">
                        {{ formatRupiahExact(totalReceivable) }}
                    </p>
                    <p class="mt-1 text-xs text-artisan-brown">
                        {{ receivableCount }} pesanan aktif belum lunas
                    </p>
                </div>

                <form @submit.prevent="searchReceivables" class="flex flex-col justify-end gap-2 sm:min-w-64">
                    <label for="receivables-search" class="text-xs font-semibold text-artisan-brown">
                        Cari nomor pesanan atau pelanggan
                    </label>
                    <div class="flex gap-2">
                        <input
                            id="receivables-search"
                            v-model="searchTerm"
                            type="search"
                            class="min-h-11 min-w-0 flex-1 rounded-lg border border-artisan-border bg-white px-3 text-xs text-artisan-text"
                        />
                        <button
                            type="submit"
                            :disabled="searching"
                            class="min-h-11 rounded-lg bg-artisan-primary px-4 text-xs font-bold text-white hover:bg-artisan-primary-hover disabled:opacity-60"
                        >
                            {{ searching ? 'Mencari...' : 'Cari' }}
                        </button>
                    </div>
                </form>
            </section>

            <p v-if="searching" role="status" aria-live="polite" class="text-xs text-artisan-brown">
                Memuat daftar piutang...
            </p>
            <p v-if="page.props.flash.error" role="alert" class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs text-rose-900">
                {{ page.props.flash.error }}
            </p>

            <section v-if="orders.data.length === 0" class="rounded-xl border border-artisan-border bg-white p-6 text-center">
                <h2 class="font-serif text-base font-bold text-artisan-brown">Tidak ada piutang yang cocok</h2>
                <p class="mt-1 text-xs text-artisan-brown">
                    {{ filters.search ? 'Coba kata pencarian lain.' : 'Pesanan aktif saat ini tidak memiliki sisa tagihan.' }}
                </p>
            </section>

            <section v-else aria-label="Daftar pesanan dengan sisa tagihan" class="space-y-3">
                <article
                    v-for="order in orders.data"
                    :key="order.id"
                    class="grid grid-cols-1 gap-3 rounded-xl border border-artisan-border bg-white p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:p-5"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <Link
                                :href="`/orders/${order.id}`"
                                class="text-sm font-bold text-artisan-brown underline decoration-artisan-primary underline-offset-2 hover:text-artisan-primary-hover"
                            >
                                {{ order.order_number }}
                            </Link>
                            <span class="text-xs text-artisan-brown">{{ order.delivery_date ?? order.order_date }}</span>
                        </div>
                        <p class="mt-1 truncate text-xs text-artisan-brown">
                            {{ order.customer?.name ?? 'Pelanggan Umum (Walk-in)' }}
                        </p>
                        <p class="mt-2 text-xs text-artisan-brown">
                            Total {{ formatRupiahExact(order.total_amount) }}
                            <span aria-hidden="true">·</span>
                            Diterima {{ formatRupiahExact(order.amount_paid) }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between gap-4 sm:justify-end">
                        <div class="sm:text-right">
                            <p class="text-[11px] font-semibold text-artisan-brown">Sisa tagihan</p>
                            <p class="mt-0.5 text-base font-bold text-artisan-brown">
                                {{ formatRupiahExact(order.amount_due) }}
                            </p>
                        </div>
                        <Link
                            :href="`/orders/${order.id}`"
                            class="min-h-11 inline-flex items-center justify-center rounded-lg bg-artisan-primary px-4 text-xs font-bold text-white hover:bg-artisan-primary-hover"
                        >
                            Catat pembayaran
                        </Link>
                    </div>
                </article>
            </section>

            <nav v-if="orders.links.length > 3" aria-label="Halaman daftar piutang" class="flex flex-wrap justify-end gap-1">
                <template v-for="(link, index) in orders.links" :key="index">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md border border-artisan-border px-3 text-xs font-semibold',
                            link.active ? 'bg-artisan-brown text-white' : 'bg-white text-artisan-brown hover:bg-artisan-cream'
                        ]"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md border border-artisan-border bg-artisan-cream px-3 text-xs text-artisan-brown"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </div>
    </AppLayout>
</template>
