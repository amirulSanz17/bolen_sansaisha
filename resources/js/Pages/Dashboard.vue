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
    Lock,
} from 'lucide-vue-next';
import type { CatalogSummary, OperationalSummary, PageProps } from '@/types';

defineProps<{
    catalogSummary: CatalogSummary | null;
    operationalSummary: OperationalSummary;
}>();

const page = usePage<PageProps>();
const user = page.props.auth.user;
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
                        <div class="mb-4 p-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] text-xs text-[#5C3317] flex justify-between">
                            <span>Jadwal hari ini: <strong>{{ operationalSummary.todayOrders }} pesanan</strong></span>
                            <span>PO berjalan: <strong>{{ operationalSummary.activePreOrders }}</strong></span>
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

            <!-- Next Phase Notice -->
            <div class="bg-white border border-[#EADBCE] rounded-xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-base font-bold text-[#5C3317]">Tahap Pengembangan Berikutnya: Phase 5 (Pembayaran &amp; Struk)</h2>
                    <p class="text-xs text-[#7A6F68] mt-1">
                        Pencatatan pembayaran lunas, DP/sebagian, pelunasan, pelacakan piutang, dan cetak struk pesanan.
                    </p>
                </div>
                <div class="px-3.5 py-2 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] text-xs font-semibold text-[#5C3317] inline-flex items-center gap-2 shrink-0">
                    <Lock class="w-3.5 h-3.5 text-[#7A6F68]" aria-hidden="true" />
                    <span>Siap untuk Phase 5</span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
