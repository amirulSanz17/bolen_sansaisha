<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Moon, Sun } from 'lucide-vue-next';

withDefaults(defineProps<{
    compact?: boolean;
}>(), {
    compact: false,
});

const isDark = ref(false);

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
});

const toggleTheme = (): void => {
    isDark.value = !isDark.value;
    document.documentElement.classList.toggle('dark', isDark.value);
    localStorage.setItem('bolen-sansaisha-theme', isDark.value ? 'dark' : 'light');
};
</script>

<template>
    <button
        type="button"
        @click="toggleTheme"
        :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
        :aria-pressed="isDark"
        class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-md border border-artisan-border bg-white px-3 text-xs font-semibold text-artisan-brown transition-colors hover:bg-artisan-cream active:bg-artisan-surface-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover motion-reduce:transition-none"
    >
        <Sun v-if="isDark" class="h-4 w-4 shrink-0" aria-hidden="true" />
        <Moon v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
        <span v-if="!compact">{{ isDark ? 'Mode terang' : 'Mode gelap' }}</span>
    </button>
</template>
