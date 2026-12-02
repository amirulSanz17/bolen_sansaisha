<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import { X, Save, AlertCircle } from 'lucide-vue-next';
import type { Customer } from '@/types';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
    created: [customer: Customer];
}>();

const name = ref('');
const phone = ref('');
const address = ref('');
const notes = ref('');
const saving = ref(false);
const errorMessage = ref<string | null>(null);

const resetForm = () => {
    name.value = '';
    phone.value = '';
    address.value = '';
    notes.value = '';
    errorMessage.value = null;
};

const submit = async () => {
    saving.value = true;
    errorMessage.value = null;

    try {
        const res = await axios.post('/customers', {
            name: name.value,
            phone: phone.value || null,
            address: address.value || null,
            notes: notes.value || null,
        });
        emit('created', res.data.customer);
        resetForm();
        emit('close');
    } catch (err: any) {
        errorMessage.value =
            err?.response?.data?.errors?.name?.[0] ||
            err?.response?.data?.message ||
            'Gagal menyimpan data pelanggan.';
    } finally {
        saving.value = false;
    }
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
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
        role="dialog"
        aria-modal="true"
        aria-labelledby="quick-cust-title"
        @click.self="emit('close')"
    >
        <div class="bg-white border border-artisan-border rounded-xl w-full max-w-md shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-artisan-border bg-artisan-cream flex items-center justify-between">
                <h2 id="quick-cust-title" class="font-serif text-lg font-bold text-artisan-brown">Tambah Pelanggan Cepat</h2>
                <button
                    type="button"
                    @click="emit('close')"
                    class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-md text-artisan-muted hover:text-artisan-brown"
                    aria-label="Tutup form pelanggan"
                >
                    <X class="w-5 h-5" aria-hidden="true" />
                </button>
            </div>

            <form @submit.prevent="submit" class="p-5 space-y-4">
                <div
                    v-if="errorMessage"
                    role="alert"
                    class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 text-xs flex items-start gap-2"
                >
                    <AlertCircle class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                    <span>{{ errorMessage }}</span>
                </div>

                <div>
                    <label for="qc-name" class="block text-xs font-semibold text-artisan-brown mb-1.5">Nama Pelanggan *</label>
                    <input
                        id="qc-name"
                        v-model="name"
                        type="text"
                        required
                        placeholder="Nama lengkap pelanggan"
                        class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                    />
                </div>

                <div>
                    <label for="qc-phone" class="block text-xs font-semibold text-artisan-brown mb-1.5">Nomor HP / WhatsApp</label>
                    <input
                        id="qc-phone"
                        v-model="phone"
                        type="text"
                        placeholder="08xxxxxxxxxx"
                        class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                    />
                </div>

                <div>
                    <label for="qc-addr" class="block text-xs font-semibold text-artisan-brown mb-1.5">Alamat (Opsional)</label>
                    <textarea
                        id="qc-addr"
                        v-model="address"
                        rows="2"
                        placeholder="Alamat pengiriman utama"
                        class="w-full px-3.5 py-2.5 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg focus:bg-white"
                    ></textarea>
                </div>

                <div class="pt-3 border-t border-artisan-border flex justify-end gap-3">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="min-h-11 px-4 py-2 text-xs font-semibold text-artisan-muted"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="min-h-11 px-5 py-2.5 rounded-lg bg-artisan-primary hover:bg-artisan-primary-hover text-white text-xs font-bold inline-flex items-center gap-2 disabled:opacity-60"
                    >
                        <Save class="w-4 h-4" aria-hidden="true" />
                        <span>{{ saving ? 'Menyimpan...' : 'Simpan Pelanggan' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
