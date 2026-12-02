<script setup lang="ts">
import { ref, computed, reactive, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact, formatMarginPercent } from '@/utils/currency';
import {
    Calculator,
    Tag,
    Edit3,
    X,
    Save,
    Layers,
    Info,
    AlertCircle,
    CheckCircle2,
    Package,
    Minus,
    Plus,
} from 'lucide-vue-next';
import type { Product, ProductPackage, ProductPrice } from '@/types';

const props = defineProps<{
    products: Product[];
    packages: ProductPackage[];
    prices: ProductPrice[];
}>();

const activeTab = ref<'matrix' | 'mix'>('matrix');
const selectedProductFilter = ref<number | 'all'>('all');

const priceLookup = computed(() => {
    const map = new Map<string, ProductPrice>();
    for (const p of props.prices) {
        map.set(`${p.product_id}-${p.package_id}`, p);
    }
    return map;
});

const getPrice = (productId: number, packageId: number): ProductPrice | undefined => {
    return priceLookup.value.get(`${productId}-${packageId}`);
};

const filteredProducts = computed(() => {
    if (selectedProductFilter.value === 'all') {
        return props.products;
    }
    return props.products.filter((p) => p.id === selectedProductFilter.value);
});

// Price & HPP Editor Modal
const editorOpen = ref(false);
const editingTarget = ref<{ product: Product; pkg: ProductPackage } | null>(null);

const priceForm = useForm({
    hpp_per_unit: 0,
    packaging_cost: 0,
    additional_cost: 0,
    target_margin_percent: 30,
    is_manual_price: false,
    selling_price: 0,
    is_active: true,
});

const computedHppTotal = computed(() => {
    const qty = editingTarget.value?.pkg.quantity ?? 1;
    const unit = Number(priceForm.hpp_per_unit) || 0;
    const pack = Number(priceForm.packaging_cost) || 0;
    const add = Number(priceForm.additional_cost) || 0;
    return Math.round(((unit * qty) + pack + add) * 100) / 100;
});

const computedRecommendedPrice = computed(() => {
    const marginDecimal = Math.min(Math.max(Number(priceForm.target_margin_percent) || 0, 0), 95) / 100;
    if (marginDecimal >= 1) return 0;
    return Math.round((computedHppTotal.value / (1 - marginDecimal)) * 100) / 100;
});

const effectiveFinalPrice = computed(() => {
    return priceForm.is_manual_price
        ? Number(priceForm.selling_price) || 0
        : computedRecommendedPrice.value;
});

const computedActualMarginPercent = computed(() => {
    const finalPrice = effectiveFinalPrice.value;
    if (finalPrice <= 0) return 0;
    return Math.round((((finalPrice - computedHppTotal.value) / finalPrice) * 100) * 10) / 10;
});

const openPriceEditor = (product: Product, pkg: ProductPackage) => {
    editingTarget.value = { product, pkg };
    const existing = getPrice(product.id, pkg.id);

    priceForm.clearErrors();
    priceForm.hpp_per_unit = existing && Number(existing.hpp_per_unit) > 0
        ? Number(existing.hpp_per_unit)
        : Number(product.base_hpp);
    priceForm.packaging_cost = existing && Number(existing.packaging_cost) > 0
        ? Number(existing.packaging_cost)
        : Number(pkg.default_packaging_cost);
    priceForm.additional_cost = existing && Number(existing.additional_cost) > 0
        ? Number(existing.additional_cost)
        : Number(pkg.default_additional_cost);
    priceForm.target_margin_percent = existing
        ? Math.round(Number(existing.target_margin) * 10000) / 100
        : 30;
    priceForm.is_manual_price = existing?.is_manual_price ?? false;
    priceForm.selling_price = existing ? Number(existing.selling_price) : computedRecommendedPrice.value;
    priceForm.is_active = existing ? existing.is_active : true;
    editorOpen.value = true;
};

const closePriceEditor = () => {
    editorOpen.value = false;
    editingTarget.value = null;
};

const submitPrice = () => {
    if (!editingTarget.value) return;
    const { product, pkg } = editingTarget.value;
    if (!priceForm.is_manual_price) {
        priceForm.selling_price = computedRecommendedPrice.value;
    }
    priceForm.put(`/owner/pricing/${product.id}/${pkg.id}`, {
        preserveScroll: true,
        onSuccess: () => closePriceEditor(),
    });
};

// Mix Package Simulator
const mixPackages = computed(() => props.packages.filter((p) => p.allow_mix && p.quantity !== 4));
const selectedMixPackageId = ref<number>(mixPackages.value[0]?.id ?? 0);
const selectedMixPackage = computed(() => mixPackages.value.find((p) => p.id === selectedMixPackageId.value) ?? null);

const mixQuantities = reactive<Record<number, number>>({});
const mixPackagingOverride = ref<number>(0);
const mixAdditionalOverride = ref<number>(0);
const mixMarginOverride = ref<number>(30);

const initMixDefaults = () => {
    for (const prod of props.products) {
        if (mixQuantities[prod.id] === undefined) {
            mixQuantities[prod.id] = 0;
        }
    }
    if (selectedMixPackage.value) {
        mixPackagingOverride.value = Number(selectedMixPackage.value.default_packaging_cost);
        mixAdditionalOverride.value = Number(selectedMixPackage.value.default_additional_cost);
        mixMarginOverride.value = Math.round(Number(selectedMixPackage.value.mix_target_margin) * 10000) / 100;
    }
};

initMixDefaults();

const onMixPackageChange = () => {
    if (selectedMixPackage.value) {
        mixPackagingOverride.value = Number(selectedMixPackage.value.default_packaging_cost);
        mixAdditionalOverride.value = Number(selectedMixPackage.value.default_additional_cost);
        mixMarginOverride.value = Math.round(Number(selectedMixPackage.value.mix_target_margin) * 10000) / 100;
    }
    mixServerResult.value = null;
    mixServerError.value = null;
};

const adjustMixQty = (productId: number, delta: number) => {
    const current = mixQuantities[productId] ?? 0;
    const next = Math.max(0, current + delta);
    mixQuantities[productId] = next;
    mixServerResult.value = null;
    mixServerError.value = null;
};

const totalMixSelected = computed(() => {
    return Object.values(mixQuantities).reduce((sum, q) => sum + (Number(q) || 0), 0);
});

const mixTargetSize = computed(() => selectedMixPackage.value?.quantity ?? 0);
const isMixExactMatch = computed(() => mixTargetSize.value > 0 && totalMixSelected.value === mixTargetSize.value);

const mixLoading = ref(false);
const mixServerError = ref<string | null>(null);
const mixServerResult = ref<{
    items: Array<{ product_id: number; product_name: string; quantity: number; hpp_per_unit: number; subtotal_hpp: number }>;
    total_pieces: number;
    items_hpp: number;
    packaging_cost: number;
    additional_cost: number;
    hpp_total: number;
    target_margin: number;
    recommended_price: number;
    configured_selling_price: number | null;
} | null>(null);

const verifyMixOnServer = async () => {
    if (!selectedMixPackage.value) return;
    mixLoading.value = true;
    mixServerError.value = null;
    mixServerResult.value = null;

    try {
        const res = await axios.post('/owner/pricing/simulate-mix', {
            package_id: selectedMixPackage.value.id,
            composition: mixQuantities,
            packaging_cost: mixPackagingOverride.value,
            additional_cost: mixAdditionalOverride.value,
            target_margin_percent: mixMarginOverride.value,
        });
        mixServerResult.value = res.data.data;
    } catch (err: any) {
        mixServerError.value = err?.response?.data?.message || 'Gagal memverifikasi komposisi paket campuran.';
    } finally {
        mixLoading.value = false;
    }
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && editorOpen.value) {
        closePriceEditor();
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <AppLayout>
        <Head title="Harga, HPP & Paket Mix - Bolen Sansaisha" />

        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Harga Jual, HPP &amp; Paket Campuran</h1>
                    <p class="text-xs sm:text-sm text-artisan-muted mt-0.5">
                        Atur HPP, biaya kemasan, target margin, serta simulasikan HPP paket mix.
                    </p>
                </div>

                <Link
                    href="/owner/products"
                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-artisan-border bg-white hover:bg-artisan-cream text-artisan-brown text-xs font-bold transition-colors"
                >
                    <Package class="w-4 h-4 text-artisan-primary" aria-hidden="true" />
                    <span>Kelola Varian &amp; Paket</span>
                </Link>
            </div>

            <!-- Formula Reference Banner -->
            <div class="bg-white border border-artisan-border rounded-xl p-4 sm:p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <Calculator class="w-5 h-5 text-artisan-primary shrink-0 mt-0.5" aria-hidden="true" />
                    <div class="text-xs text-artisan-brown">
                        <p class="font-bold">Rumus Harga Rekomendasi (Margin dari Harga Jual):</p>
                        <p class="mt-0.5 text-artisan-muted">
                            <code class="px-1.5 py-0.5 rounded bg-artisan-cream border border-artisan-border text-artisan-brown font-semibold">
                                Harga Rekomendasi = HPP Paket / (1 - Target Margin)
                            </code>
                            &mdash; Contoh: HPP Rp2.000 dengan target margin 40% (0,40) menghasilkan rekomendasi Rp3.333,33.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="border-b border-artisan-border flex gap-2" role="tablist" aria-label="Menu harga dan HPP">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'matrix'"
                    @click="activeTab = 'matrix'"
                    :class="[
                        'min-h-11 px-4 py-2.5 text-xs font-bold border-b-2 inline-flex items-center gap-2 transition-colors',
                        activeTab === 'matrix'
                            ? 'border-artisan-primary text-artisan-primary-hover'
                            : 'border-transparent text-artisan-muted hover:text-artisan-brown'
                    ]"
                >
                    <Tag class="w-4 h-4" aria-hidden="true" />
                    <span>Matriks Harga &amp; HPP</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'mix'"
                    @click="activeTab = 'mix'"
                    :class="[
                        'min-h-11 px-4 py-2.5 text-xs font-bold border-b-2 inline-flex items-center gap-2 transition-colors',
                        activeTab === 'mix'
                            ? 'border-artisan-primary text-artisan-primary-hover'
                            : 'border-transparent text-artisan-muted hover:text-artisan-brown'
                    ]"
                >
                    <Layers class="w-4 h-4" aria-hidden="true" />
                    <span>Simulator Paket Mix</span>
                </button>
            </div>

            <!-- TAB 1: Pricing Matrix -->
            <section v-if="activeTab === 'matrix'" class="space-y-4">
                <!-- Filter by variant -->
                <div class="bg-white border border-artisan-border rounded-xl p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <label for="filter-variant" class="text-xs font-bold text-artisan-brown">
                        Filter Varian Bolen:
                    </label>
                    <select
                        id="filter-variant"
                        v-model="selectedProductFilter"
                        class="w-full sm:w-72 px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text"
                    >
                        <option value="all">Semua Varian ({{ products.length }})</option>
                        <option v-for="prod in products" :key="prod.id" :value="prod.id">
                            {{ prod.name }}
                        </option>
                    </select>
                </div>

                <!-- Empty state -->
                <div v-if="products.length === 0 || packages.length === 0" class="bg-white border border-artisan-border rounded-xl p-8 text-center">
                    <Info class="w-8 h-8 mx-auto text-artisan-muted mb-2" aria-hidden="true" />
                    <p class="text-sm font-bold text-artisan-brown">Katalog produk atau paket masih kosong</p>
                    <p class="text-xs text-artisan-muted mt-1">Tambahkan varian dan ukuran paket terlebih dahulu di menu Varian &amp; Paket.</p>
                </div>

                <!-- Mobile View: Variant Cards -->
                <div v-else class="space-y-4 lg:hidden">
                    <div
                        v-for="product in filteredProducts"
                        :key="product.id"
                        class="bg-white border border-artisan-border rounded-xl overflow-hidden shadow-xs"
                    >
                        <div class="px-4 py-3 bg-artisan-cream border-b border-artisan-border flex items-center justify-between">
                            <div>
                                <h2 class="font-serif text-base font-bold text-artisan-brown">{{ product.name }}</h2>
                                <span class="text-[11px] text-artisan-muted">HPP dasar: {{ formatRupiahExact(product.base_hpp) }}/pcs</span>
                            </div>
                        </div>

                        <div class="divide-y divide-artisan-surface-soft">
                            <div
                                v-for="pkg in packages"
                                :key="pkg.id"
                                class="p-4 flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-artisan-brown">{{ pkg.name }} ({{ pkg.quantity }} pcs)</div>
                                    <template v-if="getPrice(product.id, pkg.id) && Number(getPrice(product.id, pkg.id)?.selling_price) > 0">
                                        <div class="text-sm font-bold text-artisan-primary-hover mt-0.5">
                                            {{ formatRupiahExact(getPrice(product.id, pkg.id)?.selling_price) }}
                                        </div>
                                        <div class="text-[11px] text-artisan-muted">
                                            HPP: {{ formatRupiahExact(getPrice(product.id, pkg.id)?.hpp_total) }}
                                            &bull;
                                            {{ getPrice(product.id, pkg.id)?.is_manual_price ? 'Override Manual' : 'Rekomendasi' }}
                                        </div>
                                    </template>
                                    <div v-else class="text-xs text-artisan-muted mt-0.5">Belum diatur</div>
                                </div>

                                <button
                                    type="button"
                                    @click="openPriceEditor(product, pkg)"
                                    class="min-h-11 px-3.5 py-2 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-xs font-bold shrink-0 inline-flex items-center gap-1.5"
                                >
                                    <Edit3 class="w-3.5 h-3.5" aria-hidden="true" />
                                    <span>Atur</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Desktop Matrix Table -->
                <div v-if="products.length > 0 && packages.length > 0" class="hidden lg:block bg-white border border-artisan-border rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-artisan-cream border-b border-artisan-border text-artisan-brown font-bold uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="px-4 py-3.5 min-w-[200px]">Varian Bolen</th>
                                    <th v-for="pkg in packages" :key="pkg.id" class="px-4 py-3.5 min-w-[165px]">
                                        <div>{{ pkg.name }}</div>
                                        <div class="text-[10px] font-medium text-artisan-muted normal-case">{{ pkg.quantity }} pcs</div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-artisan-border">
                                <tr v-for="product in filteredProducts" :key="product.id" class="hover:bg-artisan-cream/40">
                                    <td class="px-4 py-4 align-top">
                                        <div class="font-bold text-artisan-brown text-sm">{{ product.name }}</div>
                                        <div class="text-[11px] text-artisan-muted mt-0.5">
                                            HPP dasar: {{ formatRupiahExact(product.base_hpp) }}/pcs
                                        </div>
                                        <span
                                            v-if="!product.is_active"
                                            class="inline-block mt-1 px-2 py-0.5 rounded bg-stone-100 text-stone-700 text-[10px] font-semibold border border-stone-300"
                                        >
                                            Nonaktif
                                        </span>
                                    </td>

                                    <td v-for="pkg in packages" :key="pkg.id" class="px-4 py-3 align-top border-l border-artisan-surface-soft">
                                        <div class="flex flex-col justify-between h-full gap-2">
                                            <template v-if="getPrice(product.id, pkg.id) && Number(getPrice(product.id, pkg.id)?.selling_price) > 0">
                                                <div>
                                                    <div class="font-bold text-sm text-artisan-brown">
                                                        {{ formatRupiahExact(getPrice(product.id, pkg.id)?.selling_price) }}
                                                    </div>
                                                    <div class="text-[11px] text-artisan-muted mt-0.5">
                                                        HPP: {{ formatRupiahExact(getPrice(product.id, pkg.id)?.hpp_total) }}
                                                    </div>
                                                    <div class="text-[11px] text-artisan-muted">
                                                        Target: {{ formatMarginPercent(getPrice(product.id, pkg.id)?.target_margin) }}
                                                    </div>
                                                    <span
                                                        :class="[
                                                            'inline-block mt-1 px-1.5 py-0.5 rounded text-[10px] font-bold border',
                                                            getPrice(product.id, pkg.id)?.is_manual_price
                                                                ? 'bg-amber-50 text-amber-900 border-amber-200'
                                                                : 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                        ]"
                                                    >
                                                        {{ getPrice(product.id, pkg.id)?.is_manual_price ? 'Manual' : 'Rekomendasi' }}
                                                    </span>
                                                </div>
                                            </template>
                                            <div v-else class="text-[11px] text-artisan-muted py-1">
                                                Belum diatur
                                            </div>

                                            <button
                                                type="button"
                                                @click="openPriceEditor(product, pkg)"
                                                class="min-h-[36px] w-full px-2.5 py-1.5 rounded border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown text-[11px] font-bold inline-flex items-center justify-center gap-1 transition-colors"
                                            >
                                                <Edit3 class="w-3 h-3" aria-hidden="true" />
                                                <span>Atur</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 2: Mix Package Simulator -->
            <section v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left Column: Composition Builder -->
                <div class="lg:col-span-7 bg-white border border-artisan-border rounded-xl p-5 sm:p-6 shadow-sm space-y-5">
                    <div>
                        <h2 class="font-serif text-lg font-bold text-artisan-brown">Komposisi Paket Campuran (Mix)</h2>
                        <p class="text-xs text-artisan-muted mt-0.5">
                            Pilih ukuran paket lalu tentukan jumlah setiap varian bolen hingga tepat sama dengan kapasitas paket.
                        </p>
                    </div>

                    <div>
                        <label for="mix-pkg-select" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                            Pilih Ukuran Paket Campuran
                        </label>
                        <select
                            id="mix-pkg-select"
                            v-model.number="selectedMixPackageId"
                            @change="onMixPackageChange"
                            class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text"
                        >
                            <option v-for="pkg in mixPackages" :key="pkg.id" :value="pkg.id">
                                {{ pkg.name }} (Tepat {{ pkg.quantity }} pcs)
                            </option>
                        </select>
                    </div>

                    <!-- Composition Counter Status (text + icon, never color alone) -->
                    <div
                        :class="[
                            'p-3.5 rounded-lg border flex items-center justify-between gap-3 text-xs',
                            isMixExactMatch
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                                : 'bg-amber-50 border-amber-200 text-amber-950'
                        ]"
                    >
                        <div class="flex items-center gap-2 font-bold">
                            <CheckCircle2 v-if="isMixExactMatch" class="w-4 h-4 text-emerald-700 shrink-0" aria-hidden="true" />
                            <AlertCircle v-else class="w-4 h-4 text-amber-800 shrink-0" aria-hidden="true" />
                            <span v-if="isMixExactMatch">Komposisi pas {{ mixTargetSize }} pcs</span>
                            <span v-else-if="totalMixSelected < mixTargetSize">
                                Kurang {{ mixTargetSize - totalMixSelected }} bolen lagi
                            </span>
                            <span v-else>
                                Kelebihan {{ totalMixSelected - mixTargetSize }} bolen
                            </span>
                        </div>
                        <span class="font-bold">{{ totalMixSelected }} / {{ mixTargetSize }} pcs</span>
                    </div>

                    <!-- Variant Stepper List -->
                    <div class="divide-y divide-artisan-border border border-artisan-border rounded-xl overflow-hidden">
                        <div
                            v-for="prod in products.filter((p) => p.is_active)"
                            :key="prod.id"
                            class="p-3.5 flex items-center justify-between gap-3 bg-white"
                        >
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-artisan-brown">{{ prod.name }}</div>
                                <div class="text-[11px] text-artisan-muted">
                                    HPP dasar: {{ formatRupiahExact(prod.base_hpp) }}/pcs
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="adjustMixQty(prod.id, -1)"
                                    :disabled="(mixQuantities[prod.id] ?? 0) <= 0"
                                    class="min-w-11 min-h-11 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown inline-flex items-center justify-center disabled:opacity-40"
                                    :aria-label="`Kurangi ${prod.name}`"
                                >
                                    <Minus class="w-4 h-4" aria-hidden="true" />
                                </button>

                                <input
                                    v-model.number="mixQuantities[prod.id]"
                                    type="number"
                                    min="0"
                                    max="100"
                                    :aria-label="`Jumlah ${prod.name}`"
                                    class="w-14 min-h-11 text-center text-sm font-bold border border-artisan-border rounded-lg bg-white"
                                />

                                <button
                                    type="button"
                                    @click="adjustMixQty(prod.id, 1)"
                                    class="min-w-11 min-h-11 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown inline-flex items-center justify-center"
                                    :aria-label="`Tambah ${prod.name}`"
                                >
                                    <Plus class="w-4 h-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Cost Overrides for Simulation -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <div>
                            <label for="sim-pack" class="block text-[11px] font-semibold text-artisan-brown mb-1">Kemasan (Rp)</label>
                            <input
                                id="sim-pack"
                                v-model.number="mixPackagingOverride"
                                type="number"
                                min="0"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            />
                        </div>
                        <div>
                            <label for="sim-add" class="block text-[11px] font-semibold text-artisan-brown mb-1">Tambahan (Rp)</label>
                            <input
                                id="sim-add"
                                v-model.number="mixAdditionalOverride"
                                type="number"
                                min="0"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            />
                        </div>
                        <div>
                            <label for="sim-margin" class="block text-[11px] font-semibold text-artisan-brown mb-1">Target Margin (%)</label>
                            <input
                                id="sim-margin"
                                v-model.number="mixMarginOverride"
                                type="number"
                                min="0"
                                max="95"
                                step="0.5"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            />
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="verifyMixOnServer"
                        :disabled="mixLoading"
                        class="min-h-11 w-full py-2.5 px-4 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-xs disabled:opacity-60"
                    >
                        <Calculator class="w-4 h-4" aria-hidden="true" />
                        <span>{{ mixLoading ? 'Menghitung & Memvalidasi...' : 'Hitung HPP Campuran di Server' }}</span>
                    </button>
                </div>

                <!-- Right Column: Server Verification Result -->
                <div class="lg:col-span-5 bg-white border border-artisan-border rounded-xl p-5 sm:p-6 shadow-sm space-y-4">
                    <h2 class="font-serif text-lg font-bold text-artisan-brown">Hasil Perhitungan HPP Mix</h2>

                    <div v-if="mixLoading" class="p-6 text-center text-xs text-artisan-muted">
                        Sedang memvalidasi komposisi dan menghitung HPP paket campuran...
                    </div>

                    <div
                        v-else-if="mixServerError"
                        role="alert"
                        class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-start gap-2.5"
                    >
                        <AlertCircle class="w-4 h-4 text-rose-700 shrink-0 mt-0.5" aria-hidden="true" />
                        <div>
                            <strong class="block">Komposisi Tidak Valid</strong>
                            <span class="mt-0.5 block">{{ mixServerError }}</span>
                        </div>
                    </div>

                    <div v-else-if="mixServerResult" class="space-y-4">
                        <div class="border border-artisan-border rounded-lg divide-y divide-artisan-surface-soft text-xs">
                            <div
                                v-for="item in mixServerResult.items"
                                :key="item.product_id"
                                class="px-3.5 py-2.5 flex items-center justify-between gap-2"
                            >
                                <div>
                                    <span class="font-bold text-artisan-brown">{{ item.quantity }}x {{ item.product_name }}</span>
                                    <span class="block text-[11px] text-artisan-muted">
                                        @ {{ formatRupiahExact(item.hpp_per_unit) }}
                                    </span>
                                </div>
                                <span class="font-semibold text-artisan-brown">{{ formatRupiahExact(item.subtotal_hpp) }}</span>
                            </div>
                        </div>

                        <div class="space-y-2 text-xs pt-2 border-t border-artisan-border">
                            <div class="flex justify-between text-artisan-muted">
                                <span>Total HPP Isi ({{ mixServerResult.total_pieces }} pcs)</span>
                                <span class="font-semibold text-artisan-brown">{{ formatRupiahExact(mixServerResult.items_hpp) }}</span>
                            </div>
                            <div class="flex justify-between text-artisan-muted">
                                <span>Biaya Kemasan</span>
                                <span class="font-semibold text-artisan-brown">{{ formatRupiahExact(mixServerResult.packaging_cost) }}</span>
                            </div>
                            <div class="flex justify-between text-artisan-muted">
                                <span>Biaya Tambahan</span>
                                <span class="font-semibold text-artisan-brown">{{ formatRupiahExact(mixServerResult.additional_cost) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-artisan-border text-sm font-bold text-artisan-brown">
                                <span>Total HPP Paket Mix</span>
                                <span>{{ formatRupiahExact(mixServerResult.hpp_total) }}</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-lg bg-artisan-cream border border-artisan-border space-y-2 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-artisan-muted">Rekomendasi (Margin {{ formatMarginPercent(mixServerResult.target_margin) }})</span>
                                <span class="font-bold text-sm text-artisan-primary-hover">
                                    {{ formatRupiahExact(mixServerResult.recommended_price) }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-artisan-border">
                                <span class="text-artisan-muted">Harga Jual Mix Terkonfigurasi</span>
                                <span class="font-bold text-sm text-artisan-brown">
                                    {{ mixServerResult.configured_selling_price !== null
                                        ? formatRupiahExact(mixServerResult.configured_selling_price)
                                        : 'Belum diatur' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-6 text-center rounded-lg bg-artisan-cream border border-artisan-border text-xs text-artisan-muted">
                        Atur jumlah varian di sebelah kiri hingga tepat {{ mixTargetSize }} pcs, lalu klik tombol hitung untuk melihat rincian HPP dan rekomendasi harga jualnya.
                    </div>
                </div>
            </section>
        </div>

        <!-- Price & HPP Editor Modal -->
        <div
            v-if="editorOpen && editingTarget"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="price-editor-title"
            @click.self="closePriceEditor"
        >
            <div class="bg-white border border-artisan-border rounded-xl w-full max-w-lg shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 border-b border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <div>
                        <h2 id="price-editor-title" class="font-serif text-lg font-bold text-artisan-brown">
                            {{ editingTarget.product.name }}
                        </h2>
                        <p class="text-xs text-artisan-muted">
                            Paket {{ editingTarget.pkg.name }} ({{ editingTarget.pkg.quantity }} pcs)
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closePriceEditor"
                        class="min-h-[40px] min-w-[40px] inline-flex items-center justify-center rounded-md text-artisan-muted hover:text-artisan-brown hover:bg-white"
                        aria-label="Tutup jendela atur harga"
                    >
                        <X class="w-5 h-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="submitPrice" class="p-5 space-y-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="ed-hpp" class="block text-[11px] font-semibold text-artisan-brown mb-1">
                                HPP / pcs (Rp)
                            </label>
                            <input
                                id="ed-hpp"
                                v-model.number="priceForm.hpp_per_unit"
                                type="number"
                                min="0"
                                step="50"
                                required
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                            />
                        </div>

                        <div>
                            <label for="ed-pack" class="block text-[11px] font-semibold text-artisan-brown mb-1">
                                Biaya Kemasan (Rp)
                            </label>
                            <input
                                id="ed-pack"
                                v-model.number="priceForm.packaging_cost"
                                type="number"
                                min="0"
                                step="50"
                                required
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                            />
                        </div>

                        <div>
                            <label for="ed-add" class="block text-[11px] font-semibold text-artisan-brown mb-1">
                                Biaya Tambahan (Rp)
                            </label>
                            <input
                                id="ed-add"
                                v-model.number="priceForm.additional_cost"
                                type="number"
                                min="0"
                                step="50"
                                required
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                            />
                        </div>
                    </div>

                    <!-- Live HPP Summary -->
                    <div class="p-3.5 rounded-lg bg-artisan-cream border border-artisan-border text-xs space-y-1.5">
                        <div class="flex justify-between text-artisan-muted">
                            <span>{{ editingTarget.pkg.quantity }} pcs &times; {{ formatRupiahExact(priceForm.hpp_per_unit) }}</span>
                            <span>{{ formatRupiahExact((Number(priceForm.hpp_per_unit) || 0) * editingTarget.pkg.quantity) }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-artisan-brown pt-1.5 border-t border-artisan-border">
                            <span>Total HPP Paket</span>
                            <span>{{ formatRupiahExact(computedHppTotal) }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                        <div>
                            <label for="ed-margin" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                Target Margin (%)
                            </label>
                            <input
                                id="ed-margin"
                                v-model.number="priceForm.target_margin_percent"
                                type="number"
                                min="0"
                                max="95"
                                step="0.5"
                                required
                                class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                            />
                            <p v-if="priceForm.errors.target_margin_percent" class="text-rose-700 text-xs mt-1">
                                {{ priceForm.errors.target_margin_percent }}
                            </p>
                        </div>

                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs">
                            <span class="text-emerald-800 block text-[11px]">Harga Rekomendasi</span>
                            <span class="font-bold text-sm text-emerald-950">
                                {{ formatRupiahExact(computedRecommendedPrice) }}
                            </span>
                        </div>
                    </div>

                    <!-- Price Mode Toggle -->
                    <div class="space-y-3 pt-1">
                        <span class="block text-xs font-semibold text-artisan-brown">Penetapan Harga Jual Akhir</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label
                                :class="[
                                    'p-3 rounded-lg border text-xs flex items-center gap-2',
                                    !priceForm.is_manual_price ? 'bg-artisan-surface-soft border-artisan-primary font-bold text-artisan-brown' : 'bg-white border-artisan-border text-artisan-muted'
                                ]"
                            >
                                <input
                                    type="radio"
                                    :value="false"
                                    v-model="priceForm.is_manual_price"
                                    class="text-artisan-primary"
                                />
                                <span>Pakai Rekomendasi</span>
                            </label>

                            <label
                                :class="[
                                    'p-3 rounded-lg border text-xs flex items-center gap-2',
                                    priceForm.is_manual_price ? 'bg-artisan-surface-soft border-artisan-primary font-bold text-artisan-brown' : 'bg-white border-artisan-border text-artisan-muted'
                                ]"
                            >
                                <input
                                    type="radio"
                                    :value="true"
                                    v-model="priceForm.is_manual_price"
                                    class="text-artisan-primary"
                                />
                                <span>Override Manual</span>
                            </label>
                        </div>

                        <div v-if="priceForm.is_manual_price">
                            <label for="ed-selling" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                Harga Jual Manual (Rp)
                            </label>
                            <input
                                id="ed-selling"
                                v-model.number="priceForm.selling_price"
                                type="number"
                                min="0"
                                step="100"
                                required
                                class="w-full px-3.5 py-2.5 text-sm font-bold bg-white border border-artisan-primary rounded-lg"
                            />
                            <p v-if="priceForm.errors.selling_price" class="text-rose-700 text-xs mt-1">
                                {{ priceForm.errors.selling_price }}
                            </p>
                        </div>

                        <!-- Realized Margin & Gross Profit Preview -->
                        <div class="p-3 rounded-lg bg-artisan-cream border border-artisan-border flex justify-between text-xs text-artisan-brown">
                            <span>Margin Aktual: <strong>{{ computedActualMarginPercent }}%</strong></span>
                            <span>Laba Kotor / Paket: <strong>{{ formatRupiahExact(effectiveFinalPrice - computedHppTotal) }}</strong></span>
                        </div>
                    </div>

                    <label for="ed-active" class="flex items-center gap-2.5 text-xs font-semibold text-artisan-brown">
                        <input
                            id="ed-active"
                            v-model="priceForm.is_active"
                            type="checkbox"
                            class="w-4 h-4 rounded text-artisan-primary border-artisan-border"
                        />
                        <span>Aktif dijual untuk kombinasi varian dan paket ini</span>
                    </label>

                    <div class="pt-4 border-t border-artisan-border flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closePriceEditor"
                            class="min-h-11 px-4 py-2 text-xs font-semibold text-artisan-muted hover:text-artisan-brown"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="priceForm.processing"
                            class="min-h-11 px-5 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
                        >
                            <Save class="w-4 h-4" aria-hidden="true" />
                            <span>{{ priceForm.processing ? 'Menyimpan...' : 'Simpan Harga' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
