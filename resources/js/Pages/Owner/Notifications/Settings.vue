<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

interface NotificationSettingsPageProps {
    settings: {
        triggers: string[];
        priority_mode: string;
        recipient_roles: string[];
        due_soon_hours: number;
    };
    availableTriggers: Record<string, string>;
    priorityModes: Record<string, string>;
    recipientRoles: Record<string, string>;
}

const props = defineProps<NotificationSettingsPageProps>();
const form = useForm({
    triggers: [...props.settings.triggers],
    priority_mode: props.settings.priority_mode,
    recipient_roles: [...props.settings.recipient_roles],
    due_soon_hours: props.settings.due_soon_hours,
});

function submit(): void {
    form.put('/owner/notification-settings', {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Notifikasi - Bolen Sansaisha" />

        <div class="mx-auto max-w-3xl space-y-6">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Pengaturan Notifikasi</h1>
                    <p class="mt-1 text-sm text-artisan-muted-deep">
                        Atur pemicu, prioritas, penerima, dan waktu pengingat operasional.
                    </p>
                </div>
                <Link
                    href="/notifications"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-artisan-border bg-white px-4 py-2 text-sm font-semibold text-artisan-brown transition-colors hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                >
                    <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                    Pusat notifikasi
                </Link>
            </header>

            <form class="space-y-6" @submit.prevent="submit">
                <fieldset class="rounded-xl border border-artisan-border bg-white p-4 sm:p-6">
                    <legend class="px-1 text-base font-bold text-artisan-brown">Pemicu notifikasi</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="(label, key) in availableTriggers"
                            :key="key"
                            :for="`trigger-${key}`"
                            class="flex min-h-[48px] cursor-pointer items-center gap-3 rounded-lg border border-artisan-border-light px-3 py-2 text-sm text-artisan-text-soft hover:bg-artisan-cream"
                        >
                            <input
                                :id="`trigger-${key}`"
                                v-model="form.triggers"
                                type="checkbox"
                                :value="key"
                                class="h-4 w-4 accent-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            />
                            <span>{{ label }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.triggers" class="mt-2 text-sm font-medium text-rose-800" role="alert">
                        {{ form.errors.triggers }}
                    </p>
                </fieldset>

                <section class="rounded-xl border border-artisan-border bg-white p-4 sm:p-6">
                    <h2 class="text-base font-bold text-artisan-brown">Pengingat mendekati tenggat</h2>
                    <div class="mt-4 max-w-xs">
                        <label for="due-soon-hours" class="block text-sm font-semibold text-artisan-text-soft">
                            Berapa jam sebelum penyerahan?
                        </label>
                        <div class="mt-1 flex items-center gap-3">
                            <input
                                id="due-soon-hours"
                                v-model.number="form.due_soon_hours"
                                type="number"
                                min="1"
                                max="24"
                                required
                                class="min-h-11 w-24 rounded-md border border-artisan-border-muted bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                :aria-invalid="Boolean(form.errors.due_soon_hours)"
                                aria-describedby="due-soon-help"
                            />
                            <span class="text-sm text-artisan-text-soft">jam (1–24)</span>
                        </div>
                        <p id="due-soon-help" class="mt-2 text-xs leading-5 text-artisan-muted-deep">
                            Pesanan tanpa jam penyerahan melewati pengingat ini; H-1 dan terlambat tetap berlaku.
                        </p>
                        <p v-if="form.errors.due_soon_hours" class="mt-1 text-sm font-medium text-rose-800" role="alert">
                            {{ form.errors.due_soon_hours }}
                        </p>
                    </div>
                </section>

                <section class="rounded-xl border border-artisan-border bg-white p-4 sm:p-6">
                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="priority-mode" class="block text-sm font-bold text-artisan-brown">
                                Prioritas notifikasi
                            </label>
                            <select
                                id="priority-mode"
                                v-model="form.priority_mode"
                                class="mt-2 min-h-11 w-full rounded-md border border-artisan-border-muted bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            >
                                <option v-for="(label, value) in priorityModes" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                            <p v-if="form.errors.priority_mode" class="mt-1 text-sm font-medium text-rose-800" role="alert">
                                {{ form.errors.priority_mode }}
                            </p>
                        </div>

                        <fieldset>
                            <legend class="text-sm font-bold text-artisan-brown">Penerima</legend>
                            <div class="mt-2 space-y-2">
                                <label
                                    v-for="(label, role) in recipientRoles"
                                    :key="role"
                                    :for="`recipient-${role}`"
                                    class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-2 text-sm text-artisan-text-soft hover:bg-artisan-cream"
                                >
                                    <input
                                        :id="`recipient-${role}`"
                                        v-model="form.recipient_roles"
                                        type="checkbox"
                                        :value="role"
                                        class="h-4 w-4 accent-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                    />
                                    <span>{{ label }}</span>
                                </label>
                            </div>
                            <p v-if="form.errors.recipient_roles" class="mt-1 text-sm font-medium text-rose-800" role="alert">
                                {{ form.errors.recipient_roles }}
                            </p>
                        </fieldset>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-artisan-primary-hover px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-artisan-primary-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-brown disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <Save class="h-4 w-4" aria-hidden="true" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan pengaturan' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
