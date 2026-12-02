<script setup lang="ts">
import { reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import { X, Minus, Plus, CheckCircle2, AlertCircle, Save } from 'lucide-vue-next';
import { formatRupiahExact } from '@/utils/currency';
import type { Product, ProductPackage } from '@/types';

const props = defineProps<{
    open: boolean;
    pkg: ProductPackage | null;
    products: Product[];
    initialComposition?: Record<number, number>;
    confirmLabel?: string;
    showNotesField?: boolean;
}>();

const emit = defineEmits<{
    close: [];
    confirm: [payload: { composition: Record<number, number>; notes: string }];
}>();

const quantities = reactive<Record<number, number>>({});
const changeNotes = reactive({ text: '' });

const syncInitial = () => {
    for (const p of props.products) {
        quantities[p.id] = props.initialComposition?.[p.id] ?? 0;
    }
    changeNotes.text = '';
};

watch(
    () => [props.open, props.pkg?.id],
    () => {
        if (props.open) {
            syncInitial();
        }
    },
    { immediate: true }
);

const totalSelected = computed(() => {
    return Object.values(quantities).reduce((sum, val) => sum + (Number(val) || 0), 0);
});

const targetSize = computed(() => props.pkg?.quantity ?? 0);
const isExactMatch = computed(() => targetSize.value > 0 && totalSelected.value === targetSize.value);

const adjust = (productId: number, delta: number) => {
    const next = Math.max(0, (quantities[productId] ?? 0) + delta);
    quantities[productId] = next;
};

const handleSubmit = () => {
    if (!isExactMatch.value) return;

    const clean: Record<number, number> = {};
    for (const [id, qty] of Object.entries(quantities)) {
        if (Number(qty) > 0) {
            clean[Number(id)] = Number(qty);
        }
    }

    emit('confirm', {
        composition: clean,
        notes: changeNotes.text,
    });
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && props.open) {
        emit('close');
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div
        v-if="open && pkg"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
        role="dialog"
        aria-modal="true"
        aria-labelledby="mix-modal-title"
        @click.self="emit('close')"
    >
        <div class="bg-white border border-artisan-border rounded-xl w-full max-w-lg shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-artisan-border bg-artisan-cream flex items-center justify-between gap-3">
                <div>
                    <h2 id="mix-modal-title" class="font-serif text-lg font-bold text-artisan-brown">
                        Pilih Komposisi Paket Mix ({{ pkg.name }})
                    </h2>
                    <p class="text-xs text-artisan-muted mt-0.5">
                        Harga paket:
                        <strong>{{ pkg.mix_selling_price ? formatRupiahExact(pkg.mix_selling_price) : 'Belum diatur' }}</strong>
                    </p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-md text-artisan-muted hover:text-artisan-brown hover:bg-white"
                    aria-label="Tutup jendela komposisi campuran"
                >
                    <X class="w-5 h-5" aria-hidden="true" />
                </button>
            </div>

            <div class="p-5 space-y-4 overflow-y-auto">
                <div
                    :class="[
                        'p-3 rounded-lg border flex items-center justify-between gap-2 text-xs',
                        isExactMatch
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                            : 'bg-amber-50 border-amber-200 text-amber-950'
                    ]"
                >
                    <div class="flex items-center gap-2 font-bold">
                        <CheckCircle2 v-if="isExactMatch" class="w-4 h-4 text-emerald-700 shrink-0" aria-hidden="true" />
                        <AlertCircle v-else class="w-4 h-4 text-amber-800 shrink-0" aria-hidden="true" />
                        <span v-if="isExactMatch">Komposisi tepat {{ targetSize }} pcs</span>
                        <span v-else-if="totalSelected < targetSize">
                            Kurang {{ targetSize - totalSelected }} pcs lagi
                        </span>
                        <span v-else>
                            Kelebihan {{ totalSelected - targetSize }} pcs
                        </span>
                    </div>
                    <span class="font-bold">{{ totalSelected }} / {{ targetSize }}</span>
                </div>

                <div class="divide-y divide-artisan-border border border-artisan-border rounded-xl overflow-hidden">
                    <div
                        v-for="prod in products"
                        :key="prod.id"
                        class="p-3 flex items-center justify-between gap-3 bg-white"
                    >
                        <span class="text-xs sm:text-sm font-bold text-artisan-brown">{{ prod.name }}</span>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="adjust(prod.id, -1)"
                                :disabled="(quantities[prod.id] ?? 0) <= 0"
                                class="min-w-11 min-h-11 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown inline-flex items-center justify-center disabled:opacity-40"
                                :aria-label="`Kurangi ${prod.name}`"
                            >
                                <Minus class="w-4 h-4" aria-hidden="true" />
                            </button>

                            <input
                                v-model.number="quantities[prod.id]"
                                type="number"
                                min="0"
                                :max="targetSize"
                                :aria-label="`Jumlah ${prod.name}`"
                                class="w-14 min-h-11 text-center text-sm font-bold border border-artisan-border rounded-lg bg-white"
                            />

                            <button
                                type="button"
                                @click="adjust(prod.id, 1)"
                                class="min-w-11 min-h-11 rounded-lg border border-artisan-border bg-artisan-cream hover:bg-artisan-surface-soft text-artisan-brown inline-flex items-center justify-center"
                                :aria-label="`Tambah ${prod.name}`"
                            >
                                <Plus class="w-4 h-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="showNotesField">
                    <label for="mix-change-notes" class="block text-xs font-semibold text-artisan-brown mb-1.5">
                        Alasan Perubahan Komposisi (Opsional)
                    </label>
                    <input
                        id="mix-change-notes"
                        v-model="changeNotes.text"
                        type="text"
                        placeholder="Contoh: Pelanggan minta tukar keju jadi cokelat"
                        class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                    />
                </div>
            </div>

            <div class="px-5 py-4 border-t border-artisan-border bg-artisan-cream flex justify-end gap-3">
                <button
                    type="button"
                    @click="emit('close')"
                    class="min-h-11 px-4 py-2 text-xs font-semibold text-artisan-muted hover:text-artisan-brown"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="handleSubmit"
                    :disabled="!isExactMatch"
                    class="min-h-11 px-5 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-50"
                >
                    <Save class="w-4 h-4" aria-hidden="true" />
                    <span>{{ confirmLabel || 'Tambahkan ke Pesanan' }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
