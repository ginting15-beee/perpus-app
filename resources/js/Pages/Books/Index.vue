
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

// Data dari BookController
const props = defineProps({
    books: Object,
    search: {
        type: String,
        default: ''
    }
});

// Mengambil data halaman dan flash message
const page = usePage();

// Keyword pencarian
const keyword = ref(props.search || '');

// Status pencarian
const sedangMencari = ref(false);

// Pesan error
const pesanError = ref('');

// Hasil pencarian AJAX
const hasilCari = ref(null);

// Timer untuk menghindari request terlalu sering
let timerPencarian = null;

// Daftar buku yang ditampilkan
const daftarBuku = computed(() => {
    if (hasilCari.value !== null) {
        return hasilCari.value;
    }

    return props.books.data || [];
});

// Pencarian otomatis menggunakan AJAX
watch(keyword, (nilaiBaru) => {
    clearTimeout(timerPencarian);

    pesanError.value = '';

    if (!nilaiBaru.trim()) {
        hasilCari.value = null;
        sedangMencari.value = false;
        return;
    }

    timerPencarian = setTimeout(async () => {
        sedangMencari.value = true;

        try {
            const response = await axios.get('/books/search', {
                params: {
                    keyword: nilaiBaru
                }
            });

            hasilCari.value = response.data.books || response.data;

        } catch (error) {
            pesanError.value =
                error.response?.data?.message ||
                'Terjadi kesalahan saat mencari buku.';

            hasilCari.value = [];

        } finally {
            sedangMencari.value = false;
        }
    }, 400);
});

// Menghapus timer ketika halaman ditinggalkan
onBeforeUnmount(() => {
    clearTimeout(timerPencarian);
});

// Fungsi menghapus buku
function hapus(id) {
    if (!confirm('Apakah kamu yakin ingin menghapus buku ini?')) {
        return;
    }

    router.delete(`/books/${id}`, {
        preserveScroll: true,

        onSuccess: () => {
            hasilCari.value = null;
            pesanError.value = '';
        },

        onError: () => {
            pesanError.value = 'Gagal menghapus buku.';
        }
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <!-- Judul halaman -->
            <h1 class="text-xl font-bold mb-4">
                Data Buku
            </h1>

            <!-- Flash message -->
            <div
                v-if="page.props.flash?.success"
                class="my-2 rounded bg-green-100 p-3 text-green-700"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Tombol tambah dan pencarian -->
            <div class="my-3 flex flex-wrap items-center gap-3">

                <!-- Tambah buku -->
                <Link
                    href="/books/create"
                    class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    + Tambah Buku
                </Link>

                <!-- Input pencarian -->
                <input
                    v-model="keyword"
                    type="text"
                    placeholder="Ketik judul atau pengarang..."
                    class="rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none"
                >

                <!-- Indikator pencarian -->
                <span
                    v-if="sedangMencari"
                    class="text-gray-500"
                >
                    Mencari...
                </span>

            </div>

            <!-- Pesan error -->
            <div
                v-if="pesanError"
                class="my-2 rounded bg-red-100 p-3 text-red-600"
            >
                {{ pesanError }}
            </div>

            <!-- Tabel buku -->
            <div class="overflow-x-auto">

                <table class="w-full border-collapse">

                    <thead class="bg-gray-100">
                        <tr>
                            <th class="border px-3 py-2">Kode</th>
                            <th class="border px-3 py-2">Judul</th>
                            <th class="border px-3 py-2">Pengarang</th>
                            <th class="border px-3 py-2">Stok</th>
                            <th class="border px-3 py-2">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <!-- Daftar buku -->
                        <tr
                            v-for="book in daftarBuku"
                            :key="book.id"
                            class="hover:bg-gray-50"
                        >

                            <td class="border px-3 py-2">
                                {{ book.kode_buku }}
                            </td>

                            <td class="border px-3 py-2">
                                {{ book.judul }}
                            </td>

                            <td class="border px-3 py-2">
                                {{ book.pengarang }}
                            </td>

                            <td class="border px-3 py-2 text-center">
                                {{ book.stok }}
                            </td>

                            <td class="border px-3 py-2 whitespace-nowrap">

                                <!-- Edit -->
                                <Link
                                    :href="`/books/${book.id}/edit`"
                                    class="mr-3 text-blue-600 hover:underline"
                                >
                                    Edit
                                </Link>

                                <!-- Hapus -->
                                <button
                                    @click="hapus(book.id)"
                                    class="text-red-600 hover:underline"
                                >
                                    Hapus
                                </button>

                            </td>

                        </tr>

                        <!-- Jika data kosong -->
                        <tr v-if="daftarBuku.length === 0">
                            <td
                                colspan="5"
                                class="border px-3 py-4 text-center text-gray-500"
                            >
                                Tidak ada data buku yang ditemukan.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->
            <div
                v-if="hasilCari === null && books.links"
                class="mt-4 flex flex-wrap gap-2"
            >

                <template
                    v-for="(link, index) in books.links"
                    :key="index"
                >

                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded border px-3 py-2 text-sm hover:bg-gray-100"
                        :class="{
                            'bg-blue-600 text-white': link.active
                        }"
                        preserve-scroll
                    />

                    <span
                        v-else
                        v-html="link.label"
                        class="rounded border px-3 py-2 text-sm text-gray-400"
                    />

                </template>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
