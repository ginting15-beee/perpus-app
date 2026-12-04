
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

const props = defineProps({
    member: {
        type: Object,
        required: true,
    },
});

// Form edit anggota
const form = useForm({
    _method: 'put',
    nama: props.member.nama ?? '',
    nis_nim: props.member.nis_nim ?? '',
    no_hp: props.member.no_hp ?? '',
    foto: null,
});

// Pratinjau foto baru
const pratinjau = ref(null);

// Status validasi NIS/NIM
const statusNis = ref('');

let timerNis = null;
let permintaanNis = null;

// Memilih foto baru
function pilihFoto(event) {
    const berkas = event.target.files[0];

    if (pratinjau.value) {
        URL.revokeObjectURL(pratinjau.value);
        pratinjau.value = null;
    }

    form.foto = berkas ?? null;

    if (berkas) {
        pratinjau.value = URL.createObjectURL(berkas);
    }
}

// Memeriksa NIS/NIM ke server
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
                    abaikan: props.member.id,
                },
                signal: controller.signal,
            }
        );

        // Abaikan hasil permintaan yang sudah tidak berlaku
        if (permintaanNis !== controller) return;

        statusNis.value = respons.data.tersedia
            ? 'tersedia'
            : 'terpakai';

    } catch (error) {
        if (
            error.name === 'CanceledError' ||
            error.code === 'ERR_CANCELED'
        ) {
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

    // Jika tidak berubah dari NIS/NIM lama,
    // tidak perlu meminta pemeriksaan ke server.
    if (nilai.trim() === String(props.member.nis_nim).trim()) {
        statusNis.value = '';
        return;
    }

    statusNis.value = '';

    timerNis = setTimeout(() => {
        periksaNis();
    }, 500);
});

// Bersihkan timer dan pratinjau ketika halaman ditinggalkan
onBeforeUnmount(() => {
    clearTimeout(timerNis);

    if (permintaanNis) {
        permintaanNis.abort();
    }

    if (pratinjau.value) {
        URL.revokeObjectURL(pratinjau.value);
    }
});

// Simpan perubahan anggota
function submit() {
    if (statusNis.value === 'terpakai') {
        return;
    }

    form.post(route('members.update', props.member.id), {
        forceFormData: true,
        onSuccess: () => {
            form.foto = null;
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
                Edit Anggota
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
                        NIS/NIM sudah digunakan anggota lain.
                    </div>

                    <div
                        v-else-if="statusNis === 'gagal'"
                        class="text-yellow-700 text-sm mt-1"
                    >
                        Pemeriksaan otomatis gagal.
                        Server akan memvalidasi kembali saat disimpan.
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

                <!-- Foto lama -->
                <div>
                    <label class="block font-medium mb-2">
                        Foto Saat Ini
                    </label>

                    <img
                        v-if="member.foto"
                        :src="`/storage/${member.foto}`"
                        alt="Foto anggota saat ini"
                        class="h-32 w-32 rounded object-cover border"
                    >

                    <span v-else class="text-gray-500 text-sm">
                        Belum ada foto.
                    </span>
                </div>

                <!-- Foto baru -->
                <div>
                    <label class="block font-medium mb-1">
                        Ganti Foto
                    </label>

                    <p class="text-gray-500 text-sm mb-2">
                        Kosongkan jika tidak ingin mengganti foto.
                        Format JPG, PNG, atau WEBP maksimal 2 MB.
                    </p>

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

                    <!-- Pratinjau foto baru -->
                    <div v-if="pratinjau" class="mt-3">
                        <p class="text-sm mb-2">
                            Pratinjau Foto Baru:
                        </p>

                        <img
                            :src="pratinjau"
                            alt="Pratinjau foto baru"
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
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Perubahan'
                        }}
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
