
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

const form = useForm({
    nama: '',
    nis_nim: '',
    no_hp: '',
    foto: null,
});

// Pratinjau foto
const pratinjau = ref(null);

// Status validasi NIS/NIM
const statusNis = ref('');

let timerNis = null;
let permintaanNis = null;

// Memilih foto
function pilihFoto(event) {
    const berkas = event.target.files[0];

    if (pratinjau.value) {
        URL.revokeObjectURL(pratinjau.value);
    }

    form.foto = berkas ?? null;

    pratinjau.value = berkas
        ? URL.createObjectURL(berkas)
        : null;
}

// Validasi NIS/NIM ke server
async function periksaNis() {
    if (permintaanNis) {
        permintaanNis.abort();
    }

    const controller = new AbortController();
    permintaanNis = controller;

    const nilaiNis = form.nis_nim.trim();

    statusNis.value = 'memeriksa';

    try {
        const respons = await axios.get(
            route('members.cek-nis'),
            {
                params: {
                    nis_nim: nilaiNis,
                },
                signal: controller.signal,
            }
        );

        // Pastikan hasil berasal dari permintaan terbaru
        if (permintaanNis !== controller) return;

        statusNis.value = respons.data.tersedia
            ? 'tersedia'
            : 'terpakai';

    } catch (error) {
        if (error.name === 'CanceledError' || error.code === 'ERR_CANCELED') {
            return;
        }

        statusNis.value = 'gagal';
    }
}

// Pantau perubahan NIS/NIM
watch(() => form.nis_nim, (nilai) => {
    clearTimeout(timerNis);

    if (permintaanNis) {
        permintaanNis.abort();
        permintaanNis = null;
    }

    if (!nilai || nilai.trim() === '') {
        statusNis.value = '';
        return;
    }

    statusNis.value = '';

    timerNis = setTimeout(() => {
        periksaNis();
    }, 500);
});

// Bersihkan timer dan URL ketika halaman ditinggalkan
onBeforeUnmount(() => {
    clearTimeout(timerNis);

    if (permintaanNis) {
        permintaanNis.abort();
    }

    if (pratinjau.value) {
        URL.revokeObjectURL(pratinjau.value);
    }
});

// Simpan anggota
function submit() {
    if (statusNis.value === 'terpakai') {
        return;
    }

    form.post(route('members.store'), {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            statusNis.value = '';
            pratinjau.value = null;
        },
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <h1 class="text-xl font-bold mb-4">
                Tambah Anggota
            </h1>

            <form
                @submit.prevent="submit"
                class="mt-3 space-y-4"
                enctype="multipart/form-data"
            >

                <!-- Nama -->
                <div>
                    <label class="block font-medium mb-1">
                        Nama
                    </label>

                    <input
                        v-model="form.nama"
                        type="text"
                        class="w-full rounded border-gray-300"
                        placeholder="Masukkan nama anggota"
                        required
                    >

                    <div
                        v-if="form.errors.nama"
                        class="text-red-600 text-sm mt-1"
                    >
                        {{ form.errors.nama }}
                    </div>
                </div>

                <!-- NIS/NIM -->
                <div>
                    <label class="block font-medium mb-1">
                        NIS/NIM
                    </label>

                    <input
                        v-model="form.nis_nim"
                        type="text"
                        class="w-full rounded border-gray-300"
                        placeholder="Masukkan NIS/NIM"
                        required
                    >

                    <!-- Status pemeriksaan -->
                    <div
                        v-if="statusNis === 'memeriksa'"
                        class="text-gray-500 text-sm mt-1"
                    >
                        Memeriksa NIS/NIM...
                    </div>

                    <div
                        v-else-if="statusNis === 'tersedia'"
                        class="text-green-700 text-sm mt-1"
                    >
                        NIS/NIM ini tersedia.
                    </div>

                    <div
                        v-else-if="statusNis === 'terpakai'"
                        class="text-red-600 text-sm mt-1"
                    >
                        NIS/NIM sudah terdaftar. Gunakan nomor lain.
                    </div>

                    <div
                        v-else-if="statusNis === 'gagal'"
                        class="text-yellow-700 text-sm mt-1"
                    >
                        Pemeriksaan otomatis gagal. Server tetap
                        akan memvalidasi saat penyimpanan.
                    </div>

                    <div
                        v-if="form.errors.nis_nim"
                        class="text-red-600 text-sm mt-1"
                    >
                        {{ form.errors.nis_nim }}
                    </div>
                </div>

                <!-- Nomor HP -->
                <div>
                    <label class="block font-medium mb-1">
                        No. HP
                    </label>

                    <input
                        v-model="form.no_hp"
                        type="text"
                        class="w-full rounded border-gray-300"
                        placeholder="Masukkan nomor HP"
                    >

                    <div
                        v-if="form.errors.no_hp"
                        class="text-red-600 text-sm mt-1"
                    >
                        {{ form.errors.no_hp }}
                    </div>
                </div>

                <!-- Foto -->
                <div>
                    <label class="block font-medium mb-1">
                        Foto (JPG/PNG, maksimal 2 MB)
                    </label>

                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        @change="pilihFoto"
                        class="w-full"
                    >

                    <div
                        v-if="form.errors.foto"
                        class="text-red-600 text-sm mt-1"
                    >
                        {{ form.errors.foto }}
                    </div>

                    <!-- Pratinjau foto -->
                    <div v-if="pratinjau" class="mt-3">
                        <p class="text-sm mb-2">
                            Pratinjau Foto:
                        </p>

                        <img
                            :src="pratinjau"
                            alt="Pratinjau foto anggota"
                            class="h-32 w-32 rounded object-cover border"
                        >
                    </div>
                </div>

                <!-- Tombol -->
                <div class="flex gap-2">

                    <button
                        type="submit"
                        :disabled="
                            form.processing ||
                            statusNis === 'terpakai' ||
                            statusNis === 'memeriksa'
                        "
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>

                    <button
                        type="button"
                        @click="$inertia.visit(route('members.index'))"
                        class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600"
                    >
                        Kembali
                    </button>

                </div>

            </form>
        </div>
    </AuthenticatedLayout>
</template>
