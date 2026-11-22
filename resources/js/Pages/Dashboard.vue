<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { 
    ShieldCheck, 
    UserCheck, 
    Users, 
    ArrowRight, 
    CheckCircle2,
    Lock,
    Sparkles
} from 'lucide-vue-next';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const user = page.props.auth.user;
</script>

<template>
    <AppLayout>
        <Head title="Dashboard Utama - Bolen Sansaisha" />

        <div class="space-y-6">
            <!-- Greeting Banner -->
            <div class="bg-white border border-[#EADBCE] rounded-2xl p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#FDF8F3] text-[#5C3317] border border-[#EADBCE] mb-2">
                            <Sparkles class="w-3.5 h-3.5 text-[#C06030]" />
                            <span>Autentikasi & Otorisasi Aktif</span>
                        </div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#5C3317]">
                            Selamat Datang, {{ user?.name }}!
                        </h2>
                        <p class="text-xs sm:text-sm text-[#7A6F68] mt-1">
                            Anda masuk dengan hak akses resmi sistem operasional Bolen Sansaisha.
                        </p>
                    </div>

                    <div class="shrink-0">
                        <div 
                            v-if="user?.role === 'owner'" 
                            class="px-4 py-3 rounded-xl bg-[#F4E9DF] border border-[#EADBCE] flex items-center gap-3"
                        >
                            <ShieldCheck class="w-6 h-6 text-[#C06030]" />
                            <div>
                                <span class="text-[11px] font-bold text-[#7A6F68] uppercase block">Peran Aktif</span>
                                <span class="text-sm font-bold text-[#5C3317] block">Pemilik (Full Access)</span>
                            </div>
                        </div>
                        <div 
                            v-else 
                            class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 flex items-center gap-3"
                        >
                            <UserCheck class="w-6 h-6 text-amber-800" />
                            <div>
                                <span class="text-[11px] font-bold text-amber-700 uppercase block">Peran Aktif</span>
                                <span class="text-sm font-bold text-amber-900 block">Staf Operasional</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Role-Specific Action Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Owner Quick Panel -->
                <div v-if="user?.role === 'owner'" class="bg-white border border-[#EADBCE] rounded-xl p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#C06030]">Modul Khusus Pemilik</span>
                            <Users class="w-5 h-5 text-[#C06030]" />
                        </div>
                        <h3 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Manajemen Staf & Pengguna</h3>
                        <p class="text-xs text-[#7A6F68] leading-relaxed mb-4">
                            Tambah akun baru untuk anggota keluarga atau staf, perbarui kata sandi, ubah status aktif/nonaktif, dan batasi akses operasional.
                        </p>
                    </div>
                    <Link
                        href="/owner/users"
                        class="inline-flex items-center justify-between px-4 py-2.5 rounded-lg bg-[#C06030] hover:bg-[#A74E24] text-white text-xs font-bold transition-colors shadow-xs"
                    >
                        <span>Buka Manajemen Pengguna</span>
                        <ArrowRight class="w-4 h-4" />
                    </Link>
                </div>

                <!-- Next Phase Card -->
                <div class="bg-white border border-[#EADBCE] rounded-xl p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Status Pengembangan</span>
                            <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                        </div>
                        <h3 class="font-serif text-lg font-bold text-[#5C3317] mb-1">Tahap Selanjutnya: Phase 3</h3>
                        <p class="text-xs text-[#7A6F68] leading-relaxed mb-4">
                            Modul Produk, HPP & Harga: Pengelolaan 5 varian bolen, 5 ukuran paket, input HPP komponen, target margin, dan rumus rekomendasi harga otomatis.
                        </p>
                    </div>
                    <div class="px-4 py-2.5 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] text-xs font-semibold text-[#5C3317] flex items-center justify-between">
                        <span>Menunggu instruksi Lanjut Phase 3</span>
                        <Lock class="w-3.5 h-3.5 text-[#7A6F68]" />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
