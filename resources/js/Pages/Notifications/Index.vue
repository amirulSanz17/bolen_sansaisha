<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Bell, Check, Settings2 } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { InternalNotification, PageProps } from '@/types';

interface NotificationPageProps {
    notifications: {
        data: InternalNotification[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        current_page: number;
        last_page: number;
    };
}

defineProps<NotificationPageProps>();
const page = usePage<PageProps>();

function markAsRead(notification: InternalNotification): void {
    router.patch(`/notifications/${notification.id}/read`, {}, {
        preserveScroll: true,
    });
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function paginationLabel(label: string): string {
    return label.replace('&laquo; Previous', 'Sebelumnya').replace('Next &raquo;', 'Berikutnya');
}
</script>

<template>
    <AppLayout>
        <Head title="Notifikasi - Bolen Sansaisha" />

        <div class="space-y-6">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-[#5C3317]">Pusat Notifikasi</h1>
                    <p class="mt-1 text-sm text-[#5C514B]">
                        Pengingat pesanan dan catatan pembayaran untuk akun Anda.
                    </p>
                </div>
                <Link
                    v-if="page.props.auth.user?.role === 'owner'"
                    href="/owner/notification-settings"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg border border-[#EADBCE] bg-white px-4 py-2 text-sm font-semibold text-[#5C3317] transition-colors hover:bg-[#FDF8F3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                >
                    <Settings2 class="h-4 w-4" aria-hidden="true" />
                    Pengaturan notifikasi
                </Link>
            </header>

            <section v-if="notifications.data.length > 0" aria-label="Daftar notifikasi" class="space-y-3">
                <article
                    v-for="notification in notifications.data"
                    :key="notification.id"
                    class="rounded-xl border p-4 sm:p-5"
                    :class="notification.read_at === null ? 'border-[#C98A68] bg-[#FDF8F3]' : 'border-[#EADBCE] bg-white'"
                >
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-bold"
                                    :class="notification.priority === 'high' ? 'bg-rose-100 text-rose-900' : 'bg-[#F4E9DF] text-[#5C3317]'"
                                >
                                    {{ notification.priority === 'high' ? 'Prioritas tinggi' : 'Normal' }}
                                </span>
                                <span class="text-xs font-semibold text-[#5C514B]">
                                    {{ notification.read_at === null ? 'Belum dibaca' : 'Sudah dibaca' }}
                                </span>
                            </div>
                            <h2 class="mt-2 text-base font-bold text-[#2C2420]">{{ notification.title }}</h2>
                            <p class="mt-1 text-sm leading-6 text-[#5C514B]">{{ notification.summary }}</p>
                            <time
                                class="mt-2 block text-xs text-[#655A54]"
                                :datetime="notification.created_at"
                            >
                                {{ formatDate(notification.created_at) }}
                            </time>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2">
                            <Link
                                v-if="notification.order_url"
                                :href="notification.order_url"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#EADBCE] bg-white px-3 text-xs font-semibold text-[#5C3317] hover:bg-[#F4E9DF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                            >
                                {{ notification.order_number ? `Buka ${notification.order_number}` : 'Buka pesanan' }}
                            </Link>
                            <button
                                v-if="notification.read_at === null"
                                type="button"
                                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-lg bg-[#5C3317] px-3 text-xs font-semibold text-white hover:bg-[#713F1C] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                                @click="markAsRead(notification)"
                            >
                                <Check class="h-4 w-4" aria-hidden="true" />
                                Tandai dibaca
                            </button>
                        </div>
                    </div>
                </article>
            </section>

            <section
                v-else
                class="rounded-xl border border-dashed border-[#CDB7A5] bg-white px-6 py-12 text-center"
                aria-label="Belum ada notifikasi"
            >
                <Bell class="mx-auto h-8 w-8 text-[#7A6F68]" aria-hidden="true" />
                <h2 class="mt-3 text-base font-bold text-[#5C3317]">Belum ada notifikasi</h2>
                <p class="mt-1 text-sm text-[#5C514B]">
                    Notifikasi pesanan dan pembayaran akan muncul di sini.
                </p>
            </section>

            <nav
                v-if="notifications.last_page > 1"
                aria-label="Halaman notifikasi"
                class="flex flex-wrap justify-center gap-2"
            >
                <template v-for="link in notifications.links" :key="`${link.label}-${link.url}`">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md border px-3 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                        :class="link.active ? 'border-[#99431A] bg-[#99431A] text-white' : 'border-[#EADBCE] bg-white text-[#5C3317] hover:bg-[#FDF8F3]'"
                    >
                        {{ paginationLabel(link.label) }}
                    </Link>
                    <span
                        v-else
                        class="inline-flex min-h-[44px] items-center justify-center rounded-md border border-[#EADBCE] bg-[#F5F0EB] px-3 text-sm text-[#655A54]"
                    >
                        {{ paginationLabel(link.label) }}
                    </span>
                </template>
            </nav>
        </div>
    </AppLayout>
</template>
