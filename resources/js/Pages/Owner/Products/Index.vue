<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact, formatMarginPercent } from '@/utils/currency';
import {
    Plus,
    Edit3,
    Package,
    Layers,
    X,
    Save,
    Tag,
    Info,
    AlertCircle,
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
    base_hpp: 0,
    is_active: true,
    sort_order: 0,
    sync_prices: true,
});

const openCreateProduct = () => {
    editingProduct.value = null;
    productForm.reset();
    productForm.clearErrors();
    productForm.name = '';
    productForm.description = '';
    productForm.base_hpp = 0;
    productForm.is_active = true;
    productForm.sort_order = props.products.length + 1;
    productForm.sync_prices = false;
    productModalOpen.value = true;
};

const openEditProduct = (product: Product) => {
    editingProduct.value = product;
    productForm.clearErrors();
    productForm.name = product.name;
    productForm.description = product.description ?? '';
    productForm.base_hpp = Number(product.base_hpp);
    productForm.is_active = product.is_active;
    productForm.sort_order = product.sort_order;
    productForm.sync_prices = true;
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
    quantity: 1,
    allow_mix: true,
    default_packaging_cost: 0,
    default_additional_cost: 0,
    mix_target_margin_percent: 30,
    is_mix_manual_price: false,
    mix_selling_price: null as number | null,
    is_active: true,
    sort_order: 0,
});

const isPackOfFour = computed(() => Number(packageForm.quantity) === 4);

const openCreatePackage = () => {
    editingPackage.value = null;
    packageForm.reset();
    packageForm.clearErrors();
    packageForm.name = '';
    packageForm.quantity = 12;
    packageForm.allow_mix = true;
    packageForm.default_packaging_cost = 0;
    packageForm.default_additional_cost = 0;
    packageForm.mix_target_margin_percent = 30;
    packageForm.is_mix_manual_price = true;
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
    packageForm.default_packaging_cost = Number(pkg.default_packaging_cost);
    packageForm.default_additional_cost = Number(pkg.default_additional_cost);
    packageForm.mix_target_margin_percent = Math.round(Number(pkg.mix_target_margin) * 10000) / 100;
    packageForm.is_mix_manual_price = pkg.is_mix_manual_price;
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
    if (isPackOfFour.value) {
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
                    <h1 class="font-serif text-2xl font-bold text-[#5C3317]">Varian Bolen &amp; Ukuran Paket</h1>
                    <p class="text-xs sm:text-sm text-[#7A6F68] mt-0.5">
                        Kelola varian rasa, HPP dasar per pcs, ukuran kemasan, dan harga paket campuran.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/owner/pricing"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-[#EADBCE] bg-white hover:bg-[#FDF8F3] text-[#5C3317] text-xs font-bold transition-colors"
                    >
                        <Tag class="w-4 h-4 text-[#B35425]" aria-hidden="true" />
                        <span>Atur Matriks Harga</span>
                    </Link>

                    <button
                        v-if="activeTab === 'variants'"
                        type="button"
                        @click="openCreateProduct"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold transition-colors shadow-xs"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        <span>Tambah Varian</span>
                    </button>

                    <button
                        v-else
                        type="button"
                        @click="openCreatePackage"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold transition-colors shadow-xs"
                    >
                        <Plus class="w-4 h-4" aria-hidden="true" />
                        <span>Tambah Paket</span>
                    </button>
                </div>
            </div>

            <!-- Tabs -->
            <div class="border-b border-[#EADBCE] flex gap-2" role="tablist" aria-label="Kategori katalog">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'variants'"
                    @click="activeTab = 'variants'"
                    :class="[
                        'min-h-[44px] px-4 py-2.5 text-xs font-bold border-b-2 inline-flex items-center gap-2 transition-colors',
                        activeTab === 'variants'
                            ? 'border-[#B35425] text-[#99431A]'
                            : 'border-transparent text-[#7A6F68] hover:text-[#5C3317]'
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
                        'min-h-[44px] px-4 py-2.5 text-xs font-bold border-b-2 inline-flex items-center gap-2 transition-colors',
                        activeTab === 'packages'
                            ? 'border-[#B35425] text-[#99431A]'
                            : 'border-transparent text-[#7A6F68] hover:text-[#5C3317]'
                    ]"
                >
                    <Layers class="w-4 h-4" aria-hidden="true" />
                    <span>Ukuran Paket ({{ packages.length }})</span>
                </button>
            </div>

            <!-- Tab 1: Varian Produk -->
            <section v-if="activeTab === 'variants'" aria-label="Daftar varian produk">
                <!-- Empty State -->
                <div v-if="products.length === 0" class="bg-white border border-[#EADBCE] rounded-xl p-8 text-center">
                    <Package class="w-10 h-10 mx-auto text-[#7A6F68] mb-3" aria-hidden="true" />
                    <h2 class="font-serif text-base font-bold text-[#5C3317]">Belum ada varian produk</h2>
                    <p class="text-xs text-[#7A6F68] mt-1 mb-4">Tambahkan varian bolen pertama untuk mulai mengatur harga dan HPP.</p>
                    <button
                        type="button"
                        @click="openCreateProduct"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold"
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
                        class="bg-white border border-[#EADBCE] rounded-xl p-4 shadow-xs space-y-3"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="font-bold text-sm text-[#5C3317]">{{ item.name }}</h2>
                                <p v-if="item.description" class="text-xs text-[#7A6F68] mt-0.5">{{ item.description }}</p>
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

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#F4E9DF] text-xs">
                            <div>
                                <span class="text-[#7A6F68] block text-[11px]">HPP Dasar / pcs</span>
                                <span class="font-bold text-[#5C3317]">
                                    {{ Number(item.base_hpp) > 0 ? formatRupiahExact(item.base_hpp) : 'Belum diisi' }}
                                </span>
                            </div>
                            <div>
                                <span class="text-[#7A6F68] block text-[11px]">Harga Paket Terisi</span>
                                <span class="font-semibold text-[#5C3317]">
                                    {{ item.configured_prices_count ?? 0 }} / {{ packages.length }} paket
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="openEditProduct(item)"
                            class="min-h-[44px] w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[#5C3317] text-xs font-bold"
                        >
                            <Edit3 class="w-4 h-4" aria-hidden="true" />
                            <span>Ubah Varian &amp; HPP Dasar</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div v-if="products.length > 0" class="hidden md:block bg-white border border-[#EADBCE] rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#FDF8F3] border-b border-[#EADBCE] text-[#5C3317] font-bold uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="px-5 py-3.5">Urutan</th>
                                    <th class="px-5 py-3.5">Nama Varian</th>
                                    <th class="px-5 py-3.5">HPP Dasar / pcs</th>
                                    <th class="px-5 py-3.5">Kelengkapan Harga</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EADBCE]">
                                <tr v-for="item in products" :key="item.id" class="hover:bg-[#FDF8F3]/60 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-[#7A6F68]">#{{ item.sort_order }}</td>
                                    <td class="px-5 py-4">
                                        <div class="font-bold text-[#5C3317] text-sm">{{ item.name }}</div>
                                        <div v-if="item.description" class="text-[#7A6F68] mt-0.5">{{ item.description }}</div>
                                    </td>
                                    <td class="px-5 py-4 font-bold text-[#5C3317]">
                                        <span v-if="Number(item.base_hpp) > 0">{{ formatRupiahExact(item.base_hpp) }}</span>
                                        <span v-else class="text-[#7A6F68] font-medium">Belum diisi (Rp0)</span>
                                    </td>
                                    <td class="px-5 py-4 text-[#5C3317]">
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
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-[#EADBCE] text-[#5C3317] hover:bg-[#FDF8F3] font-semibold text-xs transition-colors"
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
                <div class="bg-[#FDF8F3] border border-[#EADBCE] rounded-xl p-4 flex items-start gap-3 text-xs text-[#5C3317]">
                    <Info class="w-4 h-4 text-[#B35425] shrink-0 mt-0.5" aria-hidden="true" />
                    <div>
                        <span class="font-bold">Aturan Paket Bolen Sansaisha:</span>
                        Paket yang tersedia meliputi Satuan, Isi 5, Isi 6, Isi 8, dan Isi 10.
                        <span class="font-semibold">Paket isi 4 tidak diperbolehkan</span> pada sistem maupun antarmuka.
                        Untuk paket campuran (mix), harga jual mengikuti harga paket mix di bawah ini dan HPP dihitung dari komposisi rasa yang dipilih.
                    </div>
                </div>

                <!-- Mobile Card List -->
                <div class="space-y-3 md:hidden">
                    <div
                        v-for="pkg in packages"
                        :key="pkg.id"
                        class="bg-white border border-[#EADBCE] rounded-xl p-4 shadow-xs space-y-3"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="font-bold text-sm text-[#5C3317]">{{ pkg.name }} ({{ pkg.quantity }} pcs)</h2>
                                <span class="text-[11px] text-[#7A6F68]">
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

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#F4E9DF] text-xs">
                            <div>
                                <span class="text-[#7A6F68] block text-[11px]">Kemasan / Tambahan</span>
                                <span class="font-semibold text-[#5C3317]">
                                    {{ formatRupiahExact(pkg.default_packaging_cost) }} / {{ formatRupiahExact(pkg.default_additional_cost) }}
                                </span>
                            </div>
                            <div>
                                <span class="text-[#7A6F68] block text-[11px]">Harga Paket Mix</span>
                                <span class="font-bold text-[#5C3317]">
                                    {{ pkg.allow_mix ? (pkg.mix_selling_price !== null ? formatRupiahExact(pkg.mix_selling_price) : 'Belum diatur') : '-' }}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="openEditPackage(pkg)"
                            class="min-h-[44px] w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-[#EADBCE] bg-[#FDF8F3] hover:bg-[#F4E9DF] text-[#5C3317] text-xs font-bold"
                        >
                            <Edit3 class="w-4 h-4" aria-hidden="true" />
                            <span>Atur Kemasan &amp; Harga Mix</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Table -->
                <div class="hidden md:block bg-white border border-[#EADBCE] rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#FDF8F3] border-b border-[#EADBCE] text-[#5C3317] font-bold uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="px-5 py-3.5">Nama Paket</th>
                                    <th class="px-5 py-3.5">Isi</th>
                                    <th class="px-5 py-3.5">Kemasan Default</th>
                                    <th class="px-5 py-3.5">Biaya Tambahan</th>
                                    <th class="px-5 py-3.5">Paket Campuran (Mix)</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EADBCE]">
                                <tr v-for="pkg in packages" :key="pkg.id" class="hover:bg-[#FDF8F3]/60 transition-colors">
                                    <td class="px-5 py-4 font-bold text-[#5C3317] text-sm">{{ pkg.name }}</td>
                                    <td class="px-5 py-4 font-semibold text-[#5C3317]">{{ pkg.quantity }} pcs</td>
                                    <td class="px-5 py-4 text-[#5C3317]">{{ formatRupiahExact(pkg.default_packaging_cost) }}</td>
                                    <td class="px-5 py-4 text-[#5C3317]">{{ formatRupiahExact(pkg.default_additional_cost) }}</td>
                                    <td class="px-5 py-4">
                                        <template v-if="pkg.allow_mix">
                                            <div class="font-bold text-[#5C3317]">
                                                {{ pkg.mix_selling_price !== null ? formatRupiahExact(pkg.mix_selling_price) : 'Harga belum diisi' }}
                                            </div>
                                            <div class="text-[11px] text-[#7A6F68]">
                                                Target margin mix: {{ formatMarginPercent(pkg.mix_target_margin) }}
                                            </div>
                                        </template>
                                        <span v-else class="text-[#7A6F68]">Tidak berlaku (satuan)</span>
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
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-[#EADBCE] text-[#5C3317] hover:bg-[#FDF8F3] font-semibold text-xs transition-colors"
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
            <div class="bg-white border border-[#EADBCE] rounded-xl w-full max-w-lg shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-[#EADBCE] bg-[#FDF8F3] flex items-center justify-between">
                    <h2 id="product-modal-title" class="font-serif text-lg font-bold text-[#5C3317]">
                        {{ editingProduct ? 'Ubah Varian Bolen' : 'Tambah Varian Bolen' }}
                    </h2>
                    <button
                        type="button"
                        @click="closeProductModal"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md text-[#7A6F68] hover:text-[#5C3317] hover:bg-white"
                        aria-label="Tutup jendela varian"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="submitProduct" class="p-5 space-y-4">
                    <div>
                        <label for="prod-name" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Nama Varian Produk
                        </label>
                        <input
                            id="prod-name"
                            v-model="productForm.name"
                            type="text"
                            required
                            placeholder="Contoh: Bolen isi cokelat"
                            class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                        />
                        <p v-if="productForm.errors.name" class="text-rose-700 text-xs mt-1">{{ productForm.errors.name }}</p>
                    </div>

                    <div>
                        <label for="prod-desc" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                            Catatan Varian (Opsional)
                        </label>
                        <textarea
                            id="prod-desc"
                            v-model="productForm.description"
                            rows="2"
                            placeholder="Keterangan singkat isian atau tekstur"
                            class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                        ></textarea>
                        <p v-if="productForm.errors.description" class="text-rose-700 text-xs mt-1">{{ productForm.errors.description }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="prod-hpp" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                                HPP Dasar per pcs (Rp)
                            </label>
                            <input
                                id="prod-hpp"
                                v-model.number="productForm.base_hpp"
                                type="number"
                                min="0"
                                step="50"
                                required
                                class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                            />
                            <p class="text-[11px] text-[#7A6F68] mt-1">Dipakai untuk menghitung HPP paket campuran (mix).</p>
                            <p v-if="productForm.errors.base_hpp" class="text-rose-700 text-xs mt-1">{{ productForm.errors.base_hpp }}</p>
                        </div>

                        <div>
                            <label for="prod-sort" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                                Urutan Tampil
                            </label>
                            <input
                                id="prod-sort"
                                v-model.number="productForm.sort_order"
                                type="number"
                                min="0"
                                class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                            />
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <label for="prod-active" class="flex items-center gap-2.5 text-xs font-semibold text-[#5C3317]">
                            <input
                                id="prod-active"
                                v-model="productForm.is_active"
                                type="checkbox"
                                class="w-4 h-4 rounded text-[#B35425] border-[#EADBCE]"
                            />
                            <span>Varian aktif (dapat dipilih di POS dan Pre-Order)</span>
                        </label>

                        <label v-if="editingProduct" for="prod-sync" class="flex items-start gap-2.5 text-xs text-[#5C3317]">
                            <input
                                id="prod-sync"
                                v-model="productForm.sync_prices"
                                type="checkbox"
                                class="w-4 h-4 mt-0.5 rounded text-[#B35425] border-[#EADBCE]"
                            />
                            <span>
                                <strong class="block">Sinkronkan ke semua harga paket varian ini</strong>
                                <span class="text-[11px] text-[#7A6F68]">Hitung ulang HPP &amp; harga rekomendasi otomatis (harga manual tidak tertimpa).</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-[#EADBCE] flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closeProductModal"
                            class="min-h-[44px] px-4 py-2 text-xs font-semibold text-[#7A6F68] hover:text-[#5C3317]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="productForm.processing"
                            class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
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
            <div class="bg-white border border-[#EADBCE] rounded-xl w-full max-w-lg shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 border-b border-[#EADBCE] bg-[#FDF8F3] flex items-center justify-between">
                    <h2 id="package-modal-title" class="font-serif text-lg font-bold text-[#5C3317]">
                        {{ editingPackage ? `Atur Paket: ${editingPackage.name}` : 'Tambah Ukuran Paket' }}
                    </h2>
                    <button
                        type="button"
                        @click="closePackageModal"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md text-[#7A6F68] hover:text-[#5C3317] hover:bg-white"
                        aria-label="Tutup jendela paket"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="submitPackage" class="p-5 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pkg-name" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                                Nama Paket
                            </label>
                            <input
                                id="pkg-name"
                                v-model="packageForm.name"
                                type="text"
                                required
                                placeholder="Contoh: Isi 12"
                                class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                            />
                            <p v-if="packageForm.errors.name" class="text-rose-700 text-xs mt-1">{{ packageForm.errors.name }}</p>
                        </div>

                        <div>
                            <label for="pkg-qty" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                                Jumlah Isi (pcs)
                            </label>
                            <input
                                id="pkg-qty"
                                v-model.number="packageForm.quantity"
                                type="number"
                                min="1"
                                max="100"
                                required
                                :disabled="Boolean(editingPackage)"
                                class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white disabled:opacity-60"
                            />
                            <p v-if="isPackOfFour" class="text-rose-700 text-xs mt-1 flex items-center gap-1 font-semibold">
                                <AlertCircle class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span>Paket isi 4 tidak diperbolehkan.</span>
                            </p>
                            <p v-if="packageForm.errors.quantity" class="text-rose-700 text-xs mt-1">{{ packageForm.errors.quantity }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pkg-pack-cost" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                                Biaya Kemasan Default (Rp)
                            </label>
                            <input
                                id="pkg-pack-cost"
                                v-model.number="packageForm.default_packaging_cost"
                                type="number"
                                min="0"
                                step="50"
                                required
                                class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                            />
                        </div>

                        <div>
                            <label for="pkg-add-cost" class="block text-xs font-semibold text-[#5C3317] mb-1.5">
                                Biaya Tambahan Default (Rp)
                            </label>
                            <input
                                id="pkg-add-cost"
                                v-model.number="packageForm.default_additional_cost"
                                type="number"
                                min="0"
                                step="50"
                                required
                                class="w-full px-3.5 py-2.5 text-xs bg-[#FDF8F3]/50 border border-[#EADBCE] rounded-lg focus:bg-white"
                            />
                        </div>
                    </div>

                    <div v-if="Number(packageForm.quantity) > 1" class="p-4 rounded-lg bg-[#FDF8F3] border border-[#EADBCE] space-y-3">
                        <label for="pkg-allow-mix" class="flex items-center gap-2.5 text-xs font-bold text-[#5C3317]">
                            <input
                                id="pkg-allow-mix"
                                v-model="packageForm.allow_mix"
                                type="checkbox"
                                class="w-4 h-4 rounded text-[#B35425] border-[#EADBCE]"
                            />
                            <span>Izinkan Paket Campuran Rasa (Mix)</span>
                        </label>

                        <div v-if="packageForm.allow_mix" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#EADBCE]">
                            <div>
                                <label for="pkg-mix-margin" class="block text-xs font-semibold text-[#5C3317] mb-1">
                                    Target Margin Mix (%)
                                </label>
                                <input
                                    id="pkg-mix-margin"
                                    v-model.number="packageForm.mix_target_margin_percent"
                                    type="number"
                                    min="0"
                                    max="95"
                                    step="0.5"
                                    class="w-full px-3 py-2 text-xs bg-white border border-[#EADBCE] rounded-lg"
                                />
                            </div>
                            <div>
                                <label for="pkg-mix-price" class="block text-xs font-semibold text-[#5C3317] mb-1">
                                    Harga Jual Paket Mix (Rp)
                                </label>
                                <input
                                    id="pkg-mix-price"
                                    v-model.number="packageForm.mix_selling_price"
                                    type="number"
                                    min="0"
                                    step="100"
                                    placeholder="Kosongkan jika belum ada"
                                    class="w-full px-3 py-2 text-xs bg-white border border-[#EADBCE] rounded-lg"
                                />
                            </div>
                        </div>
                    </div>

                    <label for="pkg-active" class="flex items-center gap-2.5 text-xs font-semibold text-[#5C3317]">
                        <input
                            id="pkg-active"
                            v-model="packageForm.is_active"
                            type="checkbox"
                            class="w-4 h-4 rounded text-[#B35425] border-[#EADBCE]"
                        />
                        <span>Ukuran paket aktif digunakan</span>
                    </label>

                    <div class="pt-4 border-t border-[#EADBCE] flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closePackageModal"
                            class="min-h-[44px] px-4 py-2 text-xs font-semibold text-[#7A6F68] hover:text-[#5C3317]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="packageForm.processing || isPackOfFour"
                            class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#B35425] hover:bg-[#99431A] text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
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
