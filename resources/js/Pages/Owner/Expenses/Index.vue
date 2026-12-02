<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Save } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiahExact } from '@/utils/currency';
import type { ExpenseCategory, ExpenseRecord } from '@/types';

interface ExpensePageProps {
    expenses: {
        data: ExpenseRecord[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        current_page: number;
        last_page: number;
    };
    categories: ExpenseCategory[];
    activeCategories: Array<Pick<ExpenseCategory, 'id' | 'name'>>;
    filters: {
        search: string;
        from_date: string;
        to_date: string;
        category_id: number | null;
    };
    today: string;
    totalFilteredExpenses: string | number;
}

const props = defineProps<ExpensePageProps>();
const editingExpense = ref<ExpenseRecord | null>(null);
const editingCategory = ref<ExpenseCategory | null>(null);

const expenseForm = useForm({
    expense_category_id: props.activeCategories[0]?.id ?? null as number | null,
    amount: 0,
    description: '',
    expense_date: props.today,
    notes: '',
});

const categoryForm = useForm({
    name: '',
    is_active: true,
    sort_order: props.categories.length + 1,
});

const filterForm = useForm({
    search: props.filters.search,
    from_date: props.filters.from_date,
    to_date: props.filters.to_date,
    category_id: props.filters.category_id,
});

function resetExpenseForm(): void {
    editingExpense.value = null;
    expenseForm.reset();
    expenseForm.clearErrors();
    expenseForm.expense_category_id = props.activeCategories[0]?.id ?? null;
    expenseForm.amount = 0;
    expenseForm.description = '';
    expenseForm.expense_date = props.today;
    expenseForm.notes = '';
}

function editExpense(expense: ExpenseRecord): void {
    editingExpense.value = expense;
    expenseForm.clearErrors();
    expenseForm.expense_category_id = expense.expense_category_id;
    expenseForm.amount = Number(expense.amount);
    expenseForm.description = expense.description;
    expenseForm.expense_date = expense.expense_date;
    expenseForm.notes = expense.notes ?? '';
}

function submitExpense(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => resetExpenseForm(),
    };

    if (editingExpense.value) {
        expenseForm.put(`/owner/expenses/${editingExpense.value.id}`, options);
        return;
    }

    expenseForm.post('/owner/expenses', options);
}

function resetCategoryForm(): void {
    editingCategory.value = null;
    categoryForm.reset();
    categoryForm.clearErrors();
    categoryForm.name = '';
    categoryForm.is_active = true;
    categoryForm.sort_order = props.categories.length + 1;
}

function editCategory(category: ExpenseCategory): void {
    editingCategory.value = category;
    categoryForm.clearErrors();
    categoryForm.name = category.name;
    categoryForm.is_active = category.is_active;
    categoryForm.sort_order = category.sort_order;
}

function submitCategory(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => resetCategoryForm(),
    };

    if (editingCategory.value) {
        categoryForm.put(`/owner/expense-categories/${editingCategory.value.id}`, options);
        return;
    }

    categoryForm.post('/owner/expense-categories', options);
}

function applyFilters(): void {
    filterForm.get('/owner/expenses', {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function paginationLabel(label: string): string {
    return label.replace('&laquo; Previous', 'Sebelumnya').replace('Next &raquo;', 'Berikutnya');
}
</script>

<template>
    <AppLayout>
        <Head title="Pengeluaran Operasional - Bolen Sansaisha" />

        <div class="space-y-6">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-serif text-2xl font-bold text-artisan-brown">Pengeluaran Operasional</h1>
                    <p class="mt-1 text-sm text-artisan-muted">
                        Catat biaya usaha dan koreksi riwayatnya tanpa menghapus jejak perubahan.
                    </p>
                </div>
                <Link
                    href="/owner/reports"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-artisan-border bg-white px-4 py-2 text-sm font-semibold text-artisan-brown transition-colors hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                >
                    Lihat laporan
                </Link>
            </header>

            <section class="grid gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(18rem,0.7fr)]">
                <form
                    class="space-y-4 rounded-lg border border-artisan-border bg-white p-5"
                    @submit.prevent="submitExpense"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-serif text-lg font-bold text-artisan-brown">
                                {{ editingExpense ? 'Koreksi pengeluaran' : 'Catat pengeluaran' }}
                            </h2>
                            <p class="mt-1 text-sm text-artisan-muted">
                                Catatan perubahan tersimpan di riwayat aktivitas.
                            </p>
                        </div>
                        <button
                            v-if="editingExpense"
                            type="button"
                            class="min-h-11 rounded-md px-3 text-sm font-semibold text-artisan-primary-hover hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            @click="resetExpenseForm"
                        >
                            Batal
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="expense-category" class="text-sm font-semibold text-artisan-brown">Kategori</label>
                            <select
                                id="expense-category"
                                v-model="expenseForm.expense_category_id"
                                required
                                class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            >
                                <option :value="null" disabled>Pilih kategori</option>
                                <option v-for="category in activeCategories" :key="category.id" :value="category.id">
                                    {{ category.name }}
                                </option>
                            </select>
                            <p v-if="expenseForm.errors.expense_category_id" class="text-sm text-rose-800" role="alert">
                                {{ expenseForm.errors.expense_category_id }}
                            </p>
                            <p v-if="activeCategories.length === 0" class="text-sm text-amber-900">
                                Aktifkan atau tambahkan kategori sebelum mencatat pengeluaran.
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="expense-amount" class="text-sm font-semibold text-artisan-brown">Nominal (Rp)</label>
                            <input
                                id="expense-amount"
                                v-model.number="expenseForm.amount"
                                type="number"
                                min="0.01"
                                step="0.01"
                                required
                                class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                aria-describedby="expense-amount-error"
                            />
                            <p id="expense-amount-error" v-if="expenseForm.errors.amount" class="text-sm text-rose-800" role="alert">
                                {{ expenseForm.errors.amount }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="expense-date" class="text-sm font-semibold text-artisan-brown">Tanggal</label>
                            <input
                                id="expense-date"
                                v-model="expenseForm.expense_date"
                                type="date"
                                required
                                class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            />
                            <p v-if="expenseForm.errors.expense_date" class="text-sm text-rose-800" role="alert">
                                {{ expenseForm.errors.expense_date }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="expense-description" class="text-sm font-semibold text-artisan-brown">Keterangan</label>
                            <input
                                id="expense-description"
                                v-model="expenseForm.description"
                                type="text"
                                maxlength="255"
                                required
                                placeholder="Contoh: pembelian bahan untuk produksi"
                                class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text placeholder:text-artisan-muted-contrast focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            />
                            <p v-if="expenseForm.errors.description" class="text-sm text-rose-800" role="alert">
                                {{ expenseForm.errors.description }}
                            </p>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="expense-notes" class="text-sm font-semibold text-artisan-brown">Catatan tambahan</label>
                            <textarea
                                id="expense-notes"
                                v-model="expenseForm.notes"
                                rows="2"
                                maxlength="2000"
                                class="w-full rounded-md border border-artisan-border-warm bg-white px-3 py-2 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            ></textarea>
                            <p v-if="expenseForm.errors.notes" class="text-sm text-rose-800" role="alert">
                                {{ expenseForm.errors.notes }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="expenseForm.processing || activeCategories.length === 0"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-artisan-primary px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-artisan-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-brown disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <Save class="h-4 w-4" aria-hidden="true" />
                        {{ expenseForm.processing ? 'Menyimpan...' : editingExpense ? 'Simpan koreksi' : 'Simpan pengeluaran' }}
                    </button>
                </form>

                <section class="space-y-4 rounded-lg border border-artisan-border bg-white p-5" aria-labelledby="categories-heading">
                    <div>
                        <h2 id="categories-heading" class="font-serif text-lg font-bold text-artisan-brown">Kategori biaya</h2>
                        <p class="mt-1 text-sm text-artisan-muted">Kategori yang dipakai tetap tersimpan di riwayat saat dinonaktifkan.</p>
                    </div>

                    <form class="space-y-3" @submit.prevent="submitCategory">
                        <div class="space-y-1.5">
                            <label for="category-name" class="text-sm font-semibold text-artisan-brown">Nama kategori</label>
                            <input
                                id="category-name"
                                v-model="categoryForm.name"
                                type="text"
                                maxlength="100"
                                required
                                class="min-h-11 w-full rounded-md border border-artisan-border-warm bg-white px-3 text-sm text-artisan-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            />
                            <p v-if="categoryForm.errors.name" class="text-sm text-rose-800" role="alert">
                                {{ categoryForm.errors.name }}
                            </p>
                        </div>

                        <label class="flex min-h-11 items-center gap-3 text-sm text-artisan-brown">
                            <input
                                v-model="categoryForm.is_active"
                                type="checkbox"
                                class="h-5 w-5 rounded border-artisan-border-strong accent-artisan-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                            />
                            Kategori aktif untuk transaksi baru
                        </label>

                        <div class="flex flex-wrap gap-2">
                            <button
                                type="submit"
                                :disabled="categoryForm.processing"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-artisan-primary px-4 py-2 text-sm font-bold text-artisan-primary-hover transition-colors hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <Plus v-if="!editingCategory" class="h-4 w-4" aria-hidden="true" />
                                <Save v-else class="h-4 w-4" aria-hidden="true" />
                                {{ editingCategory ? 'Simpan kategori' : 'Tambah kategori' }}
                            </button>
                            <button
                                v-if="editingCategory"
                                type="button"
                                class="min-h-11 rounded-md px-3 text-sm font-semibold text-artisan-brown hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                @click="resetCategoryForm"
                            >
                                Batal
                            </button>
                        </div>
                    </form>

                    <ul v-if="categories.length" class="divide-y divide-artisan-border">
                        <li v-for="category in categories" :key="category.id" class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-artisan-brown">{{ category.name }}</p>
                                <p class="text-xs text-artisan-muted-contrast">{{ category.is_active ? 'Aktif' : 'Nonaktif' }}</p>
                            </div>
                            <button
                                type="button"
                                :aria-label="`Ubah kategori ${category.name}`"
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-artisan-brown hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                @click="editCategory(category)"
                            >
                                <Pencil class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </li>
                    </ul>
                    <p v-else class="rounded-md bg-artisan-cream p-3 text-sm text-artisan-brown">
                        Belum ada kategori. Tambahkan kategori agar pengeluaran dapat dicatat.
                    </p>
                </section>
            </section>

            <section class="space-y-4 rounded-lg border border-artisan-border bg-white p-5" aria-labelledby="expense-history-heading">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="expense-history-heading" class="font-serif text-lg font-bold text-artisan-brown">Riwayat pengeluaran</h2>
                        <p class="mt-1 text-sm text-artisan-muted">Total sesuai filter: {{ formatRupiahExact(totalFilteredExpenses) }}</p>
                    </div>
                </div>

                <form class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,1fr)_repeat(3,minmax(9rem,0.7fr))_auto]" @submit.prevent="applyFilters">
                    <div class="space-y-1">
                        <label for="expense-search" class="text-xs font-semibold text-artisan-brown">Cari keterangan</label>
                        <input
                            id="expense-search"
                            v-model="filterForm.search"
                            type="search"
                            class="min-h-11 w-full rounded-md border border-artisan-border-warm px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                        />
                    </div>
                    <div class="space-y-1">
                        <label for="expense-from" class="text-xs font-semibold text-artisan-brown">Dari tanggal</label>
                        <input id="expense-from" v-model="filterForm.from_date" type="date" class="min-h-11 w-full rounded-md border border-artisan-border-warm px-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover" />
                    </div>
                    <div class="space-y-1">
                        <label for="expense-to" class="text-xs font-semibold text-artisan-brown">Sampai tanggal</label>
                        <input id="expense-to" v-model="filterForm.to_date" type="date" class="min-h-11 w-full rounded-md border border-artisan-border-warm px-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover" />
                    </div>
                    <div class="space-y-1">
                        <label for="expense-filter-category" class="text-xs font-semibold text-artisan-brown">Kategori</label>
                        <select id="expense-filter-category" v-model="filterForm.category_id" class="min-h-11 w-full rounded-md border border-artisan-border-warm px-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover">
                            <option :value="null">Semua kategori</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                    </div>
                    <button
                        type="submit"
                        :disabled="filterForm.processing"
                        class="min-h-11 self-end rounded-md bg-artisan-brown px-4 py-2 text-sm font-bold text-white hover:bg-artisan-brown-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ filterForm.processing ? 'Memuat...' : 'Terapkan' }}
                    </button>
                </form>

                <div v-if="expenses.data.length" class="overflow-x-auto">
                    <table class="w-full min-w-[42rem] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-artisan-border-warm text-xs text-artisan-brown">
                                <th scope="col" class="px-3 py-3 font-bold">Tanggal</th>
                                <th scope="col" class="px-3 py-3 font-bold">Kategori</th>
                                <th scope="col" class="px-3 py-3 font-bold">Keterangan</th>
                                <th scope="col" class="px-3 py-3 text-right font-bold">Nominal</th>
                                <th scope="col" class="px-3 py-3 text-right font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-artisan-border">
                            <tr v-for="expense in expenses.data" :key="expense.id" class="align-top">
                                <td class="whitespace-nowrap px-3 py-3 text-artisan-text">{{ expense.expense_date }}</td>
                                <td class="px-3 py-3 text-artisan-text">{{ expense.category?.name }}</td>
                                <td class="max-w-sm px-3 py-3">
                                    <p class="font-semibold text-artisan-text">{{ expense.description }}</p>
                                    <p v-if="expense.notes" class="mt-1 break-words text-xs text-artisan-muted-contrast">{{ expense.notes }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-artisan-brown">
                                    {{ formatRupiahExact(expense.amount) }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button
                                        type="button"
                                        :aria-label="`Koreksi pengeluaran ${expense.description}`"
                                        class="inline-flex min-h-11 items-center justify-center gap-1 rounded-md px-3 text-xs font-semibold text-artisan-primary-hover hover:bg-artisan-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                        @click="editExpense(expense)"
                                    >
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                        Koreksi
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <nav v-if="expenses.last_page > 1" class="mt-4 flex flex-wrap gap-2" aria-label="Halaman pengeluaran">
                        <template v-for="(link, index) in expenses.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :aria-current="link.active ? 'page' : undefined"
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-artisan-primary-hover"
                                :class="link.active ? 'border-artisan-primary bg-artisan-primary text-white' : 'border-artisan-border-warm text-artisan-brown hover:bg-artisan-cream'"
                            >
                                {{ paginationLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-artisan-border px-3 text-sm text-artisan-muted-contrast"
                            >
                                {{ paginationLabel(link.label) }}
                            </span>
                        </template>
                    </nav>
                </div>
                <p v-else class="rounded-md bg-artisan-cream p-4 text-sm text-artisan-brown">
                    Tidak ada pengeluaran yang cocok dengan filter. Ubah rentang tanggal atau catat pengeluaran baru.
                </p>
            </section>
        </div>
    </AppLayout>
</template>
