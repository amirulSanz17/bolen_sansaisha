<script setup lang="ts">
import { ref, nextTick, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    ShoppingBag,
    ClipboardList,
    CalendarDays,
    Banknote,
    UserRound,
    Users,
    Package,
    Tag,
    Receipt,
    ChartColumn,
    LogOut,
    Menu,
    X,
    ShieldCheck,
    UserCheck,
    CheckCircle2,
    AlertCircle,
    BellRing,
} from 'lucide-vue-next';
import type { PageProps } from '@/types';
import NotificationBell from '@/Components/NotificationBell.vue';

defineProps<{
    title?: string;
}>();

const page = usePage<PageProps>();
const user = page.props.auth.user;

const mobileMenuOpen = ref(false);
const isDesktop = ref(false);
const mobileMenuButton = ref<HTMLButtonElement | null>(null);
const sidebar = ref<HTMLElement | null>(null);
let desktopMediaQuery: MediaQueryList | null = null;

const handleLogout = () => {
    router.post('/logout');
};

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;

    if (!isDesktop.value) {
        nextTick(() => mobileMenuButton.value?.focus());
    }
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && mobileMenuOpen.value) {
        closeMobileMenu();
    }
};

const updateViewportMode = (event?: MediaQueryListEvent) => {
    isDesktop.value = event?.matches ?? desktopMediaQuery?.matches ?? false;

    if (isDesktop.value) {
        mobileMenuOpen.value = false;
    } else if (sidebar.value?.contains(document.activeElement)) {
        closeMobileMenu();
    }
};

onMounted(() => {
    desktopMediaQuery = window.matchMedia('(min-width: 1024px)');
    updateViewportMode();
    desktopMediaQuery.addEventListener('change', updateViewportMode);
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    desktopMediaQuery?.removeEventListener('change', updateViewportMode);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div class="min-h-screen bg-[#FDF8F3] text-[#2C2420] flex flex-col lg:flex-row">
        <!-- Mobile Header Bar -->
        <header class="lg:hidden bg-white border-b border-[#EADBCE] px-4 py-2.5 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-[#B35425] text-white font-bold flex items-center justify-center text-sm shadow-xs">
                    BS
                </div>
                <div>
                    <span class="font-serif font-bold text-sm text-[#5C3317] block leading-tight">Bolen Sansaisha</span>
                    <span class="text-[11px] text-[#7A6F68] font-medium block">Sistem Manajemen</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <NotificationBell />
                <button
                    ref="mobileMenuButton"
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen"
                    aria-controls="primary-navigation"
                    class="min-h-[44px] min-w-[44px] px-3 rounded-md text-[#5C3317] hover:bg-[#FDF8F3] border border-[#EADBCE] inline-flex items-center gap-1.5 text-xs font-semibold"
                    :aria-label="mobileMenuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                >
                    <Menu v-if="!mobileMenuOpen" class="w-5 h-5" aria-hidden="true" />
                    <X v-else class="w-5 h-5" aria-hidden="true" />
                    <span>Menu</span>
                </button>
            </div>
        </header>

        <!-- Sidebar Navigation -->
        <aside
            ref="sidebar"
            id="primary-navigation"
            :class="[
                'fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-[#EADBCE] flex flex-col justify-between transition-transform duration-200 ease-in-out lg:static lg:translate-x-0',
                mobileMenuOpen ? 'translate-x-0 shadow-xl' : '-translate-x-full'
            ]"
            :inert="!isDesktop && !mobileMenuOpen"
            aria-label="Navigasi utama"
        >
            <div class="overflow-y-auto">
                <!-- Brand Header -->
                <div class="p-5 border-b border-[#EADBCE] hidden lg:flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-[#B35425] text-white font-bold flex items-center justify-center text-base shadow-sm">
                        BS
                    </div>
                    <div>
                        <p class="font-serif font-bold text-base text-[#5C3317] leading-tight">Bolen Sansaisha</p>
                        <p class="text-xs text-[#7A6F68] font-medium">Sistem Manajemen Usaha</p>
                    </div>
                </div>

                <!-- User Profile Summary -->
                <div class="p-3.5 mx-3 my-3 rounded-lg bg-[#FDF8F3] border border-[#EADBCE]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-[#EADBCE] text-[#5C3317] font-semibold flex items-center justify-center text-xs shrink-0">
                            {{ user?.name ? user.name.slice(0, 2).toUpperCase() : 'US' }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-[#5C3317] truncate">{{ user?.name }}</p>
                            <span
                                v-if="user?.role === 'owner'"
                                class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-[#F4E9DF] text-[#99431A] border border-[#EADBCE]"
                            >
                                <ShieldCheck class="w-3 h-3" aria-hidden="true" />
                                PEMILIK (OWNER)
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200"
                            >
                                <UserCheck class="w-3 h-3" aria-hidden="true" />
                                STAF OPERASIONAL
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="px-3 py-2 space-y-1">
                    <div class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7A6F68]">
                        Operasional Harian
                    </div>

                    <Link
                        href="/dashboard"
                        @click="closeMobileMenu"
                        :class="[
                            'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url === '/dashboard'
                                ? 'bg-[#B35425] text-white shadow-xs'
                                : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <LayoutDashboard class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Dashboard Utama</span>
                    </Link>

                    <Link
                        href="/pos"
                        @click="closeMobileMenu"
                        :class="[
                            'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url.startsWith('/pos')
                                ? 'bg-[#B35425] text-white shadow-xs'
                                : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <ShoppingBag class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Kasir POS</span>
                    </Link>

                    <Link
                        href="/orders"
                        @click="closeMobileMenu"
                        :class="[
                            'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url.startsWith('/orders')
                                ? 'bg-[#B35425] text-white shadow-xs'
                                : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <ClipboardList class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Pesanan &amp; Pre-Order</span>
                    </Link>

                    <Link
                        href="/calendar"
                        @click="closeMobileMenu"
                        :class="[
                            'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url.startsWith('/calendar')
                                ? 'bg-[#B35425] text-white shadow-xs'
                                : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <CalendarDays class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Kalender Pesanan</span>
                    </Link>

                    <Link
                        href="/receivables"
                        @click="closeMobileMenu"
                        :class="[
                            'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url.startsWith('/receivables')
                                ? 'bg-[#B35425] text-white shadow-xs'
                                : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <Banknote class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Piutang</span>
                    </Link>

                    <Link
                        href="/customers"
                        @click="closeMobileMenu"
                        :class="[
                            'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                            $page.url.startsWith('/customers')
                                ? 'bg-[#B35425] text-white shadow-xs'
                                : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                        ]"
                    >
                        <UserRound class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Data Pelanggan</span>
                    </Link>

                    <!-- Owner Specific Menus -->
                    <template v-if="user?.role === 'owner'">
                        <div class="pt-4 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7A6F68]">
                            Otoritas Pemilik
                        </div>

                        <Link
                            href="/owner/products"
                            @click="closeMobileMenu"
                            :class="[
                                'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/products')
                                    ? 'bg-[#B35425] text-white shadow-xs'
                                    : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <Package class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Varian &amp; Paket</span>
                        </Link>

                        <Link
                            href="/owner/pricing"
                            @click="closeMobileMenu"
                            :class="[
                                'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/pricing')
                                    ? 'bg-[#B35425] text-white shadow-xs'
                                    : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <Tag class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Harga, HPP &amp; Mix</span>
                        </Link>

                        <Link
                            href="/owner/expenses"
                            @click="closeMobileMenu"
                            :class="[
                                'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/expenses')
                                    ? 'bg-[#B35425] text-white shadow-xs'
                                    : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <Receipt class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Pengeluaran</span>
                        </Link>

                        <Link
                            href="/owner/reports"
                            @click="closeMobileMenu"
                            :class="[
                                'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/reports')
                                    ? 'bg-[#B35425] text-white shadow-xs'
                                    : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <ChartColumn class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Laporan</span>
                        </Link>

                        <Link
                            href="/owner/notification-settings"
                            @click="closeMobileMenu"
                            :class="[
                                'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/notification-settings')
                                    ? 'bg-[#B35425] text-white shadow-xs'
                                    : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <BellRing class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Pengaturan Notifikasi</span>
                        </Link>

                        <Link
                            href="/owner/users"
                            @click="closeMobileMenu"
                            :class="[
                                'min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-md text-xs font-semibold transition-colors',
                                $page.url.startsWith('/owner/users')
                                    ? 'bg-[#B35425] text-white shadow-xs'
                                    : 'text-[#5C3317] hover:bg-[#FDF8F3]'
                            ]"
                        >
                            <Users class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Kelola Staf &amp; Akun</span>
                        </Link>
                    </template>
                </nav>
            </div>

            <!-- Sidebar Bottom / Logout -->
            <div class="p-3 border-t border-[#EADBCE]">
                <button
                    type="button"
                    @click="handleLogout"
                    class="min-h-[44px] w-full flex items-center gap-2.5 px-3 py-2.5 rounded-md text-xs font-semibold text-rose-800 hover:bg-rose-50 transition-colors"
                >
                    <LogOut class="w-4 h-4" aria-hidden="true" />
                    <span>Keluar dari Sistem</span>
                </button>
            </div>
        </aside>

        <!-- Overlay backdrop for mobile -->
        <div
            v-if="mobileMenuOpen"
            @click="closeMobileMenu"
            class="fixed inset-0 bg-black/30 z-30 lg:hidden"
            aria-hidden="true"
        ></div>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Flash Message Banner -->
            <div
                v-if="$page.props.flash?.success"
                role="status"
                class="bg-emerald-50 border-b border-emerald-200 px-4 sm:px-8 py-3 text-emerald-900 text-xs font-medium flex items-center gap-2"
            >
                <CheckCircle2 class="w-4 h-4 text-emerald-700 shrink-0" aria-hidden="true" />
                <span>{{ $page.props.flash.success }}</span>
            </div>
            <div
                v-if="$page.props.flash?.error"
                role="alert"
                class="bg-rose-50 border-b border-rose-200 px-4 sm:px-8 py-3 text-rose-900 text-xs font-medium flex items-center gap-2"
            >
                <AlertCircle class="w-4 h-4 text-rose-700 shrink-0" aria-hidden="true" />
                <span>{{ $page.props.flash.error }}</span>
            </div>

            <div class="hidden lg:flex justify-end px-4 sm:px-8 pt-4">
                <NotificationBell />
            </div>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                <slot />
            </main>

            <!-- Operational Footer -->
            <footer class="border-t border-[#EADBCE] bg-white px-4 sm:px-8 py-4 text-center text-xs text-[#7A6F68]">
                <span>Sistem Manajemen Bolen Sansaisha &bull; Versi 1.0 (Phase 6: Dashboard &amp; Kalender)</span>
            </footer>
        </div>
    </div>
</template>
