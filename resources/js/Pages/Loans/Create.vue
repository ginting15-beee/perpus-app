
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

// Menerima data anggota dan buku dari LoanController@create
const props = defineProps({
    members: {
        type: Array,
        default: () => [],
    },
    books: {
        type: Array,
        default: () => [],
    },
});

// Form peminjaman
// Tanggal pinjam dan jatuh tempo diatur otomatis oleh server
const form = useForm({
    member_id: '',
    book_id: '',
});

// Fungsi menyimpan peminjaman
function submit() {
    form.post(route('loans.store'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <!-- Judul halaman -->
            <h1 class="mb-4 text-xl font-bold">
                Pinjam Buku
            </h1>

            <!-- Pesan informasi -->
            <div class="mb-4 rounded border border-blue-200 bg-blue-50 p-3 text-blue-700">
                Silakan pilih anggota dan buku yang akan dipinjam.
            </div>

            <!-- Form peminjaman -->
            <form
                @submit.prevent="submit"
                class="mt-3 max-w-xl space-y-4"
            >

                <!-- Pilihan anggota -->
                <div>
                    <label class="mb-1 block font-medium">
                        Anggota
                    </label>

                    <select
                        v-model="form.member_id"
                        class="w-full rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="" disabled>
                            -- Pilih anggota --
                        </option>

                        <option
                            v-for="member in members"
                            :key="member.id"
                            :value="member.id"
                        >
                            {{ member.nama }} ({{ member.nis_nim }})
                        </option>
                    </select>

                    <!-- Validasi anggota -->
                    <div
                        v-if="form.errors.member_id"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.member_id }}
                    </div>

                    <!-- Jika anggota kosong -->
                    <div
                        v-if="members.length === 0"
                        class="mt-1 text-sm text-yellow-700"
                    >
                        Belum ada anggota yang terdaftar.
                    </div>
                </div>

                <!-- Pilihan buku -->
                <div>
                    <label class="mb-1 block font-medium">
                        Buku
                    </label>

                    <select
                        v-model="form.book_id"
                        class="w-full rounded border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="" disabled>
                            -- Pilih buku --
                        </option>

                        <option
                            v-for="book in books"
                            :key="book.id"
                            :value="book.id"
                        >
                            {{ book.judul }} (Stok: {{ book.stok }})
                        </option>
                    </select>

                    <!-- Validasi buku -->
                    <div
                        v-if="form.errors.book_id"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.book_id }}
                    </div>

                    <!-- Jika stok buku habis -->
                    <div
                        v-if="books.length === 0"
                        class="mt-1 text-sm text-yellow-700"
                    >
                        Belum ada buku dengan stok tersedia.
                    </div>
                </div>

                <!-- Informasi tanggal -->
                <div class="rounded border border-gray-200 bg-gray-50 p-3">
                    <p class="text-sm text-gray-600">
                        Tanggal pinjam adalah hari ini.
                    </p>

                    <p class="text-sm text-gray-600">
                        Jatuh tempo otomatis 7 hari setelah tanggal pinjam.
                    </p>
                </div>

                <!-- Tombol -->
                <div class="flex items-center gap-3 pt-2">

                    <button
                        type="submit"
                        :disabled="form.processing || members.length === 0 || books.length === 0"
                        class="rounded bg-blue-600 px-5 py-2 text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Peminjaman'
                        }}
                    </button>

                    <Link
                        href="/loans"
                        class="rounded bg-gray-500 px-5 py-2 text-white hover:bg-gray-600"
                    >
                        Kembali
                    </Link>

                </div>

            </form>

        </div>
    </AuthenticatedLayout>
</template>
