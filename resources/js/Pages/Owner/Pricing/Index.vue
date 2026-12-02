<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Edit3, Package, Save, X } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact } from '@/utils/currency';
import type { Product, ProductPackage, ProductPrice } from '@/types';

const props = defineProps<{
    products: Product[];
    packages: ProductPackage[];
    prices: ProductPrice[];
}>();

const priceLookup = computed(() => {
    const pricesByProductAndPackage = new Map<string, ProductPrice>();

    for (const price of props.prices) {
        pricesByProductAndPackage.set(`${price.product_id}-${price.package_id}`, price);
    }

    return pricesByProductAndPackage;
});

const mixPackages = computed(() => props.packages.filter((pkg) => pkg.allow_mix && pkg.quantity > 1));
const editorOpen = ref(false);
const editingTarget = ref<{ product: Product; pkg: ProductPackage } | null>(null);
const priceInput = ref<HTMLInputElement | null>(null);
const priceTrigger = ref<HTMLElement | null>(null);
const priceForm = useForm({
    selling_price: '',
    is_active: true,
});

const getPrice = (productId: number, packageId: number): ProductPrice | undefined => {
    return priceLookup.value.get(`${productId}-${packageId}`);
};

const openPriceEditor = (product: Product, pkg: ProductPackage, event: MouseEvent): void => {
    if (event.currentTarget instanceof HTMLElement) {
        priceTrigger.value = event.currentTarget;
    }

    editingTarget.value = { product, pkg };
    const price = getPrice(product.id, pkg.id);

    priceForm.clearErrors();
    priceForm.selling_price = price ? String(price.selling_price) : '';
    priceForm.is_active = price?.is_active ?? true;
    editorOpen.value = true;
    void nextTick(() => priceInput.value?.focus());
};

const closePriceEditor = (): void => {
    editorOpen.value = false;
    editingTarget.value = null;
    priceTrigger.value?.focus();
    priceTrigger.value = null;
};

const savePrice = (): void => {
    if (! editingTarget.value) {
        return;
    }

    const { product, pkg } = editingTarget.value;
    priceForm.put(`/owner/pricing/${product.id}/${pkg.id}`, {
        preserveScroll: true,
        onSuccess: closePriceEditor,
    });
};

const handleKeydown = (event: KeyboardEvent): void => {
    if (event.key === 'Escape' && editorOpen.value) {
        closePriceEditor();
    }
};

const trapEditorFocus = (event: KeyboardEvent): void => {
    if (event.key !== 'Tab' || !(event.currentTarget instanceof HTMLElement)) {
        return;
    }

    const focusableElements = event.currentTarget.querySelectorAll<HTMLElement>(
        'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]',
    );
    const firstElement = focusableElements.item(0);
    const lastElement = focusableElements.item(focusableElements.length - 1);

    if (!firstElement || !lastElement) {
        return;
    }

    if (event.shiftKey && document.activeElement === firstElement) {
        event.preventDefault();
        lastElement.focus();
    } else if (!event.shiftKey && document.activeElement === lastElement) {
        event.preventDefault();
        firstElement.focus();
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <AppLayout>
        <Head title="Harga Produk - Bolen Sansaisha" />

        <div class="space-y-6">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Harga Produk</h1>
                    <p class="mt-1 text-sm text-artisan-muted">
                        Tetapkan harga jual manual untuk setiap varian dan ukuran paket.
                    </p>
                </div>
                <Link
                    href="/owner/products"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-artisan-border bg-white px-4 py-2 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream"
                >
                    <Package class="h-4 w-4" aria-hidden="true" />
                    Kelola varian dan paket
                </Link>
            </header>

            <section aria-labelledby="price-matrix-heading" class="space-y-4">
                <div>
                    <h2 id="price-matrix-heading" class="font-serif text-lg font-bold text-artisan-brown">Matriks harga varian</h2>
                    <p class="mt-1 text-sm text-artisan-muted">Harga berlaku untuk transaksi baru; pesanan yang sudah dibuat tetap memakai harga saat pemesanan.</p>
                </div>

                <div v-if="!products.length || !packages.length" class="rounded-lg border border-artisan-border bg-white p-6 text-sm text-artisan-brown">
                    Tambahkan varian dan ukuran paket terlebih dahulu.
                </div>

                <div v-else class="space-y-4 lg:hidden">
                    <article
                        v-for="product in products"
                        :key="product.id"
                        class="overflow-hidden rounded-lg border border-artisan-border bg-white"
                    >
                        <h3 class="border-b border-artisan-border bg-artisan-cream px-4 py-3 font-semibold text-artisan-brown">
                            {{ product.name }}
                        </h3>
                        <ul class="divide-y divide-artisan-border">
                            <li
                                v-for="pkg in packages"
                                :key="pkg.id"
                                class="flex items-center justify-between gap-3 p-4"
                            >
                                <div>
                                    <p class="text-sm font-medium text-artisan-brown">{{ pkg.name }}</p>
                                    <p class="mt-1 text-sm font-semibold text-artisan-primary-hover">
                                        {{ Number(getPrice(product.id, pkg.id)?.selling_price ?? 0) > 0
                                            ? `${getPrice(product.id, pkg.id)?.is_active ? '' : 'Nonaktif · '}${formatRupiahExact(getPrice(product.id, pkg.id)?.selling_price)}`
                                            : 'Belum diatur' }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="openPriceEditor(product, pkg, $event)"
                                    class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-md border border-artisan-border px-3 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream"
                                >
                                    <Edit3 class="h-4 w-4" aria-hidden="true" />
                                    Atur
                                </button>
                            </li>
                        </ul>
                    </article>
                </div>

                <div v-if="products.length && packages.length" class="hidden overflow-hidden rounded-lg border border-artisan-border bg-white lg:block">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead class="border-b border-artisan-border bg-artisan-cream text-artisan-brown">
                                <tr>
                                    <th scope="col" class="min-w-52 px-4 py-3 font-semibold">Varian</th>
                                    <th v-for="pkg in packages" :key="pkg.id" scope="col" class="min-w-40 px-4 py-3 font-semibold">
                                        {{ pkg.name }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-artisan-border">
                                <tr v-for="product in products" :key="product.id">
                                    <th scope="row" class="px-4 py-4 font-semibold text-artisan-brown">{{ product.name }}</th>
                                    <td v-for="pkg in packages" :key="pkg.id" class="border-l border-artisan-border px-4 py-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-medium text-artisan-brown">
                                                {{ Number(getPrice(product.id, pkg.id)?.selling_price ?? 0) > 0
                                                    ? `${getPrice(product.id, pkg.id)?.is_active ? '' : 'Nonaktif · '}${formatRupiahExact(getPrice(product.id, pkg.id)?.selling_price)}`
                                                    : 'Belum diatur' }}
                                            </span>
                                            <button
                                                type="button"
                                                @click="openPriceEditor(product, pkg, $event)"
                                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-artisan-border px-2.5 text-xs font-semibold text-artisan-brown hover:bg-artisan-cream"
                                                :aria-label="`Atur harga ${product.name} ${pkg.name}`"
                                            >
                                                <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                                                Atur
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section v-if="mixPackages.length" class="space-y-3 rounded-lg border border-artisan-border bg-white p-5">
                <div>
                    <h2 class="font-serif text-lg font-bold text-artisan-brown">Harga paket campuran</h2>
                    <p class="mt-1 text-sm text-artisan-muted">Satu harga berlaku untuk seluruh komposisi rasa pada ukuran paket yang sama.</p>
                </div>
                <ul class="divide-y divide-artisan-border">
                    <li v-for="pkg in mixPackages" :key="pkg.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span class="font-medium text-artisan-brown">{{ pkg.name }}</span>
                        <span class="font-semibold text-artisan-brown">
                            {{ pkg.mix_selling_price !== null && Number(pkg.mix_selling_price) > 0
                                ? formatRupiahExact(pkg.mix_selling_price)
                                : 'Belum diatur' }}
                        </span>
                    </li>
                </ul>
                <Link href="/owner/products" class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-semibold text-artisan-primary-hover underline underline-offset-4">
                    Atur harga paket campuran
                </Link>
            </section>
        </div>

        <div
            v-if="editorOpen && editingTarget"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="price-editor-title"
            @keydown="trapEditorFocus"
            @click.self="closePriceEditor"
        >
            <div class="flex max-h-[calc(100dvh-2rem)] w-full max-w-md flex-col overflow-hidden rounded-lg border border-artisan-border bg-white">
                <div class="flex items-start justify-between gap-3 border-b border-artisan-border bg-artisan-cream px-5 py-4">
                    <div>
                        <h2 id="price-editor-title" class="font-serif text-lg font-bold text-artisan-brown">
                            {{ editingTarget.product.name }}
                        </h2>
                        <p class="mt-1 text-sm text-artisan-muted">{{ editingTarget.pkg.name }}</p>
                    </div>
                    <button
                        type="button"
                        @click="closePriceEditor"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-artisan-brown hover:bg-white"
                        aria-label="Tutup pengaturan harga"
                    >
                        <X class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <form @submit.prevent="savePrice" class="space-y-5 overflow-y-auto p-5">
                    <div>
                        <label for="selling-price" class="mb-1.5 block text-sm font-semibold text-artisan-brown">Harga jual (Rp)</label>
                        <input
                            ref="priceInput"
                            id="selling-price"
                            v-model="priceForm.selling_price"
                            type="number"
                            min="0"
                            max="99999999"
                            step="0.01"
                            required
                            class="min-h-11 w-full rounded-md border border-artisan-border bg-white px-3 text-sm text-artisan-text"
                        />
                        <p v-if="priceForm.errors.selling_price" role="alert" class="mt-1 text-sm text-rose-800">
                            {{ priceForm.errors.selling_price }}
                        </p>
                    </div>

                    <label for="price-active" class="flex min-h-11 items-center gap-2.5 text-sm font-medium text-artisan-brown">
                        <input id="price-active" v-model="priceForm.is_active" type="checkbox" class="h-4 w-4 rounded border-artisan-border text-artisan-primary" />
                        Harga ini aktif untuk pesanan baru
                    </label>

                    <div class="flex justify-end gap-3 border-t border-artisan-border pt-4">
                        <button
                            type="button"
                            @click="closePriceEditor"
                            class="min-h-11 rounded-md px-4 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="priceForm.processing"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md bg-artisan-primary px-4 text-sm font-semibold text-white hover:bg-artisan-primary-hover disabled:opacity-60"
                        >
                            <Save class="h-4 w-4" aria-hidden="true" />
                            {{ priceForm.processing ? 'Menyimpan...' : 'Simpan Harga' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
