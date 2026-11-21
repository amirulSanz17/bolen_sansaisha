<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { 
    CheckCircle2, 
    Layers, 
    ShieldCheck, 
    Server, 
    ArrowRight,
    Sparkles,
    ShoppingBag,
    Calculator,
    Calendar,
    Bell
} from 'lucide-vue-next';

defineProps<{
    systemStatus: {
        laravelVersion: string;
        phpVersion: string;
        inertiaVersion: string;
        dbConnection: string;
    };
}>();
</script>

<template>
    <Head title="Sistem Manajemen Bolen Sansaisha" />

    <div class="min-h-screen bg-[#FDF8F3] text-[#2C2420] flex flex-col justify-between">
        <!-- Header -->
        <header class="border-b border-[#EADBCE] bg-white/80 backdrop-blur-sm sticky top-0 z-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-[#C06030] flex items-center justify-center text-white font-bold text-lg shadow-sm">
                        BS
                    </div>
                    <div>
                        <h1 class="font-serif text-xl font-bold tracking-tight text-[#5C3317]">
                            Bolen Sansaisha
                        </h1>
                        <p class="text-xs text-[#7A6F68] font-medium">Sistem Informasi & Manajemen Operasional</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Phase 1 Ready
                    </span>
                    <Link
                        href="/login"
                        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-[#C06030] hover:bg-[#A74E24] rounded-md transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-[#C06030] focus:ring-offset-2"
                    >
                        <span>Masuk Sistem</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                </div>
            </div>
        </header>

        <!-- Main Hero -->
        <main class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-16 flex-1 w-full">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-[#F4E9DF] text-[#5C3317] text-xs font-bold uppercase tracking-wider mb-4">
                    <Sparkles class="w-4 h-4 text-[#C06030]" />
                    Pondasi Arsitektur Sistem Terverifikasi
                </div>
                <h2 class="font-serif text-3xl sm:text-5xl font-bold text-[#5C3317] leading-tight mb-4">
                    Sistem Manajemen Usaha Bolen Sansaisha
                </h2>
                <p class="text-base sm:text-lg text-[#7A6F68] leading-relaxed">
                    Aplikasi operasional terpadu untuk Point of Sale (POS), Pre-Order (PO), kalkulasi HPP otomatis, paket kombinasi, pembayaran bertahap, dan kalender pesanan.
                </p>
            </div>

            <!-- System Verification Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
                <div class="bg-white p-5 rounded-lg border border-[#EADBCE] shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#7A6F68]">Backend Engine</span>
                        <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div class="text-lg font-bold text-[#5C3317]">Laravel {{ systemStatus.laravelVersion }}</div>
                    <div class="text-xs text-[#7A6F68] mt-1">PHP {{ systemStatus.phpVersion }} (Clean Eloquent ORM)</div>
                </div>

                <div class="bg-white p-5 rounded-lg border border-[#EADBCE] shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#7A6F68]">Frontend Reactive</span>
                        <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div class="text-lg font-bold text-[#5C3317]">Vue 3 + Inertia.js</div>
                    <div class="text-xs text-[#7A6F68] mt-1">TypeScript Strict Mode & SPA feel</div>
                </div>

                <div class="bg-white p-5 rounded-lg border border-[#EADBCE] shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#7A6F68]">Design System</span>
                        <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div class="text-lg font-bold text-[#5C3317]">Tailwind CSS v4</div>
                    <div class="text-xs text-[#7A6F68] mt-1">Warm Modern Artisan (Anti-Slop AI)</div>
                </div>

                <div class="bg-white p-5 rounded-lg border border-[#EADBCE] shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#7A6F68]">Database Layer</span>
                        <Server class="w-5 h-5 text-[#C06030]" />
                    </div>
                    <div class="text-lg font-bold text-[#5C3317]">{{ systemStatus.dbConnection.toUpperCase() }}</div>
                    <div class="text-xs text-[#7A6F68] mt-1">16 Tabel PRD Normalized Schema</div>
                </div>
            </div>

            <!-- PRD Modules Overview -->
            <div class="bg-white border border-[#EADBCE] rounded-xl p-6 sm:p-8 shadow-sm">
                <div class="border-b border-[#EADBCE] pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="font-serif text-xl font-bold text-[#5C3317]">Kesiapan Modul Bisnis PRD</h3>
                        <p class="text-xs sm:text-sm text-[#7A6F68]">Modul inti siap dilanjutkan ke Phase 2 (Autentikasi & Otorisasi Role)</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-[#FDF8F3] border border-[#EADBCE] rounded text-[#5C3317]">
                        5 Varian Bolen | 5 Ukuran Paket
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="p-4 rounded-lg border border-[#F4E9DF] bg-[#FDF8F3]/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-[#C06030] shadow-2xs border border-[#EADBCE]">
                            <ShoppingBag class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-[#5C3317]">POS & Pre-Order (PO)</h4>
                            <p class="text-xs text-[#7A6F68] mt-0.5">Penjualan langsung kasir dan pesanan terjadwal dengan validasi paket campuran.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-[#F4E9DF] bg-[#FDF8F3]/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-[#C06030] shadow-2xs border border-[#EADBCE]">
                            <Calculator class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-[#5C3317]">HPP & Margin Target</h4>
                            <p class="text-xs text-[#7A6F68] mt-0.5">Rekomendasi harga otomatis HPP/(1 - margin) dengan manual override.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-[#F4E9DF] bg-[#FDF8F3]/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-[#C06030] shadow-2xs border border-[#EADBCE]">
                            <Calendar class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-[#5C3317]">Jadwal & Kalender</h4>
                            <p class="text-xs text-[#7A6F68] mt-0.5">Kalender produksi dan penyerahan pesanan agar tidak ada bolen terlambat.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-[#F4E9DF] bg-[#FDF8F3]/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-[#C06030] shadow-2xs border border-[#EADBCE]">
                            <Layers class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-[#5C3317]">Paket Campuran (Mix)</h4>
                            <p class="text-xs text-[#7A6F68] mt-0.5">Validasi ketat jumlah isi: paket 5 tepat 5, tanpa paket isi 4.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-[#F4E9DF] bg-[#FDF8F3]/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-[#C06030] shadow-2xs border border-[#EADBCE]">
                            <ShieldCheck class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-[#5C3317]">Role Owner & Staff</h4>
                            <p class="text-xs text-[#7A6F68] mt-0.5">Pembatasan akses terverifikasi di backend middleware & policies.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-[#F4E9DF] bg-[#FDF8F3]/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-[#C06030] shadow-2xs border border-[#EADBCE]">
                            <Bell class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-[#5C3317]">Notifikasi Internal</h4>
                            <p class="text-xs text-[#7A6F68] mt-0.5">Notifikasi H-1, deadline, dan pembayaran saat aplikasi dibuka.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="border-t border-[#EADBCE] bg-white py-6">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#7A6F68]">
                <p>&copy; 2026 Bolen Sansaisha. Sistem Informasi Manajemen Usaha UMKM.</p>
                <p class="font-medium text-[#5C3317]">Tahap Pengembangan: Phase 1 Selesai</p>
            </div>
        </footer>
    </div>
</template>
