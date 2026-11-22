<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, Save, AlertCircle } from 'lucide-vue-next';

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'staff',
    is_active: true,
});

const submit = () => {
    form.post('/owner/users');
};
</script>

<template>
    <AppLayout>
        <Head title="Tambah Pengguna Baru - Bolen Sansaisha" />

        <div class="max-w-2xl mx-auto space-y-6">
            <!-- Header with Back Link -->
            <div class="flex items-center gap-3">
                <Link
                    href="/owner/users"
                    class="p-2 rounded-lg border border-[#EADBCE] bg-white text-[#7A6F68] hover:text-[#5C3317] hover:bg-[#FDF8F3] transition-colors"
                    aria-label="Kembali ke daftar pengguna"
                >
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="font-serif text-2xl font-bold text-[#5C3317]">Tambah Pengguna Baru</h2>
                    <p class="text-xs text-[#7A6F68] mt-0.5">Buat akun untuk staf atau pemilik usaha baru.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="bg-white border border-[#EADBCE] rounded-2xl p-6 sm:p-8 shadow-sm">
                <form @submit.prevent="submit" class="space-y-5">
                    <!-- Name Field -->
                    <div>
                        <label for="name" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Nama Lengkap
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Contoh: Budi Santoso"
                            class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg text-[#2C2420] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C06030]"
                        />
                        <p v-if="form.errors.name" class="text-rose-600 text-xs mt-1">{{ form.errors.name }}</p>
                    </div>

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Alamat Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="nama@bolensansaisha.com"
                            class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg text-[#2C2420] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C06030]"
                        />
                        <p v-if="form.errors.email" class="text-rose-600 text-xs mt-1">{{ form.errors.email }}</p>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Kata Sandi (Password)
                        </label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            required
                            placeholder="Minimal 8 karakter"
                            class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg text-[#2C2420] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#C06030]"
                        />
                        <p v-if="form.errors.password" class="text-rose-600 text-xs mt-1">{{ form.errors.password }}</p>
                    </div>

                    <!-- Role Selection -->
                    <div>
                        <label class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Peran Pengguna (Hak Akses)
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label 
                                :class="[
                                    'p-3.5 rounded-lg border cursor-pointer transition-colors flex items-start gap-3',
                                    form.role === 'staff' ? 'bg-[#F4E9DF] border-[#C06030]' : 'bg-[#FDF8F3]/40 border-[#EADBCE]'
                                ]"
                            >
                                <input
                                    v-model="form.role"
                                    type="radio"
                                    value="staff"
                                    class="mt-0.5 text-[#C06030] focus:ring-[#C06030]"
                                />
                                <div>
                                    <span class="text-xs font-bold text-[#5C3317] block">Staf Operasional</span>
                                    <span class="text-[11px] text-[#7A6F68] block mt-0.5">Membuat pesanan POS/PO, mencatat pembayaran, melihat kalender.</span>
                                </div>
                            </label>

                            <label 
                                :class="[
                                    'p-3.5 rounded-lg border cursor-pointer transition-colors flex items-start gap-3',
                                    form.role === 'owner' ? 'bg-[#F4E9DF] border-[#C06030]' : 'bg-[#FDF8F3]/40 border-[#EADBCE]'
                                ]"
                            >
                                <input
                                    v-model="form.role"
                                    type="radio"
                                    value="owner"
                                    class="mt-0.5 text-[#C06030] focus:ring-[#C06030]"
                                />
                                <div>
                                    <span class="text-xs font-bold text-[#5C3317] block">Pemilik (Owner)</span>
                                    <span class="text-[11px] text-[#7A6F68] block mt-0.5">Akses penuh: kelola produk, harga, HPP, laporan keuangan, dan staf.</span>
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
                                class="w-4 h-4 rounded text-[#C06030] border-[#EADBCE] focus:ring-[#C06030]"
                            />
                            <div>
                                <span class="text-xs font-semibold text-[#5C3317] block">Akun Aktif</span>
                                <span class="text-[11px] text-[#7A6F68] block">Pengguna dapat langsung login ke dalam sistem.</span>
                            </div>
                        </label>
                    </div>

                    <!-- Actions -->
                    <div class="pt-4 border-t border-[#EADBCE] flex items-center justify-end gap-3">
                        <Link
                            href="/owner/users"
                            class="px-4 py-2 text-xs font-semibold text-[#7A6F68] hover:text-[#5C3317]"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 rounded-lg bg-[#C06030] hover:bg-[#A74E24] text-white text-xs font-bold flex items-center gap-2 transition-colors shadow-xs disabled:opacity-60 cursor-pointer"
                        >
                            <Save class="w-4 h-4" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pengguna' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
