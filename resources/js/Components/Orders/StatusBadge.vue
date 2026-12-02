<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    kind: 'order' | 'payment' | 'delivery' | 'type';
    value: string;
}>();

const config = computed(() => {
    if (props.kind === 'type') {
        return props.value === 'pos'
            ? { label: 'POS Langsung', classes: 'bg-artisan-surface-soft text-artisan-brown border-artisan-border' }
            : { label: 'Pre-Order (PO)', classes: 'bg-sky-50 text-sky-900 border-sky-200' };
    }

    if (props.kind === 'payment') {
        const map: Record<string, { label: string; classes: string }> = {
            belum_dibayar: { label: 'Belum Dibayar', classes: 'bg-rose-50 text-rose-900 border-rose-200' },
            dp_sebagian: { label: 'DP / Sebagian', classes: 'bg-amber-50 text-amber-950 border-amber-300' },
            lunas: { label: 'Lunas', classes: 'bg-emerald-50 text-emerald-900 border-emerald-200' },
            refund: { label: 'Refund', classes: 'bg-stone-100 text-stone-800 border-stone-300' },
        };
        return map[props.value] ?? { label: props.value, classes: 'bg-stone-100 text-stone-800 border-stone-300' };
    }

    if (props.kind === 'delivery') {
        const map: Record<string, { label: string; classes: string }> = {
            menunggu: { label: 'Menunggu Penyerahan', classes: 'bg-stone-100 text-stone-800 border-stone-300' },
            siap: { label: 'Siap Diserahkan', classes: 'bg-amber-50 text-amber-950 border-amber-300' },
            selesai: { label: 'Sudah Diserahkan', classes: 'bg-emerald-50 text-emerald-900 border-emerald-200' },
        };
        return map[props.value] ?? { label: props.value, classes: 'bg-stone-100 text-stone-800 border-stone-300' };
    }

    const orderMap: Record<string, { label: string; classes: string }> = {
        pending: { label: 'Pending', classes: 'bg-stone-100 text-stone-800 border-stone-300' },
        dikonfirmasi: { label: 'Dikonfirmasi', classes: 'bg-sky-50 text-sky-900 border-sky-200' },
        diproses: { label: 'Diproses', classes: 'bg-amber-50 text-amber-950 border-amber-300' },
        siap: { label: 'Siap Diambil/Kirim', classes: 'bg-indigo-50 text-indigo-900 border-indigo-200' },
        diserahkan: { label: 'Diserahkan', classes: 'bg-teal-50 text-teal-900 border-teal-200' },
        selesai: { label: 'Selesai', classes: 'bg-emerald-50 text-emerald-900 border-emerald-200' },
        dibatalkan: { label: 'Dibatalkan', classes: 'bg-rose-50 text-rose-900 border-rose-200' },
    };

    return orderMap[props.value] ?? { label: props.value, classes: 'bg-stone-100 text-stone-800 border-stone-300' };
});
</script>

<template>
    <span :class="['inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold border whitespace-nowrap', config.classes]">
        {{ config.label }}
    </span>
</template>
