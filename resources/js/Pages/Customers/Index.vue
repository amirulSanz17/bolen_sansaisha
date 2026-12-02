<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Search, UserPlus, Edit3, X, Save, UserRound, Phone, MapPin } from 'lucide-vue-next';
import type { Customer } from '@/types';

const props = defineProps<{
    customers: {
        data: Customer[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    filters: {
        search?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
let searchTimer: ReturnType<typeof setTimeout>;

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            '/customers',
            { search: search.value || undefined },
            { preserveState: true, replace: true }
        );
    }, 300);
});

const modalOpen = ref(false);
const editing = ref<Customer | null>(null);

const form = useForm({
    name: '',
    phone: '',
    address: '',
    address_label: 'Alamat Utama',
    notes: '',
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.address_label = 'Alamat Utama';
    modalOpen.value = true;
};

const openEdit = (customer: Customer) => {
    editing.value = customer;
    form.clearErrors();
    const defaultAddr = customer.addresses?.find((a) => a.is_default) ?? customer.addresses?.[0];
    form.name = customer.name;
    form.phone = customer.phone ?? '';
    form.address = defaultAddr?.address ?? '';
    form.address_label = defaultAddr?.label ?? 'Alamat Utama';
    form.notes = customer.notes ?? '';
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editing.value = null;
};

const submit = () => {
    if (editing.value) {
        form.put(`/customers/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post('/customers', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && modalOpen.value) {
        closeModal();
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <AppLayout>
        <Head title="Data Pelanggan - Bolen Sansaisha" />

        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Data Pelanggan</h1>
                    <p class="text-xs sm:text-sm text-artisan-muted mt-0.5">
                        Daftar pelanggan untuk pemesanan Pre-Order (PO) dan pelanggan tetap POS.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreate"
                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold shadow-xs"
                >
                    <UserPlus class="w-4 h-4" aria-hidden="true" />
                    <span>Tambah Pelanggan</span>
                </button>
            </div>

            <!-- Search Bar -->
            <div class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs">
                <label for="cust-search" class="sr-only">Cari pelanggan</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-artisan-muted">
                        <Search class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <input
                        id="cust-search"
                        v-model="search"
                        type="text"
                        placeholder="Cari nama pelanggan atau nomor HP..."
                        class="w-full pl-9 pr-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                    />
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="customers.data.length === 0" class="bg-white border border-artisan-border rounded-xl p-8 text-center">
                <UserRound class="w-10 h-10 mx-auto text-artisan-muted mb-3" aria-hidden="true" />
                <h2 class="font-serif text-base font-bold text-artisan-brown">Belum ada data pelanggan</h2>
                <p class="text-xs text-artisan-muted mt-1 mb-4">
                    {{ filters.search ? 'Tidak ditemukan pelanggan sesuai kata kunci pencarian.' : 'Tambahkan pelanggan pertama untuk mempermudah pencatatan Pre-Order.' }}
                </p>
                <button
                    type="button"
                    @click="openCreate"
                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold"
                >
                    <UserPlus class="w-4 h-4" aria-hidden="true" />
                    <span>Tambah Pelanggan</span>
                </button>
            </div>

            <!-- Mobile Cards -->
            <div v-else class="space-y-3 md:hidden">
                <div
                    v-for="c in customers.data"
                    :key="c.id"
                    class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs space-y-2.5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-sm text-artisan-brown">{{ c.name }}</h2>
                            <p v-if="c.phone" class="text-xs text-artisan-muted flex items-center gap-1 mt-0.5">
                                <Phone class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>{{ c.phone }}</span>
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-artisan-cream border border-artisan-border text-[11px] font-semibold text-artisan-brown">
                            {{ c.orders_count ?? 0 }} pesanan
                        </span>
                    </div>

                    <p v-if="c.addresses && c.addresses.length > 0" class="text-xs text-artisan-muted flex items-start gap-1.5">
                        <MapPin class="w-3.5 h-3.5 shrink-0 mt-0.5" aria-hidden="true" />
                        <span>{{ c.addresses[0].address }}</span>
                    </p>

                    <button
                        type="button"
                        @click="openEdit(c)"
                        class="min-h-11 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-xs font-bold"
                    >
                        <Edit3 class="w-4 h-4" aria-hidden="true" />
                        <span>Ubah Data</span>
                    </button>
                </div>
            </div>

            <!-- Desktop Table -->
            <div v-if="customers.data.length > 0" class="hidden md:block bg-white border border-artisan-border rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-artisan-cream border-b border-artisan-border text-artisan-brown font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-5 py-3.5">Nama Pelanggan</th>
                                <th class="px-5 py-3.5">No. HP / WhatsApp</th>
                                <th class="px-5 py-3.5">Alamat Utama</th>
                                <th class="px-5 py-3.5">Riwayat Pesanan</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-artisan-border">
                            <tr v-for="c in customers.data" :key="c.id" class="hover:bg-artisan-cream/60">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-sm text-artisan-brown">{{ c.name }}</div>
                                    <div v-if="c.notes" class="text-[11px] text-artisan-muted mt-0.5">{{ c.notes }}</div>
                                </td>
                                <td class="px-5 py-4 text-artisan-brown">{{ c.phone || '-' }}</td>
                                <td class="px-5 py-4 text-artisan-muted max-w-xs">
                                    {{ c.addresses && c.addresses.length > 0 ? c.addresses[0].address : '-' }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-artisan-brown">{{ c.orders_count ?? 0 }} transaksi</td>
                                <td class="px-5 py-4 text-right">
                                    <button
                                        type="button"
                                        @click="openEdit(c)"
                                        class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-artisan-border text-artisan-brown hover:bg-artisan-cream font-semibold text-xs"
                                    >
                                        <Edit3 class="w-3.5 h-3.5" aria-hidden="true" />
                                        <span>Ubah</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="customers.links.length > 3" class="px-5 py-3 border-t border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <span class="text-xs text-artisan-muted">Total: {{ customers.total }} pelanggan</span>
                    <div class="flex gap-1">
                        <Link
                            v-for="(link, i) in customers.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1 rounded text-xs font-semibold',
                                link.active ? 'bg-artisan-primary text-white' : 'text-artisan-brown hover:bg-white',
                                !link.url ? 'opacity-40 pointer-events-none' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit Customer Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cust-modal-title"
            @click.self="closeModal"
        >
            <div class="bg-white border border-artisan-border rounded-xl w-full max-w-md shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <h2 id="cust-modal-title" class="font-serif text-lg font-bold text-artisan-brown">
                        {{ editing ? 'Ubah Data Pelanggan' : 'Tambah Pelanggan Baru' }}
                    </h2>
                    <button
                        type="button"
                        @click="closeModal"
                        class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-md text-artisan-muted hover:text-artisan-brown"
                        aria-label="Tutup jendela pelanggan"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="submit" class="p-5 space-y-4">
                    <div>
                        <label for="c-name" class="block text-xs font-semibold text-artisan-brown mb-1.5">Nama Pelanggan *</label>
                        <input
                            id="c-name"
                            v-model="form.name"
                            type="text"
                            required
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        />
                        <p v-if="form.errors.name" class="text-rose-700 text-xs mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label for="c-phone" class="block text-xs font-semibold text-artisan-brown mb-1.5">Nomor HP / WhatsApp</label>
                        <input
                            id="c-phone"
                            v-model="form.phone"
                            type="text"
                            placeholder="08xxxxxxxxxx"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        />
                    </div>

                    <div>
                        <label for="c-addr" class="block text-xs font-semibold text-artisan-brown mb-1.5">Alamat Lengkap</label>
                        <textarea
                            id="c-addr"
                            v-model="form.address"
                            rows="2"
                            placeholder="Alamat pengiriman atau domisili"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        ></textarea>
                    </div>

                    <div>
                        <label for="c-notes" class="block text-xs font-semibold text-artisan-brown mb-1.5">Catatan (Opsional)</label>
                        <input
                            id="c-notes"
                            v-model="form.notes"
                            type="text"
                            placeholder="Preferensi rasa atau catatan khusus"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        />
                    </div>

                    <div class="pt-3 border-t border-artisan-border flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closeModal"
                            class="min-h-11 px-4 py-2 text-xs font-semibold text-artisan-muted"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="min-h-11 px-5 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
                        >
                            <Save class="w-4 h-4" aria-hidden="true" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pelanggan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
