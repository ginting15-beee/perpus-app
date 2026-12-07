
<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router } from '@inertiajs/vue3';

// Data peminjaman dari LoanController@index
const props = defineProps({
    loans: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
        }),
    },
});

// Status proses pengembalian
const memproses = ref(false);

// Format angka menjadi Rupiah
function formatRupiah(angka) {
    return 'Rp' + Number(angka || 0).toLocaleString('id-ID');
}

// Proses pengembalian buku
function kembalikan(loan) {
    if (memproses.value) {
        return;
    }

    const judulBuku = loan.book?.judul || 'buku ini';

    if (!confirm('Proses pengembalian buku "' + judulBuku + '"?')) {
        return;
    }

    router.patch(route('loans.kembalikan', loan.id), {}, {
        preserveScroll: true,

        onStart: () => {
            memproses.value = true;
        },

        onFinish: () => {
            memproses.value = false;
        },
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <!-- Judul halaman -->
            <h1 class="text-xl font-bold">
                Data Peminjaman
            </h1>

            <!-- Pesan sukses -->
            <div
                v-if="$page.props.flash?.success"
                class="my-2 rounded bg-green-100 p-3 text-green-700"
            >
                {{ $page.props.flash.success }}
            </div>

            <!-- Pesan error -->
            <div
                v-if="$page.props.errors?.loan"
                class="my-2 rounded bg-red-100 p-3 text-red-600"
            >
                {{ $page.props.errors.loan }}
            </div>

            <!-- Tombol tambah peminjaman -->
            <div class="my-3">
                <Link
                    href="/loans/create"
                    class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    + Pinjam Buku
                </Link>
            </div>

            <!-- Tabel peminjaman -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">

                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border px-3 py-2">Anggota</th>
                            <th class="border px-3 py-2">Buku</th>
                            <th class="border px-3 py-2">Tanggal Pinjam</th>
                            <th class="border px-3 py-2">Jatuh Tempo</th>
                            <th class="border px-3 py-2">Tanggal Kembali</th>
                            <th class="border px-3 py-2">Status</th>
                            <th class="border px-3 py-2">Denda</th>
                            <th class="border px-3 py-2">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <!-- Menampilkan data peminjaman -->
                        <tr
                            v-for="loan in props.loans.data"
                            :key="loan.id"
                        >

                            <!-- Nama anggota -->
                            <td class="border px-3 py-2">
                                {{ loan.member?.nama || '-' }}
                            </td>

                            <!-- Judul buku -->
                            <td class="border px-3 py-2">
                                {{ loan.book?.judul || '-' }}
                            </td>

                            <!-- Tanggal pinjam -->
                            <td class="border whitespace-nowrap px-3 py-2">
                                {{ loan.tanggal_pinjam }}
                            </td>

                            <!-- Tanggal jatuh tempo -->
                            <td class="border whitespace-nowrap px-3 py-2">
                                {{ loan.tanggal_kembali_rencana }}
                            </td>

                            <!-- Tanggal pengembalian -->
                            <td class="border whitespace-nowrap px-3 py-2">
                                {{ loan.tanggal_kembali || '-' }}
                            </td>

                            <!-- Status peminjaman -->
                            <td class="border px-3 py-2">
                                <span
                                    :class="loan.status === 'dipinjam'
                                        ? 'font-semibold text-yellow-700'
                                        : 'font-semibold text-green-700'"
                                >
                                    {{ loan.status }}
                                </span>
                            </td>

                            <!-- Informasi denda -->
                            <td class="border px-3 py-2">

                                <!-- Jika buku sudah dikembalikan -->
                                <span v-if="loan.status === 'dikembalikan'">
                                    {{ formatRupiah(loan.denda) }}
                                </span>

                                <!-- Jika buku terlambat dikembalikan -->
                                <span
                                    v-else-if="Number(loan.hari_terlambat) > 0"
                                    class="text-red-600"
                                >
                                    Terlambat {{ loan.hari_terlambat }} hari
                                    ({{ formatRupiah(loan.perkiraan_denda) }})
                                </span>

                                <!-- Jika belum terlambat -->
                                <span v-else>
                                    -
                                </span>

                            </td>

                            <!-- Tombol aksi -->
                            <td class="border px-3 py-2">

                                <button
                                    v-if="loan.status === 'dipinjam'"
                                    type="button"
                                    :disabled="memproses"
                                    class="whitespace-nowrap text-blue-700 underline disabled:cursor-not-allowed disabled:opacity-50"
                                    @click="kembalikan(loan)"
                                >
                                    Kembalikan
                                </button>

                                <span v-else class="text-gray-500">
                                    Selesai
                                </span>

                            </td>

                        </tr>

                        <!-- Jika belum ada data -->
                        <tr v-if="props.loans.data.length === 0">
                            <td
                                colspan="8"
                                class="border px-3 py-4 text-center text-gray-500"
                            >
                                Belum ada data peminjaman.
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            <!-- Navigasi pagination -->
            <div class="mt-4 flex flex-wrap gap-3">

                <template
                    v-for="(link, index) in props.loans.links"
                    :key="index"
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded border px-3 py-1 hover:bg-gray-100"
                        :class="{
                            'bg-blue-600 text-white': link.active
                        }"
                    />

                    <span
                        v-else
                        v-html="link.label"
                        class="rounded border px-3 py-1 text-gray-400"
                    />

                </template>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
