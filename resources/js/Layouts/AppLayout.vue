<script setup lang="ts">
import { ref } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { 
    LayoutDashboard, 
    Users, 
    ShoppingBag, 
    Calendar, 
    Package, 
    BarChart3, 
    Receipt, 
    LogOut, 
    Menu, 
    X, 
    ShieldCheck, 
    UserCheck,
    CheckCircle2,
    AlertCircle
} from 'lucide-vue-next';
import type { PageProps } from '@/types';

defineProps<{
    title?: string;
}>();

const page = usePage<PageProps>();
const user = page.props.auth.user;

const mobileMenuOpen = ref(false);

const handleLogout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="min-h-screen bg-[#FDF8F3] text-[#2C2420] flex flex-col lg:flex-row">
        <!-- Mobile Header Bar -->
        <header class="lg:hidden bg-white border-b border-[#EADBCE] px-4 py-3 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#C06030] text-white font-bold flex items-center justify-center text-sm shadow-xs">
                    BS
                </div>
                <div>
                    <span class="font-serif font-bold text-sm text-[#5C3317] block leading-tight">Bolen Sansaisha</span>
                    <span class="text-[10px] text-[#7A6F68] font-medium block">Sistem Manajemen</span>
                </div>
            </div>

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                class="p-2 rounded-md text-[#7A6F68] hover:text-[#5C3317] hover:bg-[#FDF8F3] border border-[#EADBCE] focus:outline-none focus:ring-2 focus:ring-[#C06030]"
                aria-label="Buka menu navigasi"
            >
                <Menu v-if="!mobileMenuOpen" class="w-5 h-5" />
                <X v-else class="w-5 h-5" />
            </button>
        </header>

        <!-- Sidebar Navigation -->
        <aside 
            :class="[
                'fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-[#EADBCE] flex flex-col justify-between transition-transform duration-200 ease-in-out lg:static lg:translate-x-0',
                mobileMenuOpen ? 'translate-x-0 shadow-xl' : '-translate-x-full'
            ]"
        >
            <div>
                <!-- Brand Header -->
                <div class="p-5 border-b border-[#EADBCE] hidden lg:flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-[#C06030] text-white font-bold flex items-center justify-center text-base shadow-sm">
                        BS
                    </div>
                    <div>
                        <h1 class="font-serif font-bold text-base text-[#5C3317] leading-tight">Bolen Sansaisha</h1>
                        <p class="text-xs text-[#7A6F68] font-medium">Sistem Manajemen Usaha</p>
                    </div>
                </div>

                <!-- User Profile Summary in Sidebar -->
                <div class="p-4 mx-3 my-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-[#EADBCE] text-[#5C3317] font-semibold flex items-center justify-center text-xs">
                            {{ user?.name ? user.name.slice(0, 2).toUpperCase() : 'US' }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-[#5C3317] truncate">{{ user?.name }}</p>
                            <span 
                                v-if="user?.role === 'owner'" 
                                class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-[#F4E9DF] text-[#C06030] border border-[#EADBCE]"
                            >
                                <ShieldCheck class="w-3 h-3" />
                                PEMILIK (OWNER)
                            </span>
                            <span 
                                v-else 
                                class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200"
                            >
                                <UserCheck class="w-3 h-3" />
                                STAF OPERASIONAL
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="px-3 py-2 space-y-1">
                    <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-[#7A6F68]">
                        Menu Utama
                    </div>

                    <Link
                        href="/dashboard"
                        :class="[
                            'flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url === '/dashboard' 
                                ? 'bg-[#C06030] text-white shadow-xs' 
                                : 'text-[#7A6F68] hover:text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <LayoutDashboard class="w-4 h-4 shrink-0" />
                        <span>Dashboard Utama</span>
                    </Link>

                    <!-- Owner Specific Menus -->
                    <template v-if="user?.role === 'owner'">
                        <div class="pt-4 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-[#7A6F68]">
                            Otoritas Pemilik
                        </div>

                        <Link
                            href="/owner/users"
                            :class="[
                                'flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/users') 
                                ? 'bg-[#C06030] text-white shadow-xs' 
                                : 'text-[#7A6F68] hover:text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <Users class="w-4 h-4 shrink-0" />
                            <span>Kelola Staf & Akun</span>
                        </Link>
                    </template>
                </nav>
            </div>

            <!-- Sidebar Bottom / Logout -->
            <div class="p-3 border-t border-[#EADBCE]">
                <button
                    type="button"
                    @click="handleLogout"
                    class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-md text-xs font-semibold text-rose-700 hover:bg-rose-50 hover:text-rose-800 transition-colors cursor-pointer"
                >
                    <LogOut class="w-4 h-4" />
                    <span>Keluar dari Sistem</span>
                </button>
            </div>
        </aside>

        <!-- Overlay backdrop for mobile -->
        <div 
            v-if="mobileMenuOpen" 
            @click="mobileMenuOpen = false" 
            class="fixed inset-0 bg-black/30 z-30 lg:hidden"
            aria-hidden="true"
        ></div>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Flash Message Banner -->
            <div v-if="$page.props.flash?.success" class="bg-emerald-50 border-b border-emerald-200 px-4 sm:px-8 py-3 text-emerald-800 text-xs font-medium flex items-center gap-2">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ $page.props.flash.success }}</span>
            </div>
            <div v-if="$page.props.flash?.error" class="bg-rose-50 border-b border-rose-200 px-4 sm:px-8 py-3 text-rose-800 text-xs font-medium flex items-center gap-2">
                <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
                <span>{{ $page.props.flash.error }}</span>
            </div>

            <main class="flex-1 p-4 sm:p-8 max-w-7xl w-full mx-auto">
                <slot />
            </main>

            <!-- Operational Footer -->
            <footer class="border-t border-[#EADBCE] bg-white px-4 sm:px-8 py-4 text-center text-xs text-[#7A6F68]">
                <span>Sistem Manajemen Bolen Sansaisha &bull; Versi 1.0 (Phase 2 Selesai)</span>
            </footer>
        </div>
    </div>
</template>
