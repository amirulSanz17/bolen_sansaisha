<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { 
    Users, 
    UserPlus, 
    Search, 
    Edit3, 
    Trash2, 
    ShieldCheck, 
    UserCheck,
    AlertCircle
} from 'lucide-vue-next';

interface UserItem {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'staff';
    is_active: boolean;
    created_at?: string;
}

const props = defineProps<{
    users: {
        data: UserItem[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    filters: {
        search?: string;
        role?: string;
    };
}>();

const search = ref(props.filters.search || '');
const role = ref(props.filters.role || '');

let searchTimeout: ReturnType<typeof setTimeout>;

const applyFilters = () => {
    router.get(
        '/owner/users',
        {
            search: search.value || undefined,
            role: role.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
});

watch(role, applyFilters);

const confirmDelete = (user: UserItem) => {
    if (confirm(`Apakah Anda yakin ingin menghapus akun ${user.name}? Tindakan ini tidak dapat dibatalkan.`)) {
        router.delete(`/owner/users/${user.id}`);
    }
};
</script>

<template>
    <AppLayout>
        <Head title="Manajemen Pengguna - Bolen Sansaisha" />

        <div class="space-y-6">
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-serif text-2xl font-bold text-artisan-brown">Manajemen Staf & Pengguna</h2>
                    <p class="text-xs text-artisan-muted mt-0.5">Kelola akun pemilik dan staf operasional yang dapat mengakses sistem.</p>
                </div>

                <Link
                    href="/owner/users/create"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-artisan-accent hover:bg-artisan-accent-hover text-white text-xs font-bold transition-colors shadow-xs"
                >
                    <UserPlus class="w-4 h-4" />
                    <span>Tambah Pengguna Baru</span>
                </Link>
            </div>

            <!-- Filters Bar -->
            <div class="bg-white border border-artisan-border rounded-xl p-4 shadow-sm flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-artisan-muted">
                        <Search class="w-4 h-4" />
                    </div>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari berdasarkan nama atau email..."
                        class="w-full pl-9 pr-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text placeholder-artisan-muted/60 focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent"
                    />
                </div>

                <div class="w-full sm:w-48">
                    <select
                        v-model="role"
                        class="w-full px-3 py-2 text-xs bg-artisan-cream/50 border border-artisan-border rounded-lg text-artisan-text focus:bg-white focus:outline-none focus:ring-2 focus:ring-artisan-accent"
                    >
                        <option value="">Semua Peran</option>
                        <option value="owner">Pemilik (Owner)</option>
                        <option value="staff">Staf Operasional</option>
                    </select>
                </div>
            </div>

            <!-- Users Table -->
            <div class="bg-white border border-artisan-border rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-artisan-cream border-b border-artisan-border text-artisan-brown font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-5 py-3.5">Nama & Email</th>
                                <th class="px-5 py-3.5">Peran (Role)</th>
                                <th class="px-5 py-3.5">Status Akun</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-artisan-border">
                            <tr v-for="item in users.data" :key="item.id" class="hover:bg-artisan-cream/60 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-artisan-brown">{{ item.name }}</div>
                                    <div class="text-artisan-muted mt-0.5">{{ item.email }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <span 
                                        v-if="item.role === 'owner'" 
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-[11px] font-bold bg-artisan-surface-soft text-artisan-accent border border-artisan-border"
                                    >
                                        <ShieldCheck class="w-3.5 h-3.5" />
                                        Pemilik (Owner)
                                    </span>
                                    <span 
                                        v-else 
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200"
                                    >
                                        <UserCheck class="w-3.5 h-3.5" />
                                        Staf Operasional
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span 
                                        v-if="item.is_active" 
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                    <span 
                                        v-else 
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Dinonaktifkan
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right space-x-2">
                                    <Link
                                        :href="`/owner/users/${item.id}/edit`"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded border border-artisan-border text-artisan-brown hover:bg-artisan-cream font-semibold text-xs transition-colors"
                                    >
                                        <Edit3 class="w-3.5 h-3.5" />
                                        <span>Ubah</span>
                                    </Link>
                                    <button
                                        v-if="item.id !== $page.props.auth.user?.id"
                                        type="button"
                                        @click="confirmDelete(item)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 font-semibold text-xs transition-colors cursor-pointer"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr v-if="users.data.length === 0">
                                <td colspan="4" class="px-5 py-10 text-center text-artisan-muted">
                                    <Users class="w-8 h-8 mx-auto text-artisan-muted/40 mb-2" />
                                    <p class="font-semibold text-xs">Tidak ada data pengguna yang sesuai.</p>
                                    <p class="text-[11px] mt-0.5">Coba ubah kata kunci pencarian atau filter peran.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Simple Pagination -->
                <div v-if="users.links.length > 3" class="px-5 py-3 border-t border-artisan-border bg-artisan-cream flex items-center justify-between">
                    <span class="text-xs text-artisan-muted">Total: {{ users.total }} pengguna terdaftar</span>
                    <div class="flex gap-1">
                        <Link
                            v-for="(link, i) in users.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1 rounded text-xs font-semibold transition-colors',
                                link.active ? 'bg-artisan-accent text-white' : 'text-artisan-muted hover:bg-white',
                                !link.url ? 'opacity-40 pointer-events-none' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
