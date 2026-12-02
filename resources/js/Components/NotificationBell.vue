<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, useId } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, Check } from 'lucide-vue-next';
import type { InternalNotification, PageProps } from '@/types';

const page = usePage<PageProps>();
const panelId = `notification-panel-${useId()}`;
const root = ref<HTMLElement | null>(null);
const trigger = ref<HTMLButtonElement | null>(null);
const isOpen = ref(false);
const summary = computed(() => page.props.notificationSummary);

function closePanel(restoreFocus = false): void {
    isOpen.value = false;

    if (restoreFocus) {
        nextTick(() => trigger.value?.focus());
    }
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && isOpen.value) {
        closePanel(true);
    }
}

function handleOutsideClick(event: MouseEvent): void {
    if (event.target instanceof Node && !root.value?.contains(event.target)) {
        closePanel();
    }
}

function markAsRead(notification: InternalNotification): void {
    router.patch(`/notifications/${notification.id}/read`, {}, {
        preserveScroll: true,
        preserveState: true,
    });
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            ref="trigger"
            type="button"
            :aria-expanded="isOpen"
            :aria-controls="panelId"
            :aria-label="summary.unread_count > 0 ? `Notifikasi, ${summary.unread_count} belum dibaca` : 'Notifikasi'"
            class="relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md border border-[#EADBCE] bg-white text-[#5C3317] transition-colors hover:bg-[#FDF8F3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
            @click="isOpen = !isOpen"
        >
            <Bell class="h-5 w-5" aria-hidden="true" />
            <span
                v-if="summary.unread_count > 0"
                class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-[#99431A] px-1 text-[10px] font-bold text-white"
                aria-hidden="true"
            >
                {{ summary.unread_count > 99 ? '99+' : summary.unread_count }}
            </span>
        </button>

        <section
            v-if="isOpen"
            :id="panelId"
            aria-label="Notifikasi terbaru"
            class="absolute right-0 z-50 mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-xl border border-[#EADBCE] bg-white shadow-xl"
        >
            <header class="flex items-center justify-between gap-3 border-b border-[#EADBCE] px-4 py-3">
                <h2 class="text-sm font-bold text-[#5C3317]">Notifikasi</h2>
                <Link
                    href="/notifications"
                    class="min-h-[40px] inline-flex items-center gap-1 text-xs font-semibold text-[#99431A] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                    @click="closePanel()"
                >
                    Lihat semua
                </Link>
            </header>

            <div v-if="summary.recent.length > 0" class="max-h-[min(70vh,28rem)] overflow-y-auto">
                <article
                    v-for="notification in summary.recent"
                    :key="notification.id"
                    class="border-b border-[#F1E7DE] px-4 py-3 last:border-b-0"
                    :class="notification.read_at === null ? 'bg-[#FDF8F3]' : 'bg-white'"
                >
                    <Link
                        :href="notification.order_url ?? '/notifications'"
                        class="block rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                        @click="closePanel()"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-sm font-semibold text-[#2C2420]">{{ notification.title }}</span>
                            <span
                                class="shrink-0 rounded-full px-2 py-1 text-[10px] font-bold"
                                :class="notification.priority === 'high' ? 'bg-rose-100 text-rose-900' : 'bg-[#F4E9DF] text-[#5C3317]'"
                            >
                                {{ notification.priority === 'high' ? 'Prioritas tinggi' : 'Normal' }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs leading-5 text-[#5C514B]">{{ notification.summary }}</p>
                        <div class="mt-2 flex items-center justify-between gap-2 text-[11px] text-[#655A54]">
                            <time :datetime="notification.created_at">{{ formatDate(notification.created_at) }}</time>
                            <span>{{ notification.read_at === null ? 'Belum dibaca' : 'Sudah dibaca' }}</span>
                        </div>
                    </Link>
                    <button
                        v-if="notification.read_at === null"
                        type="button"
                        class="mt-2 inline-flex min-h-[40px] items-center gap-1.5 rounded px-2 text-xs font-semibold text-[#5C3317] hover:bg-[#F4E9DF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#99431A]"
                        @click="markAsRead(notification)"
                    >
                        <Check class="h-4 w-4" aria-hidden="true" />
                        Tandai dibaca
                    </button>
                </article>
            </div>
            <p v-else class="px-4 py-8 text-center text-sm text-[#5C514B]">
                Belum ada notifikasi.
            </p>
        </section>
    </div>
</template>
