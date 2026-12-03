<script setup lang="ts">
import { useForm, Head } from '@inertiajs/vue3';
import { Lock, Mail, ArrowRight, ShieldCheck, UserCheck, AlertCircle } from 'lucide-vue-next';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};

const fillQuickCredentials = (role: 'owner' | 'staff') => {
    if (role === 'owner') {
        form.email = 'owner@bolensansaisha.com';
        form.password = 'password123';
    } else {
        form.email = 'staff@bolensansaisha.com';
        form.password = 'password123';
    }
};
</script>

<template>
    <Head title="Masuk Sistem - Bolen Sansaisha" />

    <div class="min-h-screen bg-artisan-cream text-artisan-text flex flex-col justify-center items-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-md">
            <div class="mb-4 flex justify-end">
                <ThemeToggle />
            </div>

            <!-- Brand Logo & Header -->
            <div class="text-center mb-8">
                <img src="/images/logo-bolen-sansaisha.png" alt="" class="mx-auto mb-3 block h-14 w-14 object-contain" />
                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-artisan-brown tracking-tight">
                    Bolen Sansaisha
                </h1>
                <p class="text-xs sm:text-sm text-artisan-muted mt-1 font-medium">
                    Sistem Informasi & Manajemen Operasional
                </p>
            </div>

            <!-- Login Card -->
            <div class="bg-white border border-artisan-border rounded-2xl p-6 sm:p-8 shadow-sm">
                <div class="mb-6">
                    <h2 class="font-serif text-lg font-bold text-artisan-brown">Masuk ke Akun Anda</h2>
                    <p class="text-xs text-artisan-muted mt-0.5">Silakan masukkan email dan kata sandi yang terdaftar.</p>
                </div>

                <!-- General Error Banner -->
                <div 
                    v-if="form.errors.email && !form.errors.email.includes('The email field')" 
                    class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2"
                >
                    <AlertCircle class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                    <span>{{ form.errors.email }}</span>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Alamat Email
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-artisan-muted">
                                <Mail class="w-4 h-4" />
                            </div>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="nama@bolensansaisha.com"
                                class="w-full pl-9 pr-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text placeholder-artisan-muted/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent focus:border-transparent transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-artisan-muted">
                                <Lock class="w-4 h-4" />
                            </div>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full pl-9 pr-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text placeholder-artisan-muted/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent focus:border-transparent transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="w-4 h-4 rounded text-artisan-accent border-artisan-border focus:ring-artisan-accent"
                            />
                            <span class="text-xs text-artisan-muted">Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full mt-2 py-2.5 px-4 rounded-lg bg-artisan-accent hover:bg-artisan-accent-hover text-white text-xs font-bold tracking-wide transition-colors flex items-center justify-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-artisan-accent focus:ring-offset-2 disabled:opacity-60 cursor-pointer"
                    >
                        <span v-if="!form.processing">Masuk ke Sistem</span>
                        <span v-else>Memverifikasi Akun...</span>
                        <ArrowRight v-if="!form.processing" class="w-4 h-4" />
                    </button>
                </form>

                <!-- Quick Fill Helper for Easy Testing -->
                <div class="mt-6 pt-5 border-t border-artisan-border">
                    <p class="text-[11px] font-semibold text-artisan-muted text-center mb-2.5">
                        Akses Cepat Akun Pengujian:
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="fillQuickCredentials('owner')"
                            class="px-2.5 py-2 rounded-md border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-[11px] font-semibold text-artisan-brown flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <ShieldCheck class="w-3.5 h-3.5 text-artisan-accent" />
                            <span>Akun Pemilik</span>
                        </button>
                        <button
                            type="button"
                            @click="fillQuickCredentials('staff')"
                            class="px-2.5 py-2 rounded-md border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-[11px] font-semibold text-artisan-brown flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <UserCheck class="w-3.5 h-3.5 text-amber-700" />
                            <span>Akun Staf Kasir</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer Note -->
            <p class="text-center text-xs text-artisan-muted mt-6">
                Sistem internal khusus pemilik dan staf resmi Bolen Sansaisha.
            </p>
        </div>
    </div>
</template>
