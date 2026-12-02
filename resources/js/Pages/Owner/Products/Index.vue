<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact } from '@/utils/currency';
import {
    Plus,
    Edit3,
    Package,
    Layers,
    X,
    Save,
    Tag,
    Info,
} from 'lucide-vue-next';
import type { Product, ProductPackage } from '@/types';

const props = defineProps<{
    products: Product[];
    packages: ProductPackage[];
}>();

const activeTab = ref<'variants' | 'packages'>('variants');

// Product Modal State
const productModalOpen = ref(false);
const editingProduct = ref<Product | null>(null);

const productForm = useForm({
    name: '',
    description: '',
    is_active: true,
    sort_order: 0,
});

const openCreateProduct = () => {
    editingProduct.value = null;
    productForm.reset();
    productForm.clearErrors();
    productForm.name = '';
    productForm.description = '';
    productForm.is_active = true;
    productForm.sort_order = props.products.length + 1;
    productModalOpen.value = true;
};

const openEditProduct = (product: Product) => {
    editingProduct.value = product;
    productForm.clearErrors();
    productForm.name = product.name;
    productForm.description = product.description ?? '';
    productForm.is_active = product.is_active;
    productForm.sort_order = product.sort_order;
    productModalOpen.value = true;
};

const closeProductModal = () => {
    productModalOpen.value = false;
    editingProduct.value = null;
};

const submitProduct = () => {
    if (editingProduct.value) {
        productForm.put(`/owner/products/${editingProduct.value.id}`, {
            preserveScroll: true,
            onSuccess: () => closeProductModal(),
        });
    } else {
        productForm.post('/owner/products', {
            preserveScroll: true,
            onSuccess: () => closeProductModal(),
        });
    }
};

// Package Modal State
const packageModalOpen = ref(false);
const editingPackage = ref<ProductPackage | null>(null);

const packageForm = useForm({
    name: '',
    quantity: 5,
    allow_mix: true,
    mix_selling_price: null as number | null,
    is_active: true,
    sort_order: 0,
});

const allowedPackageSizes = [1, 5, 6, 8, 10];
const isUnsupportedPackageSize = computed(() => !allowedPackageSizes.includes(Number(packageForm.quantity)));

const openCreatePackage = () => {
    editingPackage.value = null;
    packageForm.reset();
    packageForm.clearErrors();
    packageForm.name = '';
    packageForm.quantity = 5;
    packageForm.allow_mix = true;
    packageForm.mix_selling_price = null;
    packageForm.is_active = true;
    packageForm.sort_order = props.packages.length + 1;
    packageModalOpen.value = true;
};

const openEditPackage = (pkg: ProductPackage) => {
    editingPackage.value = pkg;
    packageForm.clearErrors();
    packageForm.name = pkg.name;
    packageForm.quantity = pkg.quantity;
    packageForm.allow_mix = pkg.allow_mix;
    packageForm.mix_selling_price = pkg.mix_selling_price !== null ? Number(pkg.mix_selling_price) : null;
    packageForm.is_active = pkg.is_active;
    packageForm.sort_order = pkg.sort_order;
    packageModalOpen.value = true;
};

const closePackageModal = () => {
    packageModalOpen.value = false;
    editingPackage.value = null;
};

const submitPackage = () => {
    if (isUnsupportedPackageSize.value) {
        return;
    }

    if (editingPackage.value) {
        packageForm.put(`/owner/packages/${editingPackage.value.id}`, {
            preserveScroll: true,
            onSuccess: () => closePackageModal(),
        });
    } else {
        packageForm.post('/owner/packages', {
            preserveScroll: true,
            onSuccess: () => closePackageModal(),
        });
    }
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') {
        if (productModalOpen.value) closeProductModal();
        if (packageModalOpen.value) closePackageModal();
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <AppLayout>
        <Head title="Varian & Ukuran Paket - Bolen Sansaisha" />

        <div class="space-y-6">
            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Varian Bolen &amp; Ukuran Paket</h1>
                    <p class="text-xs sm:text-sm text-artisan-muted mt-0.5">
                        Kelola varian, ukuran paket, dan harga jual yang ditetapkan secara manual.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/owner/pricing"
                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-artisan-border bg-white hover:bg-artisan-cream text-artisan-brown text-xs font-bold transition-colors"
                    >
                        <Tag class="w-4 h-4 text-artisan-primary" aria-hidden="true" />
                        <span>Atur Matriks Harga</span>
                    </Link>

                    <button
                        v-if="activeTab === 'variants'"
                        type="button"
                        @click="openCreateProduct"
                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold transition-colors shadow-xs"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        <span>Tambah Varian</span>
                    </button>

                    <button
                        v-else
                        type="button"
                        @click="openCreatePackage"
                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold transition-colors shadow-xs"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        <span>Tambah Paket</span>
                    </button>
                </div>
            </div>

            <!-- Tabs -->
            <div class="border-b border-artisan-border flex gap-2" role="tablist" aria-label="Kategori katalog">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'variants'"
                    @click="activeTab = 'variants'"
                    :class="[
                        'min-h-11 px-4 py-2.5 text-xs font-bold border-b-2 inline-flex items-center gap-2 transition-colors',
                        activeTab === 'variants'
                            ? 'border-artisan-primary text-artisan-primary-hover'
                            : 'border-transparent text-artisan-muted hover:text-artisan-brown'
                    ]"
                >
                    <Package class="w-4 h-4" aria-hidden="true" />
                    <span>Varian Produk ({{ products.length }})</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'packages'"
                    @click="activeTab = 'packages'"
                    :class="[
                        'min-h-11 px-4 py-2.5 text-xs font-bold border-b-2 inline-flex items-center gap-2 transition-colors',
                        activeTab === 'packages'
                            ? 'border-artisan-primary text-artisan-primary-hover'
                            : 'border-transparent text-artisan-muted hover:text-artisan-brown'
                    ]"
                >
                    <Layers class="w-4 h-4" aria-hidden="true" />
                    <span>Ukuran Paket ({{ packages.length }})</span>
                </button>
            </div>

            <!-- Tab 1: Varian Produk -->
            <section v-if="activeTab === 'variants'" aria-label="Daftar varian produk">
                <!-- Empty State -->
                <div v-if="products.length === 0" class="bg-white border border-artisan-border rounded-xl p-8 text-center">
                    <Package class="w-10 h-10 mx-auto text-artisan-muted mb-3" aria-hidden="true" />
                    <h2 class="font-serif text-base font-bold text-artisan-brown">Belum ada varian produk</h2>
                    <p class="text-xs text-artisan-muted mt-1 mb-4">Tambahkan varian bolen untuk mulai mengatur harga jual.</p>
                    <button
                        type="button"
                        @click="openCreateProduct"
                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        <span>Tambah Varian</span>
                    </button>
                </div>

                <!-- Mobile Card List -->
                <div v-else class="space-y-3 md:hidden">
                    <div
                        v-for="item in products"
                        :key="item.id"
                        class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs space-y-3"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="font-bold text-sm text-artisan-brown">{{ item.name }}</h2>
                                <p v-if="item.description" class="text-xs text-artisan-muted mt-0.5">{{ item.description }}</p>
                            </div>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded text-[11px] font-bold border shrink-0',
                                    item.is_active
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                        : 'bg-stone-100 text-stone-700 border-stone-300'
                                ]"
                            >
                                {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-artisan-surface-soft text-xs">
                            <div>
                                <span class="text-artisan-muted block text-[11px]">Kombinasi harga terisi</span>
                                <span class="font-semibold text-artisan-brown">
                                    {{ item.configured_prices_count ?? 0 }} / {{ packages.length }} ukuran
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="openEditProduct(item)"
                            class="min-h-11 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-xs font-bold"
                        >
                            <Edit3 class="w-4 h-4" aria-hidden="true" />
                            <span>Ubah Varian</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div v-if="products.length > 0" class="hidden md:block bg-white border border-artisan-border rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-artisan-cream border-b border-artisan-border text-artisan-brown font-bold uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="px-5 py-3.5">Urutan</th>
                                    <th class="px-5 py-3.5">Nama Varian</th>
                                    <th class="px-5 py-3.5">Harga Terisi</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-artisan-border">
                                <tr v-for="item in products" :key="item.id" class="hover:bg-artisan-cream/60 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-artisan-muted">#{{ item.sort_order }}</td>
                                    <td class="px-5 py-4">
                                        <div class="font-bold text-artisan-brown text-sm">{{ item.name }}</div>
                                        <div v-if="item.description" class="text-artisan-muted mt-0.5">{{ item.description }}</div>
                                    </td>

                                    <td class="px-5 py-4 text-artisan-brown">
                                        {{ item.configured_prices_count ?? 0 }} / {{ packages.length }} paket terisi
                                    </td>
                                    <td class="px-5 py-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2.5 py-1 rounded text-[11px] font-bold border',
                                                item.is_active
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                    : 'bg-stone-100 text-stone-700 border-stone-300'
                                            ]"
                                        >
                                            {{ item.is_active ? 'Aktif Dijual' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <button
                                            type="button"
                                            @click="openEditProduct(item)"
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-artisan-border text-artisan-brown hover:bg-artisan-cream font-semibold text-xs transition-colors"
                                        >
                                            <Edit3 class="w-3.5 h-3.5" aria-hidden="true" />
                                            <span>Ubah</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Tab 2: Ukuran Paket -->
            <section v-else aria-label="Daftar ukuran paket" class="space-y-4">
                <div class="bg-artisan-cream border border-artisan-border rounded-xl p-4 flex items-start gap-3 text-xs text-artisan-brown">
                    <Info class="w-4 h-4 text-artisan-primary shrink-0 mt-0.5" aria-hidden="true" />
                    <div>
                        <span class="font-bold">Aturan Paket Bolen Sansaisha:</span>
                        Paket yang tersedia meliputi Satuan, Isi 5, Isi 6, Isi 8, dan Isi 10.
                        <span class="font-semibold">Paket isi 4 tidak diperbolehkan</span> pada sistem maupun antarmuka.
                        Paket campuran menggunakan harga manual yang sama untuk seluruh komposisi pada ukuran tersebut.
                    </div>
                </div>

                <!-- Mobile Card List -->
                <div class="space-y-3 md:hidden">
                    <div
                        v-for="pkg in packages"
                        :key="pkg.id"
                        class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs space-y-3"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="font-bold text-sm text-artisan-brown">{{ pkg.name }} ({{ pkg.quantity }} pcs)</h2>
                                <span class="text-[11px] text-artisan-muted">
                                    {{ pkg.allow_mix ? 'Mendukung Paket Campuran (Mix)' : 'Khusus Varian Tunggal' }}
                                </span>
                            </div>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded text-[11px] font-bold border shrink-0',
                                    pkg.is_active
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                        : 'bg-stone-100 text-stone-700 border-stone-300'
                                ]"
                            >
                                {{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-artisan-surface-soft text-xs">
                            <div>
                                <span class="text-artisan-muted block text-[11px]">Harga Paket Mix</span>
                                <span class="font-bold text-artisan-brown">
                                    {{ pkg.allow_mix ? (pkg.mix_selling_price !== null ? formatRupiahExact(pkg.mix_selling_price) : 'Belum diatur') : '-' }}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="openEditPackage(pkg)"
                            class="min-h-11 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-xs font-bold"
                        >
                            <Edit3 class="w-4 h-4" aria-hidden="true" />
                            <span>Atur Paket &amp; Harga Mix</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div class="hidden md:block bg-white border border-artisan-border rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-artisan-cream border-b border-artisan-border text-artisan-brown font-bold uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="px-5 py-3.5">Nama Paket</th>
                                    <th class="px-5 py-3.5">Isi</th>
                                    <th class="px-5 py-3.5">Paket Campuran (Mix)</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-artisan-border">
                                <tr v-for="pkg in packages" :key="pkg.id" class="hover:bg-artisan-cream/60 transition-colors">
                                    <td class="px-5 py-4 font-bold text-artisan-brown text-sm">{{ pkg.name }}</td>
                                    <td class="px-5 py-4 font-semibold text-artisan-brown">{{ pkg.quantity }} pcs</td>
                                    <td class="px-5 py-4">
                                        <template v-if="pkg.allow_mix">
                                            <div class="font-bold text-artisan-brown">
                                                {{ pkg.mix_selling_price !== null ? formatRupiahExact(pkg.mix_selling_price) : 'Harga belum diisi' }}
                                            </div>
                                        </template>
                                        <span v-else class="text-artisan-muted">Tidak berlaku (satuan)</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2.5 py-1 rounded text-[11px] font-bold border',
                                                pkg.is_active
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                    : 'bg-stone-100 text-stone-700 border-stone-300'
                                            ]"
                                        >
                                            {{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <button
                                            type="button"
                                            @click="openEditPackage(pkg)"
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-artisan-border text-artisan-brown hover:bg-artisan-cream font-semibold text-xs transition-colors"
                                        >
                                            <Edit3 class="w-3.5 h-3.5" aria-hidden="true" />
                                            <span>Atur</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        <!-- Product Create / Edit Modal -->
        <div
            v-if="productModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="product-modal-title"
            @click.self="closeProductModal"
        >
            <div class="bg-white border border-artisan-border rounded-xl w-full max-w-lg shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <h2 id="product-modal-title" class="font-serif text-lg font-bold text-artisan-brown">
                        {{ editingProduct ? 'Ubah Varian Bolen' : 'Tambah Varian Bolen' }}
                    </h2>
                    <button
                        type="button"
                        @click="closeProductModal"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md text-artisan-muted hover:text-artisan-brown hover:bg-white"
                        aria-label="Tutup jendela varian"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="submitProduct" class="p-5 space-y-4">
                    <div>
                        <label for="prod-name" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Nama Varian Produk
                        </label>
                        <input
                            id="prod-name"
                            v-model="productForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Bolen isi cokelat"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        />
                        <p v-if="productForm.errors.name" class="text-rose-700 text-xs mt-1">{{ productForm.errors.name }}</p>
                    </div>

                    <div>
                        <label for="prod-desc" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Catatan Varian (Opsional)
                        </label>
                        <textarea
                            id="prod-desc"
                            v-model="productForm.description"
                            rows="2"
                            placeholder="Keterangan singkat isian atau tekstur"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        ></textarea>
                        <p v-if="productForm.errors.description" class="text-rose-700 text-xs mt-1">{{ productForm.errors.description }}</p>
                    </div>

                    <div>
                        <label for="prod-sort" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Urutan Tampil
                        </label>
                        <input
                            id="prod-sort"
                            v-model.number="productForm.sort_order"
                            type="number"
                            min="0"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                        />
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <label for="prod-active" class="flex items-center gap-2.5 text-xs font-semibold text-artisan-brown">
                            <input
                                id="prod-active"
                                v-model="productForm.is_active"
                                type="checkbox"
                                class="w-4 h-4 rounded text-artisan-primary border-artisan-border"
                            />
                            <span>Varian aktif (dapat dipilih di POS dan Pre-Order)</span>
                        </label>

                    </div>

                    <div class="pt-4 border-t border-artisan-border flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closeProductModal"
                            class="min-h-11 px-4 py-2 text-xs font-semibold text-artisan-muted hover:text-artisan-brown"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="productForm.processing"
                            class="min-h-11 px-5 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
                        >
                            <Save class="w-4 h-4" aria-hidden="true" />
                            <span>{{ productForm.processing ? 'Menyimpan...' : 'Simpan Varian' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Package Create / Edit Modal -->
        <div
            v-if="packageModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="package-modal-title"
            @click.self="closePackageModal"
        >
            <div class="bg-white border border-artisan-border rounded-xl w-full max-w-lg shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 border-b border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <h2 id="package-modal-title" class="font-serif text-lg font-bold text-artisan-brown">
                        {{ editingPackage ? `Atur Paket: ${editingPackage.name}` : 'Tambah Ukuran Paket' }}
                    </h2>
                    <button
                        type="button"
                        @click="closePackageModal"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md text-artisan-muted hover:text-artisan-brown hover:bg-white"
                        aria-label="Tutup jendela paket"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="submitPackage" class="p-5 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pkg-name" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                Nama Paket
                            </label>
                            <input
                                id="pkg-name"
                                v-model="packageForm.name"
                                type="text"
                                required
                                placeholder="Contoh: Isi 5"
                                class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                            />
                            <p v-if="packageForm.errors.name" class="text-rose-700 text-xs mt-1">{{ packageForm.errors.name }}</p>
                        </div>

                        <div>
                            <label for="pkg-qty" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                Jumlah Isi (pcs)
                            </label>
                            <select
                                id="pkg-qty"
                                v-model.number="packageForm.quantity"
                                required
                                :disabled="Boolean(editingPackage)"
                                class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white disabled:opacity-60"
                            >
                                <option v-for="size in allowedPackageSizes" :key="size" :value="size">
                                    {{ size === 1 ? 'Satuan' : `Isi ${size}` }}
                                </option>
                            </select>
                            <p v-if="packageForm.errors.quantity" class="text-rose-700 text-xs mt-1">{{ packageForm.errors.quantity }}</p>
                        </div>
                    </div>

                    <div v-if="Number(packageForm.quantity) > 1" class="p-4 rounded-lg bg-artisan-cream border border-artisan-border space-y-3">
                        <label for="pkg-allow-mix" class="flex items-center gap-2.5 text-xs font-bold text-artisan-brown">
                            <input
                                id="pkg-allow-mix"
                                v-model="packageForm.allow_mix"
                                type="checkbox"
                                class="w-4 h-4 rounded text-artisan-primary border-artisan-border"
                            />
                            <span>Izinkan Paket Campuran Rasa (Mix)</span>
                        </label>

                        <div v-if="packageForm.allow_mix" class="pt-2 border-t border-artisan-border">
                            <div>
                                <label for="pkg-mix-price" class="block text-xs font-semibold text-artisan-brown mb-1">
                                    Harga Jual Paket Mix (Rp)
                                </label>
                                <input
                                    id="pkg-mix-price"
                                    v-model.number="packageForm.mix_selling_price"
                                    type="number"
                                    min="0"
                                    step="100"
                                    placeholder="Kosongkan jika belum ada"
                                    class="w-full px-3 py-2 text-xs bg-white border border-artisan-border rounded-lg"
                                />
                                <p v-if="packageForm.errors.mix_selling_price" class="text-rose-700 text-xs mt-1">
                                    {{ packageForm.errors.mix_selling_price }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <label for="pkg-active" class="flex items-center gap-2.5 text-xs font-semibold text-artisan-brown">
                        <input
                            id="pkg-active"
                            v-model="packageForm.is_active"
                            type="checkbox"
                            class="w-4 h-4 rounded text-artisan-primary border-artisan-border"
                        />
                        <span>Ukuran paket aktif digunakan</span>
                    </label>

                    <div class="pt-4 border-t border-artisan-border flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closePackageModal"
                            class="min-h-11 px-4 py-2 text-xs font-semibold text-artisan-muted hover:text-artisan-brown"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="packageForm.processing || isUnsupportedPackageSize"
                            class="min-h-11 px-5 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
                        >
                            <Save class="w-4 h-4" aria-hidden="true" />
                            <span>{{ packageForm.processing ? 'Menyimpan...' : 'Simpan Paket' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
