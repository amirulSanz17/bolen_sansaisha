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

    <div class="min-h-screen bg-artisan-cream text-artisan-text flex flex-col justify-between">
        <!-- Header -->
        <header class="border-b border-artisan-border bg-white/80 backdrop-blur-sm sticky top-0 z-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-artisan-accent flex items-center justify-center text-white font-bold text-lg shadow-sm">
                        BS
                    </div>
                    <div>
                        <h1 class="font-serif text-xl font-bold tracking-tight text-artisan-brown">
                            Bolen Sansaisha
                        </h1>
                        <p class="text-xs text-artisan-muted font-medium">Sistem Informasi & Manajemen Operasional</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Phase 1 Ready
                    </span>
                    <Link
                        href="/login"
                        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-artisan-accent hover:bg-artisan-accent-hover rounded-md transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-artisan-accent focus:ring-offset-2"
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
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-artisan-surface-soft text-artisan-brown text-xs font-bold uppercase tracking-wider mb-4">
                    <Sparkles class="w-4 h-4 text-artisan-accent" />
                    Pondasi Arsitektur Sistem Terverifikasi
                </div>
                <h2 class="font-serif text-3xl sm:text-5xl font-bold text-artisan-brown leading-tight mb-4">
                    Sistem Manajemen Usaha Bolen Sansaisha
                </h2>
                <p class="text-base sm:text-lg text-artisan-muted leading-relaxed">
                    Aplikasi operasional terpadu untuk Point of Sale (POS), Pre-Order (PO), kalkulasi HPP otomatis, paket kombinasi, pembayaran bertahap, dan kalender pesanan.
                </p>
            </div>

            <!-- System Verification Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
                <div class="bg-white p-5 rounded-lg border border-artisan-border shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-artisan-muted">Backend Engine</span>
                        <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div class="text-lg font-bold text-artisan-brown">Laravel {{ systemStatus.laravelVersion }}</div>
                    <div class="text-xs text-artisan-muted mt-1">PHP {{ systemStatus.phpVersion }} (Clean Eloquent ORM)</div>
                </div>

                <div class="bg-white p-5 rounded-lg border border-artisan-border shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-artisan-muted">Frontend Reactive</span>
                        <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div class="text-lg font-bold text-artisan-brown">Vue 3 + Inertia.js</div>
                    <div class="text-xs text-artisan-muted mt-1">TypeScript Strict Mode & SPA feel</div>
                </div>

                <div class="bg-white p-5 rounded-lg border border-artisan-border shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-artisan-muted">Design System</span>
                        <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div class="text-lg font-bold text-artisan-brown">Tailwind CSS v4</div>
                    <div class="text-xs text-artisan-muted mt-1">Warm Modern Artisan (Anti-Slop AI)</div>
                </div>

                <div class="bg-white p-5 rounded-lg border border-artisan-border shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-artisan-muted">Database Layer</span>
                        <Server class="w-5 h-5 text-artisan-accent" />
                    </div>
                    <div class="text-lg font-bold text-artisan-brown">{{ systemStatus.dbConnection.toUpperCase() }}</div>
                    <div class="text-xs text-artisan-muted mt-1">16 Tabel PRD Normalized Schema</div>
                </div>
            </div>

            <!-- PRD Modules Overview -->
            <div class="bg-white border border-artisan-border rounded-xl p-6 sm:p-8 shadow-sm">
                <div class="border-b border-artisan-border pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="font-serif text-xl font-bold text-artisan-brown">Kesiapan Modul Bisnis PRD</h3>
                        <p class="text-xs sm:text-sm text-artisan-muted">Modul inti siap dilanjutkan ke Phase 2 (Autentikasi & Otorisasi Role)</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-artisan-cream border border-artisan-border rounded text-artisan-brown">
                        5 Varian Bolen | 5 Ukuran Paket
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="p-4 rounded-lg border border-artisan-surface-soft bg-artisan-cream/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-artisan-accent shadow-2xs border border-artisan-border">
                            <ShoppingBag class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-artisan-brown">POS & Pre-Order (PO)</h4>
                            <p class="text-xs text-artisan-muted mt-0.5">Penjualan langsung kasir dan pesanan terjadwal dengan validasi paket campuran.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-artisan-surface-soft bg-artisan-cream/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-artisan-accent shadow-2xs border border-artisan-border">
                            <Calculator class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-artisan-brown">HPP & Margin Target</h4>
                            <p class="text-xs text-artisan-muted mt-0.5">Rekomendasi harga otomatis HPP/(1 - margin) dengan manual override.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-artisan-surface-soft bg-artisan-cream/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-artisan-accent shadow-2xs border border-artisan-border">
                            <Calendar class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-artisan-brown">Jadwal & Kalender</h4>
                            <p class="text-xs text-artisan-muted mt-0.5">Kalender produksi dan penyerahan pesanan agar tidak ada bolen terlambat.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-artisan-surface-soft bg-artisan-cream/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-artisan-accent shadow-2xs border border-artisan-border">
                            <Layers class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-artisan-brown">Paket Campuran (Mix)</h4>
                            <p class="text-xs text-artisan-muted mt-0.5">Validasi ketat jumlah isi: paket 5 tepat 5, tanpa paket isi 4.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-artisan-surface-soft bg-artisan-cream/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-artisan-accent shadow-2xs border border-artisan-border">
                            <ShieldCheck class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-artisan-brown">Role Owner & Staff</h4>
                            <p class="text-xs text-artisan-muted mt-0.5">Pembatasan akses terverifikasi di backend middleware & policies.</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg border border-artisan-surface-soft bg-artisan-cream/60 flex items-start gap-3">
                        <div class="p-2 rounded bg-white text-artisan-accent shadow-2xs border border-artisan-border">
                            <Bell class="w-5 h-5" />
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-artisan-brown">Notifikasi Internal</h4>
                            <p class="text-xs text-artisan-muted mt-0.5">Notifikasi H-1, deadline, dan pembayaran saat aplikasi dibuka.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="border-t border-artisan-border bg-white py-6">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-artisan-muted">
                <p>&copy; 2026 Bolen Sansaisha. Sistem Informasi Manajemen Usaha UMKM.</p>
                <p class="font-medium text-artisan-brown">Tahap Pengembangan: Phase 1 Selesai</p>
            </div>
        </footer>
    </div>
</template>
