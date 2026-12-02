<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, Save } from 'lucide-vue-next';

interface UserData {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'staff';
    is_active: boolean;
}

const props = defineProps<{
    user: UserData;
}>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    role: props.user.role,
    is_active: props.user.is_active,
});

const submit = () => {
    form.put(`/owner/users/${props.user.id}`);
};
</script>

<template>
    <AppLayout>
        <Head title="Ubah Pengguna - Bolen Sansaisha" />

        <div class="max-w-2xl mx-auto space-y-6">
            <!-- Header with Back Link -->
            <div class="flex items-center gap-3">
                <Link
                    href="/owner/users"
                    class="p-2 rounded-lg border border-artisan-border bg-white text-artisan-muted hover:text-artisan-brown hover:bg-artisan-cream transition-colors"
                    aria-label="Kembali ke daftar pengguna"
                >
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="font-serif text-2xl font-bold text-artisan-brown">Ubah Pengguna: {{ props.user.name }}</h2>
                    <p class="text-xs text-artisan-muted mt-0.5">Perbarui profil, peran, atau status aktif pengguna.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="bg-white border border-artisan-border rounded-2xl p-6 sm:p-8 shadow-sm">
                <form @submit.prevent="submit" class="space-y-5">
                    <!-- Name Field -->
                    <div>
                        <label for="name" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Nama Lengkap
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent"
                        />
                        <p v-if="form.errors.name" class="text-rose-600 text-xs mt-1">{{ form.errors.name }}</p>
                    </div>

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Alamat Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent"
                        />
                        <p v-if="form.errors.email" class="text-rose-600 text-xs mt-1">{{ form.errors.email }}</p>
                    </div>

                    <!-- Optional Password Change -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Ganti Kata Sandi (Opsional)
                        </label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            placeholder="Biarkan kosong jika tidak ingin mengubah sandi"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text placeholder-artisan-muted/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent"
                        />
                        <p v-if="form.errors.password" class="text-rose-600 text-xs mt-1">{{ form.errors.password }}</p>
                    </div>

                    <!-- Role Selection -->
                    <div>
                        <label class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Peran Pengguna (Hak Akses)
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label 
                                :class="[
                                    'p-3.5 rounded-lg border cursor-pointer transition-colors flex items-start gap-3',
                                    form.role === 'staff' ? 'bg-artisan-surface-soft border-artisan-accent' : 'bg-artisan-cream/40 border-artisan-border'
                                ]"
                            >
                                <input
                                    v-model="form.role"
                                    type="radio"
                                    value="staff"
                                    class="mt-0.5 text-artisan-accent focus:ring-artisan-accent"
                                />
                                <div>
                                    <span class="text-xs font-bold text-artisan-brown block">Staf Operasional</span>
                                    <span class="text-[11px] text-artisan-muted block mt-0.5">Membuat pesanan POS/PO, mencatat pembayaran, melihat kalender.</span>
                                </div>
                            </label>

                            <label 
                                :class="[
                                    'p-3.5 rounded-lg border cursor-pointer transition-colors flex items-start gap-3',
                                    form.role === 'owner' ? 'bg-artisan-surface-soft border-artisan-accent' : 'bg-artisan-cream/40 border-artisan-border'
                                ]"
                            >
                                <input
                                    v-model="form.role"
                                    type="radio"
                                    value="owner"
                                    class="mt-0.5 text-artisan-accent focus:ring-artisan-accent"
                                />
                                <div>
                                    <span class="text-xs font-bold text-artisan-brown block">Pemilik (Owner)</span>
                                    <span class="text-[11px] text-artisan-muted block mt-0.5">Akses penuh untuk katalog, pesanan, pembayaran, laporan, dan pengelolaan staf.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Status Toggle -->
                    <div class="pt-2">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                :disabled="props.user.id === $page.props.auth.user?.id"
                                class="w-4 h-4 rounded text-artisan-accent border-artisan-border focus:ring-artisan-accent disabled:opacity-50"
                            />
                            <div>
                                <span class="text-xs font-semibold text-artisan-brown block">Akun Aktif</span>
                                <span class="text-[11px] text-artisan-muted block">
                                    {{ props.user.id === $page.props.auth.user?.id ? 'Anda tidak dapat menonaktifkan akun sendiri.' : 'Nonaktifkan untuk memblokir akses pengguna ini ke sistem.' }}
                                </span>
                            </div>
                        </label>
                    </div>

                    <!-- Actions -->
                    <div class="pt-4 border-t border-artisan-border flex items-center justify-end gap-3">
                        <Link
                            href="/owner/users"
                            class="px-4 py-2 text-xs font-semibold text-artisan-muted hover:text-artisan-brown"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 rounded-lg bg-artisan-accent hover:bg-artisan-accent-hover text-white text-xs font-bold flex items-center gap-2 transition-colors shadow-xs disabled:opacity-60 cursor-pointer"
                        >
                            <Save class="w-4 h-4" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Perbarui Pengguna' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
