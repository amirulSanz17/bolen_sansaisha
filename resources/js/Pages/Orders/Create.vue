<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MixComposerModal from '@/Components/Orders/MixComposerModal.vue';
import QuickCustomerModal from '@/Components/Orders/QuickCustomerModal.vue';
import { formatRupiahExact } from '@/utils/currency';
import {
    ArrowLeft,
    Plus,
    Minus,
    Trash2,
    Layers,
    UserPlus,
    Save,
    AlertCircle,
} from 'lucide-vue-next';
import type { Customer, Product, ProductPackage, ProductPrice } from '@/types';

const props = defineProps<{
    products: Product[];
    packages: ProductPackage[];
    prices: ProductPrice[];
    customers: Customer[];
    todayDate: string;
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
const selectedPackageId = ref<number>(props.packages[0]?.id ?? 0);
const cart = ref<CartItem[]>([]);

const priceMap = computed(() => {
    const map = new Map<string, ProductPrice>();
    for (const p of props.prices) {
        map.set(`${p.product_id}-${p.package_id}`, p);
    }
    return map;
});

const selectedRegularPrice = computed(() => {
    const found = priceMap.value.get(`${selectedProductId.value}-${selectedPackageId.value}`);
    return found ? Number(found.selling_price) : 0;
});

const addRegularItem = () => {
    const prod = props.products.find((p) => p.id === selectedProductId.value);
    const pkg = props.packages.find((p) => p.id === selectedPackageId.value);
    if (!prod || !pkg || selectedRegularPrice.value <= 0) return;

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
        unit_price: selectedRegularPrice.value,
        quantity: 1,
    });
};

// Mix Modal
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

// Quick Customer Modal
const quickCustomerOpen = ref(false);
const onCustomerCreated = (newCustomer: Customer) => {
    customerList.value.push(newCustomer);
    form.customer_id = newCustomer.id;
    const defaultAddr = newCustomer.addresses?.[0]?.address ?? '';
    if (defaultAddr) {
        form.delivery_address = defaultAddr;
    }
};

const form = useForm({
    type: 'po',
    customer_id: (props.customers[0]?.id ?? null) as number | null,
    delivery_date: props.todayDate,
    delivery_time: '',
    delivery_method: 'pickup' as 'pickup' | 'delivery',
    delivery_address: '',
    delivery_notes: '',
    discount: 0,
    notes: '',
    items: [] as Array<{
        product_id: number | null;
        package_id: number;
        is_mix: boolean;
        quantity: number;
        mix_composition?: Record<number, number>;
    }>,
});

const onCustomerSelect = () => {
    const cust = customerList.value.find((c) => c.id === form.customer_id);
    if (cust && cust.addresses && cust.addresses.length > 0 && !form.delivery_address) {
        form.delivery_address = cust.addresses[0].address;
    }
};

const subtotal = computed(() => cart.value.reduce((s, i) => s + i.unit_price * i.quantity, 0));
const grandTotal = computed(() => Math.max(0, subtotal.value - (Number(form.discount) || 0)));

const submitPo = () => {
    if (cart.value.length === 0) return;

    form.items = cart.value.map((item) => ({
        product_id: item.product_id,
        package_id: item.package_id,
        is_mix: item.is_mix,
        quantity: item.quantity,
        mix_composition: item.mix_composition,
    }));

    form.post('/orders');
};
</script>

<template>
    <AppLayout>
        <Head title="Buat Pre-Order (PO) - Bolen Sansaisha" />

        <div class="max-w-5xl mx-auto space-y-6">
            <div class="flex items-center gap-3">
                <Link
                    href="/orders"
                    class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg border border-artisan-border bg-white text-artisan-brown hover:bg-artisan-cream"
                    aria-label="Kembali ke daftar pesanan"
                >
                    <ArrowLeft class="w-4 h-4" aria-hidden="true" />
                </Link>
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Catat Pesanan Pre-Order (PO)</h1>
                    <p class="text-xs text-artisan-muted mt-0.5">
                        Lengkapi data pelanggan, tanggal penyerahan, dan daftar paket bolen yang dipesan.
                    </p>
                </div>
            </div>

            <div
                v-if="form.errors.items || form.errors.customer_id || form.errors.delivery_date"
                role="alert"
                class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-start gap-2.5"
            >
                <AlertCircle class="w-4 h-4 text-rose-700 shrink-0 mt-0.5" aria-hidden="true" />
                <div class="space-y-1">
                    <p v-if="form.errors.customer_id">{{ form.errors.customer_id }}</p>
                    <p v-if="form.errors.delivery_date">{{ form.errors.delivery_date }}</p>
                    <p v-if="form.errors.items">{{ form.errors.items }}</p>
                </div>
            </div>

            <form @submit.prevent="submitPo" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left: Customer, Schedule & Items -->
                <div class="lg:col-span-7 space-y-5">
                    <!-- Customer & Schedule -->
                    <div class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs space-y-4">
                        <h2 class="font-serif text-base font-bold text-artisan-brown">1. Pelanggan &amp; Jadwal Penyerahan</h2>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="po-customer" class="text-xs font-semibold text-artisan-brown">Pilih Pelanggan *</label>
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
                                id="po-customer"
                                v-model="form.customer_id"
                                @change="onCustomerSelect"
                                required
                                class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            >
                                <option :value="null" disabled>-- Pilih Pelanggan --</option>
                                <option v-for="c in customerList" :key="c.id" :value="c.id">
                                    {{ c.name }}{{ c.phone ? ` (${c.phone})` : '' }}
                                </option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="po-date" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                    Tanggal Penyerahan *
                                </label>
                                <input
                                    id="po-date"
                                    v-model="form.delivery_date"
                                    type="date"
                                    required
                                    class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                />
                            </div>
                            <div>
                                <label for="po-time" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                    Jam Ambil / Kirim (Opsional)
                                </label>
                                <input
                                    id="po-time"
                                    v-model="form.delivery_time"
                                    type="time"
                                    class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <span class="block text-xs font-semibold text-artisan-brown">Metode Penyerahan</span>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    :class="[
                                        'p-3 rounded-lg border text-xs font-bold flex items-center gap-2',
                                        form.delivery_method === 'pickup' ? 'bg-artisan-surface-soft border-artisan-primary text-artisan-brown' : 'bg-white border-artisan-border text-artisan-muted'
                                    ]"
                                >
                                    <input type="radio" value="pickup" v-model="form.delivery_method" class="text-artisan-primary" />
                                    <span>Ambil di Tempat</span>
                                </label>
                                <label
                                    :class="[
                                        'p-3 rounded-lg border text-xs font-bold flex items-center gap-2',
                                        form.delivery_method === 'delivery' ? 'bg-artisan-surface-soft border-artisan-primary text-artisan-brown' : 'bg-white border-artisan-border text-artisan-muted'
                                    ]"
                                >
                                    <input type="radio" value="delivery" v-model="form.delivery_method" class="text-artisan-primary" />
                                    <span>Kirim ke Alamat</span>
                                </label>
                            </div>
                        </div>

                        <div v-if="form.delivery_method === 'delivery'">
                            <label for="po-addr" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                                Alamat Pengiriman
                            </label>
                            <textarea
                                id="po-addr"
                                v-model="form.delivery_address"
                                rows="2"
                                placeholder="Masukkan alamat lengkap tujuan pengiriman"
                                class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Item Selector -->
                    <div class="bg-white border border-artisan-border rounded-xl p-5 shadow-xs space-y-4">
                        <h2 class="font-serif text-base font-bold text-artisan-brown">2. Tambah Paket Bolen</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="po-prod" class="block text-xs font-semibold text-artisan-brown mb-1">Varian Rasa</label>
                                <select
                                    id="po-prod"
                                    v-model.number="selectedProductId"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                >
                                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="po-pkg" class="block text-xs font-semibold text-artisan-brown mb-1">Ukuran Paket</label>
                                <select
                                    id="po-pkg"
                                    v-model.number="selectedPackageId"
                                    class="w-full px-3 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                                >
                                    <option v-for="pkg in packages" :key="pkg.id" :value="pkg.id">
                                        {{ pkg.name }} ({{ pkg.quantity }} pcs)
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <div class="text-xs text-artisan-brown">
                                Harga satuan paket:
                                <strong>
                                    {{ selectedRegularPrice > 0 ? formatRupiahExact(selectedRegularPrice) : 'Belum diatur' }}
                                </strong>
                            </div>
                            <button
                                type="button"
                                @click="addRegularItem"
                                :disabled="selectedRegularPrice <= 0"
                                class="min-h-11 px-4 py-2 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-1.5 disabled:opacity-50"
                            >
                                <Plus class="w-4 h-4" aria-hidden="true" />
                                <span>Tambah Item</span>
                            </button>
                        </div>

                        <div class="pt-3 border-t border-artisan-border">
                            <span class="block text-xs font-bold text-artisan-brown mb-2">Atau Tambah Paket Campuran (Mix):</span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button
                                    v-for="pkg in packages.filter((p) => p.allow_mix)"
                                    :key="pkg.id"
                                    type="button"
                                    @click="openMixModal(pkg)"
                                    :disabled="!pkg.mix_selling_price || Number(pkg.mix_selling_price) <= 0"
                                    class="min-h-[48px] p-2.5 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-left disabled:opacity-50"
                                >
                                    <span class="text-xs font-bold text-artisan-brown flex items-center gap-1">
                                        <Layers class="w-3.5 h-3.5 text-artisan-primary" aria-hidden="true" />
                                        <span>Mix {{ pkg.name }}</span>
                                    </span>
                                    <span class="block text-[11px] text-artisan-primary-hover font-semibold mt-0.5">
                                        {{ pkg.mix_selling_price ? formatRupiahExact(pkg.mix_selling_price) : 'Belum diatur' }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Summary & Save -->
                <div class="lg:col-span-5 bg-white border border-artisan-border rounded-xl p-5 shadow-sm space-y-4">
                    <h2 class="font-serif text-lg font-bold text-artisan-brown">Ringkasan Pre-Order</h2>

                    <div v-if="cart.length === 0" class="p-6 text-center rounded-lg bg-artisan-cream border border-artisan-border text-xs text-artisan-muted">
                        Belum ada item ditambahkan.
                    </div>

                    <div v-else class="divide-y divide-artisan-border border border-artisan-border rounded-xl overflow-hidden">
                        <div v-for="(item, idx) in cart" :key="item.key" class="p-3 bg-white space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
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
                                    @click="cart.splice(idx, 1)"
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
                                        aria-label="Kurangi"
                                    >
                                        <Minus class="w-3.5 h-3.5" aria-hidden="true" />
                                    </button>
                                    <span class="w-8 text-center text-xs font-bold">{{ item.quantity }}</span>
                                    <button
                                        type="button"
                                        @click="updateCartQty(idx, 1)"
                                        class="min-w-[38px] min-h-[38px] rounded border border-artisan-border bg-artisan-cream inline-flex items-center justify-center"
                                        aria-label="Tambah"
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

                    <div class="space-y-3">
                        <div>
                            <label for="po-discount" class="block text-xs font-semibold text-artisan-brown mb-1">Diskon (Rp)</label>
                            <input
                                id="po-discount"
                                v-model.number="form.discount"
                                type="number"
                                min="0"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            />
                        </div>
                        <div>
                            <label for="po-notes" class="block text-xs font-semibold text-artisan-brown mb-1">Catatan Pesanan</label>
                            <textarea
                                id="po-notes"
                                v-model="form.notes"
                                rows="2"
                                placeholder="Catatan khusus produksi atau pengiriman"
                                class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg"
                            ></textarea>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-artisan-cream border border-artisan-border space-y-1.5 text-xs">
                        <div class="flex justify-between text-artisan-muted">
                            <span>Subtotal</span>
                            <span>{{ formatRupiahExact(subtotal) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-artisan-border text-base font-bold text-artisan-brown">
                            <span>Total Pre-Order</span>
                            <span>{{ formatRupiahExact(grandTotal) }}</span>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="cart.length === 0 || !form.customer_id || form.processing"
                        class="min-h-[48px] w-full py-3 px-4 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-sm disabled:opacity-50"
                    >
                        <Save class="w-4 h-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Menyimpan PO...' : 'Simpan Pre-Order' }}</span>
                    </button>
                </div>
            </form>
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
