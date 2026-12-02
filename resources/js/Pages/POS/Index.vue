<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MixComposerModal from '@/Components/Orders/MixComposerModal.vue';
import QuickCustomerModal from '@/Components/Orders/QuickCustomerModal.vue';
import { formatRupiahExact } from '@/utils/currency';
import {
    ShoppingBag,
    Plus,
    Minus,
    Trash2,
    Layers,
    UserPlus,
    AlertCircle,
    CheckCircle2,
} from 'lucide-vue-next';
import type { Customer, Product, ProductPackage, ProductPrice, PaymentMethod } from '@/types';

const props = defineProps<{
    products: Product[];
    packages: ProductPackage[];
    prices: ProductPrice[];
    customers: Customer[];
}>();

interface CartItem {
    key: string;
    is_mix: boolean;
    product_id: number | null;
    package_id: number;
    label: string;
    package_name: string;
    unit_price: number;
    quantity: number;
    mix_composition?: Record<number, number>;
    mix_summary?: string;
}

const customerList = ref<Customer[]>([...props.customers]);
const selectedProductId = ref<number>(props.products[0]?.id ?? 0);
const cart = ref<CartItem[]>([]);

const priceMap = computed(() => {
    const map = new Map<string, ProductPrice>();
    for (const p of props.prices) {
        map.set(`${p.product_id}-${p.package_id}`, p);
    }
    return map;
});

const getUnitPrice = (productId: number, packageId: number): number => {
    const found = priceMap.value.get(`${productId}-${packageId}`);
    return found ? Number(found.selling_price) : 0;
};

const addRegularToCart = (pkg: ProductPackage) => {
    const prod = props.products.find((p) => p.id === selectedProductId.value);
    if (!prod) return;

    const unitPrice = getUnitPrice(prod.id, pkg.id);
    if (unitPrice <= 0) return;

    const key = `reg-${prod.id}-${pkg.id}`;
    const existing = cart.value.find((c) => c.key === key);
    if (existing) {
        existing.quantity += 1;
        return;
    }

    cart.value.push({
        key,
        is_mix: false,
        product_id: prod.id,
        package_id: pkg.id,
        label: prod.name,
        package_name: pkg.name,
        unit_price: unitPrice,
        quantity: 1,
    });
};

// Mix Composer
const mixModalOpen = ref(false);
const mixPackageTarget = ref<ProductPackage | null>(null);

const openMixModal = (pkg: ProductPackage) => {
    if (!pkg.mix_selling_price || Number(pkg.mix_selling_price) <= 0) return;
    mixPackageTarget.value = pkg;
    mixModalOpen.value = true;
};

const onMixConfirmed = ({ composition }: { composition: Record<number, number> }) => {
    const pkg = mixPackageTarget.value;
    if (!pkg || !pkg.mix_selling_price) return;

    const summary = Object.entries(composition)
        .map(([pid, qty]) => {
            const p = props.products.find((item) => item.id === Number(pid));
            return `${qty}x ${p?.name ?? 'Varian'}`;
        })
        .join(', ');

    cart.value.push({
        key: `mix-${pkg.id}-${Date.now()}`,
        is_mix: true,
        product_id: null,
        package_id: pkg.id,
        label: `Paket Campuran (${pkg.name})`,
        package_name: pkg.name,
        unit_price: Number(pkg.mix_selling_price),
        quantity: 1,
        mix_composition: composition,
        mix_summary: summary,
    });

    mixModalOpen.value = false;
    mixPackageTarget.value = null;
};

const updateCartQty = (index: number, delta: number) => {
    const next = cart.value[index].quantity + delta;
    if (next <= 0) {
        cart.value.splice(index, 1);
    } else {
        cart.value[index].quantity = next;
    }
};

const removeCartItem = (index: number) => {
    cart.value.splice(index, 1);
};

// Quick customer creation
const quickCustomerOpen = ref(false);
const onCustomerCreated = (newCustomer: Customer) => {
    customerList.value.push(newCustomer);
    form.customer_id = newCustomer.id;
};

const form = useForm({
    type: 'pos',
    customer_id: null as number | null,
    delivery_method: 'pickup' as 'pickup' | 'delivery',
    discount: 0,
    initial_payment_amount: 0,
    initial_payment_method: 'tunai' as PaymentMethod,
    notes: '',
    items: [] as Array<{
        product_id: number | null;
        package_id: number;
        is_mix: boolean;
        quantity: number;
        mix_composition?: Record<number, number>;
    }>,
});

const subtotal = computed(() => {
    return cart.value.reduce((sum, item) => sum + item.unit_price * item.quantity, 0);
});

const grandTotal = computed(() => {
    return Math.max(0, subtotal.value - (Number(form.discount) || 0));
});

const paymentAmountEdited = ref(false);
const paymentMethods: Array<{ value: PaymentMethod; label: string }> = [
    { value: 'tunai', label: 'Tunai' },
    { value: 'transfer', label: 'Transfer bank' },
    { value: 'qris', label: 'QRIS' },
    { value: 'lainnya', label: 'Lainnya' },
];

watch(grandTotal, (total) => {
    if (!paymentAmountEdited.value) {
        form.initial_payment_amount = total;
    }
});

const submitPos = () => {
    if (cart.value.length === 0) return;

    form.items = cart.value.map((item) => ({
        product_id: item.product_id,
        package_id: item.package_id,
        is_mix: item.is_mix,
        quantity: item.quantity,
        mix_composition: item.mix_composition,
    }));

    form.post('/pos');
};
</script>

<template>
    <AppLayout>
        <Head title="Kasir POS - Bolen Sansaisha" />

        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Kasir Penjualan Langsung (POS)</h1>
                    <p class="text-xs sm:text-sm text-artisan-muted mt-0.5">
                        Pilih varian rasa dan ukuran paket, atau susun paket campuran untuk transaksi di tempat.
                    </p>
                </div>

                <Link
                    href="/orders/create"
                    class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-artisan-border bg-white hover:bg-artisan-cream text-artisan-brown text-xs font-bold"
                >
                    <span>Buat Pre-Order (PO)</span>
                </Link>
            </div>

            <!-- Server error banner -->
            <div
                v-if="form.errors.items"
                role="alert"
                class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-start gap-2.5"
            >
                <AlertCircle class="w-4 h-4 text-rose-700 shrink-0 mt-0.5" aria-hidden="true" />
                <span>{{ form.errors.items }}</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Product & Package Selector -->
                <div class="lg:col-span-7 space-y-5">
                    <!-- Step 1: Variant Picker -->
                    <div class="bg-white border border-artisan-border rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                        <h2 class="font-serif text-base font-bold text-artisan-brown">1. Pilih Varian Bolen</h2>

                        <div v-if="products.length === 0" class="p-4 rounded-lg bg-artisan-cream text-xs text-artisan-muted">
                            Belum ada varian aktif. Pemilik perlu mengaktifkan varian produk terlebih dahulu.
                        </div>

                        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button
                                v-for="prod in products"
                                :key="prod.id"
                                type="button"
                                @click="selectedProductId = prod.id"
                                :class="[
                                    'min-h-[48px] px-4 py-3 rounded-lg border text-left text-xs font-bold transition-colors',
                                    selectedProductId === prod.id
                                        ? 'bg-artisan-primary text-white border-artisan-primary shadow-xs'
                                        : 'bg-artisan-cream/60 text-artisan-brown border-artisan-border hover:bg-artisan-surface-soft'
                                ]"
                            >
                                {{ prod.name }}
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Package Size for Selected Variant -->
                    <div class="bg-white border border-artisan-border rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                        <h2 class="font-serif text-base font-bold text-artisan-brown">2. Tambah Ukuran Paket</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <button
                                v-for="pkg in packages"
                                :key="pkg.id"
                                type="button"
                                @click="addRegularToCart(pkg)"
                                :disabled="getUnitPrice(selectedProductId, pkg.id) <= 0"
                                class="min-h-[64px] p-3 rounded-lg border border-artisan-border bg-artisan-cream/60 hover:bg-artisan-surface-soft text-left flex flex-col justify-between disabled:opacity-50"
                            >
                                <span class="text-xs font-bold text-artisan-brown">{{ pkg.name }} ({{ pkg.quantity }} pcs)</span>
                                <span class="text-xs font-bold text-artisan-primary-hover mt-1">
                                    {{ getUnitPrice(selectedProductId, pkg.id) > 0
                                        ? formatRupiahExact(getUnitPrice(selectedProductId, pkg.id))
                                        : 'Harga belum diatur' }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Mixed Packages -->
                    <div class="bg-white border border-artisan-border rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                        <div class="flex items-center gap-2">
                            <Layers class="w-4 h-4 text-artisan-primary" aria-hidden="true" />
                            <h2 class="font-serif text-base font-bold text-artisan-brown">3. Paket Campuran (Mix Rasa)</h2>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <button
                                v-for="pkg in packages.filter((p) => p.allow_mix)"
                                :key="pkg.id"
                                type="button"
                                @click="openMixModal(pkg)"
                                :disabled="!pkg.mix_selling_price || Number(pkg.mix_selling_price) <= 0"
                                class="min-h-[64px] p-3 rounded-lg border border-artisan-border bg-white hover:bg-artisan-cream text-left flex flex-col justify-between disabled:opacity-50"
                            >
                                <span class="text-xs font-bold text-artisan-brown">Mix {{ pkg.name }}</span>
                                <span class="text-[11px] font-bold text-artisan-primary-hover mt-1">
                                    {{ pkg.mix_selling_price && Number(pkg.mix_selling_price) > 0
                                        ? formatRupiahExact(pkg.mix_selling_price)
                                        : 'Harga belum diatur' }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right: Cart & Checkout -->
                <div class="lg:col-span-5 bg-white border border-artisan-border rounded-xl p-4 sm:p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-artisan-border pb-3">
                        <h2 class="font-serif text-lg font-bold text-artisan-brown flex items-center gap-2">
                            <ShoppingBag class="w-5 h-5 text-artisan-primary" aria-hidden="true" />
                            <span>Keranjang POS</span>
                        </h2>
                        <span class="text-xs font-bold text-artisan-muted">{{ cart.length }} item</span>
                    </div>

                    <!-- Customer Optional Selector -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="pos-customer" class="text-xs font-semibold text-artisan-brown">
                                Pelanggan (Opsional untuk POS)
                            </label>
                            <button
                                type="button"
                                @click="quickCustomerOpen = true"
                                class="text-xs font-bold text-artisan-primary-hover hover:underline inline-flex items-center gap-1"
                            >
                                <UserPlus class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Pelanggan Baru</span>
                            </button>
                        </div>
                        <select
                            id="pos-customer"
                            v-model="form.customer_id"
                            class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                        >
                            <option :value="null">Pelanggan Umum (Walk-in)</option>
                            <option v-for="c in customerList" :key="c.id" :value="c.id">
                                {{ c.name }}{{ c.phone ? ` (${c.phone})` : '' }}
                            </option>
                        </select>
                    </div>

                    <!-- Cart Items -->
                    <div v-if="cart.length === 0" class="p-6 text-center rounded-lg bg-artisan-cream border border-artisan-border text-xs text-artisan-muted">
                        Keranjang masih kosong. Pilih varian dan paket di sebelah kiri untuk memulai transaksi.
                    </div>

                    <div v-else class="divide-y divide-artisan-border border border-artisan-border rounded-xl overflow-hidden">
                        <div v-for="(item, idx) in cart" :key="item.key" class="p-3 bg-white space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-artisan-brown">{{ item.label }}</div>
                                    <div class="text-[11px] text-artisan-muted">
                                        {{ item.package_name }} &times; {{ formatRupiahExact(item.unit_price) }}
                                    </div>
                                    <div v-if="item.mix_summary" class="text-[11px] text-artisan-brown mt-1 bg-artisan-cream px-2 py-1 rounded">
                                        Isi: {{ item.mix_summary }}
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="removeCartItem(idx)"
                                    class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded text-rose-700 hover:bg-rose-50"
                                    :aria-label="`Hapus ${item.label}`"
                                >
                                    <Trash2 class="w-4 h-4" aria-hidden="true" />
                                </button>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="updateCartQty(idx, -1)"
                                        class="min-w-[38px] min-h-[38px] rounded border border-artisan-border bg-artisan-cream inline-flex items-center justify-center"
                                        aria-label="Kurangi jumlah"
                                    >
                                        <Minus class="w-3.5 h-3.5" aria-hidden="true" />
                                    </button>
                                    <span class="w-8 text-center text-xs font-bold">{{ item.quantity }}</span>
                                    <button
                                        type="button"
                                        @click="updateCartQty(idx, 1)"
                                        class="min-w-[38px] min-h-[38px] rounded border border-artisan-border bg-artisan-cream inline-flex items-center justify-center"
                                        aria-label="Tambah jumlah"
                                    >
                                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                                <span class="text-xs font-bold text-artisan-brown">
                                    {{ formatRupiahExact(item.unit_price * item.quantity) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Discount & Notes -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="pos-discount" class="block text-[11px] font-semibold text-artisan-brown mb-1">Diskon (Rp)</label>
                            <input
                                id="pos-discount"
                                v-model.number="form.discount"
                                type="number"
                                min="0"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            />
                        </div>
                        <div>
                            <label for="pos-notes" class="block text-[11px] font-semibold text-artisan-brown mb-1">Catatan</label>
                            <input
                                id="pos-notes"
                                v-model="form.notes"
                                type="text"
                                placeholder="Catatan singkat"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            />
                        </div>
                    </div>

                    <!-- Totals -->
                    <div class="p-4 rounded-xl bg-artisan-cream border border-artisan-border space-y-1.5 text-xs">
                        <div class="flex justify-between text-artisan-muted">
                            <span>Subtotal</span>
                            <span class="font-semibold text-artisan-brown">{{ formatRupiahExact(subtotal) }}</span>
                        </div>
                        <div v-if="form.discount > 0" class="flex justify-between text-artisan-muted">
                            <span>Diskon</span>
                            <span class="font-semibold text-rose-700">-{{ formatRupiahExact(form.discount) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-artisan-border text-base font-bold text-artisan-brown">
                            <span>Total Tagihan</span>
                            <span>{{ formatRupiahExact(grandTotal) }}</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h3 class="font-serif text-sm font-bold text-artisan-brown">Pembayaran saat checkout</h3>
                        <div>
                            <label for="pos-payment-amount" class="block text-[11px] font-semibold text-artisan-brown mb-1">
                                Jumlah diterima (Rp)
                            </label>
                            <input
                                id="pos-payment-amount"
                                v-model.number="form.initial_payment_amount"
                                @input="paymentAmountEdited = true"
                                type="number"
                                min="0"
                                :max="grandTotal"
                                step="0.01"
                                class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                aria-describedby="pos-payment-amount-error"
                            />
                            <p
                                v-if="form.errors.initial_payment_amount"
                                id="pos-payment-amount-error"
                                role="alert"
                                class="mt-1 text-xs text-rose-800"
                            >
                                {{ form.errors.initial_payment_amount }}
                            </p>
                        </div>
                        <div>
                            <label for="pos-payment-method" class="block text-[11px] font-semibold text-artisan-brown mb-1">
                                Metode pembayaran
                            </label>
                            <select
                                id="pos-payment-method"
                                v-model="form.initial_payment_method"
                                class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            >
                                <option v-for="method in paymentMethods" :key="method.value" :value="method.value">
                                    {{ method.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.initial_payment_method" role="alert" class="mt-1 text-xs text-rose-800">
                                {{ form.errors.initial_payment_method }}
                            </p>
                        </div>
                        <p class="text-[11px] text-artisan-brown">
                            Masukkan nominal yang diterima. Nilai awal mengikuti total tagihan dan dapat diubah untuk mencatat DP atau pembayaran sebagian.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="submitPos"
                        :disabled="cart.length === 0 || form.processing"
                        class="min-h-[48px] w-full py-3 px-4 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-sm disabled:opacity-50"
                    >
                        <CheckCircle2 class="w-4 h-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Menyimpan Transaksi...' : 'Simpan Transaksi POS' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <MixComposerModal
            :open="mixModalOpen"
            :pkg="mixPackageTarget"
            :products="products"
            @close="mixModalOpen = false"
            @confirm="onMixConfirmed"
        />

        <QuickCustomerModal
            :open="quickCustomerOpen"
            @close="quickCustomerOpen = false"
            @created="onCustomerCreated"
        />
    </AppLayout>
</template>
