<script setup lang="ts">
import { useForm, Head } from '@inertiajs/vue3';
import { Lock, Mail, ArrowRight, ShieldCheck, UserCheck, AlertCircle } from 'lucide-vue-next';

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

    <div class="min-h-screen bg-[#FDF8F3] text-[#2C2420] flex flex-col justify-center items-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-md">
            <!-- Brand Logo & Header -->
            <div class="text-center mb-8">
                <div class="w-14 h-14 rounded-2xl bg-[#C06030] text-white font-serif font-bold text-2xl flex items-center justify-center mx-auto shadow-md mb-3">
                    BS
                </div>
                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#5C3317] tracking-tight">
                    Bolen Sansaisha
                </h1>
                <p class="text-xs sm:text-sm text-[#7A6F68] mt-1 font-medium">
                    Sistem Informasi & Manajemen Operasional
                </p>
            </div>

            <!-- Login Card -->
            <div class="bg-white border border-[#EADBCE] rounded-2xl p-6 sm:p-8 shadow-sm">
                <div class="mb-6">
                    <h2 class="font-serif text-lg font-bold text-[#5C3317]">Masuk ke Akun Anda</h2>
                    <p class="text-xs text-[#7A6F68] mt-0.5">Silakan masukkan email dan kata sandi yang terdaftar.</p>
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
                        <label for="email" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Alamat Email
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#7A6F68]">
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
                                class="w-full pl-9 pr-3 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg text-[#2C2420] placeholder-[#7A6F68]/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C06030] focus:border-transparent transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#7A6F68]">
                                <Lock class="w-4 h-4" />
                            </div>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full pl-9 pr-3 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg text-[#2C2420] placeholder-[#7A6F68]/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C06030] focus:border-transparent transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="w-4 h-4 rounded text-[#C06030] border-[#EADBCE] focus:ring-[#C06030]"
                            />
                            <span class="text-xs text-[#7A6F68]">Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full mt-2 py-2.5 px-4 rounded-lg bg-[#C06030] hover:bg-[#A74E24] text-white text-xs font-bold tracking-wide transition-colors flex items-center justify-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-[#C06030] focus:ring-offset-2 disabled:opacity-60 cursor-pointer"
                    >
                        <span v-if="!form.processing">Masuk ke Sistem</span>
                        <span v-else>Memverifikasi Akun...</span>
                        <ArrowRight v-if="!form.processing" class="w-4 h-4" />
                    </button>
                </form>

                <!-- Quick Fill Helper for Easy Testing -->
                <div class="mt-6 pt-5 border-t border-[#EADBCE]">
                    <p class="text-[11px] font-semibold text-[#7A6F68] text-center mb-2.5">
                        Akses Cepat Akun Pengujian:
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="fillQuickCredentials('owner')"
                            class="px-2.5 py-2 rounded-md border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[11px] font-semibold text-[#5C3317] flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <ShieldCheck class="w-3.5 h-3.5 text-[#C06030]" />
                            <span>Akun Pemilik</span>
                        </button>
                        <button
                            type="button"
                            @click="fillQuickCredentials('staff')"
                            class="px-2.5 py-2 rounded-md border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[11px] font-semibold text-[#5C3317] flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <UserCheck class="w-3.5 h-3.5 text-amber-700" />
                            <span>Akun Staf Kasir</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer Note -->
            <p class="text-center text-xs text-[#7A6F68] mt-6">
                Sistem internal khusus pemilik dan staf resmi Bolen Sansaisha.
            </p>
        </div>
    </div>
</template>
