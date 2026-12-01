<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

const props = defineProps({
    members: Object,
    search: String,
});

// Kata kunci pencarian
const keyword = ref(props.search ?? '');

// Hasil pencarian AJAX
const hasilCari = ref(null);
const sedangMencari = ref(false);
const pesanError = ref('');

// Timer debounce dan pembatalan request
let timer = null;
let permintaan = null;

// Data anggota yang ditampilkan
const daftarAnggota = computed(() => {
    return hasilCari.value ?? props.members.data;
});

// Fungsi pencarian AJAX
async function ambilHasil() {

    // Batalkan request sebelumnya
    if (permintaan) {
        permintaan.abort();
    }

    const controller = new AbortController();
    permintaan = controller;

    sedangMencari.value = true;
    pesanError.value = '';

    try {
        const response = await axios.get('/members/search', {
            params: {
                q: keyword.value.trim()
            },
            signal: controller.signal
        });

        // Pastikan request masih merupakan request terbaru
        if (permintaan === controller) {
            hasilCari.value = response.data;
        }

    } catch (error) {

        if (error.name !== 'CanceledError' && error.code !== 'ERR_CANCELED') {
            pesanError.value = 'Gagal mengambil data anggota.';
        }

    } finally {

        if (permintaan === controller) {
            sedangMencari.value = false;
            permintaan = null;
        }
    }
}

// Watch untuk pencarian otomatis
watch(keyword, (nilai) => {

    clearTimeout(timer);

    // Batalkan request sebelumnya
    if (permintaan) {
        permintaan.abort();
        permintaan = null;
    }

    pesanError.value = '';
    sedangMencari.value = false;

    // Jika pencarian kosong, tampilkan daftar bawaan
    if (nilai.trim() === '') {
        hasilCari.value = null;
        return;
    }

    // Debounce 400 milidetik
    timer = setTimeout(() => {
        ambilHasil();
    }, 400);

});

// Fungsi menghapus anggota
function hapus(id) {

    if (!confirm('Apakah Anda yakin ingin menghapus anggota ini?')) {
        return;
    }

    router.delete(route('members.destroy', id), {
        preserveScroll: true,

        onSuccess: () => {
            if (keyword.value.trim() !== '') {
                ambilHasil();
            }
        },
    });
}

// Membersihkan timer dan request
onBeforeUnmount(() => {

    clearTimeout(timer);

    if (permintaan) {
        permintaan.abort();
    }

});
</script>

<template>
    <AuthenticatedLayout>

        <div class="p-4">

            <!-- Judul halaman -->
            <h1 class="text-xl font-bold mb-4">
                Data Anggota
            </h1>

            <!-- Pesan berhasil -->
            <div
                v-if="$page.props.flash?.success"
                class="my-3 rounded bg-green-100 p-3 text-green-700"
            >
                {{ $page.props.flash.success }}
            </div>

            <!-- Tombol tambah dan pencarian -->
            <div class="my-4 flex flex-wrap items-center gap-3">

                <Link
                    href="/members/create"
                    class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    + Tambah Anggota
                </Link>

                <input
                    v-model="keyword"
                    type="text"
                    placeholder="Ketik nama atau NIS/NIM..."
                    class="rounded border px-3 py-2"
                >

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
                class="my-3 text-red-600"
            >
                {{ pesanError }}
            </div>

            <!-- Tabel anggota -->
            <div class="overflow-x-auto">

                <table class="w-full border-collapse border">

                    <thead class="bg-gray-100">

                        <tr>
                            <th class="border px-3 py-2">Foto</th>
                            <th class="border px-3 py-2">NIS/NIM</th>
                            <th class="border px-3 py-2">Nama</th>
                            <th class="border px-3 py-2">No. HP</th>
                            <th class="border px-3 py-2">Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        <tr
                            v-for="member in daftarAnggota"
                            :key="member.id"
                            class="hover:bg-gray-50"
                        >

                            <!-- Foto -->
                            <td class="border px-3 py-2 text-center">

                                <img
                                    v-if="member.foto"
                                    :src="`/storage/${member.foto}`"
                                    alt="Foto anggota"
                                    class="mx-auto h-16 w-16 rounded object-cover"
                                >

                                <span v-else>
                                    -
                                </span>

                            </td>

                            <!-- NIS/NIM -->
                            <td class="border px-3 py-2">
                                {{ member.nis_nim }}
                            </td>

                            <!-- Nama -->
                            <td class="border px-3 py-2">
                                {{ member.nama }}
                            </td>

                            <!-- Nomor HP -->
                            <td class="border px-3 py-2">
                                {{ member.no_hp || '-' }}
                            </td>

                            <!-- Aksi -->
                            <td class="border px-3 py-2">

                                <div class="flex flex-wrap gap-2">

                                    <Link
                                        :href="`/members/${member.id}`"
                                        class="rounded bg-green-600 px-3 py-1 text-white"
                                    >
                                        Detail
                                    </Link>

                                    <Link
                                        :href="`/members/${member.id}/edit`"
                                        class="rounded bg-yellow-500 px-3 py-1 text-white"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        @click="hapus(member.id)"
                                        class="rounded bg-red-600 px-3 py-1 text-white"
                                    >
                                        Hapus
                                    </button>

                                </div>

                            </td>

                        </tr>

                        <!-- Jika tidak ada data -->
                        <tr v-if="daftarAnggota.length === 0">

                            <td
                                colspan="5"
                                class="border px-3 py-4 text-center text-gray-500"
                            >
                                {{
                                    keyword.trim() !== ''
                                    ? 'Tidak ada anggota yang ditemukan.'
                                    : 'Belum ada data anggota.'
                                }}
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->
            <div
                v-if="hasilCari === null"
                class="mt-4 flex flex-wrap gap-2"
            >

                <template
                    v-for="(link, index) in members.links"
                    :key="index"
                >

                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded border px-3 py-2 hover:bg-gray-100"
                        :class="{
                            'bg-blue-600 text-white': link.active
                        }"
                        preserve-scroll
                    />

                    <span
                        v-else
                        v-html="link.label"
                        class="rounded border px-3 py-2 text-gray-400"
                    />

                </template>

            </div>

        </div>

    </AuthenticatedLayout>
</template>
