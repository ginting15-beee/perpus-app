
<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import Chart from 'chart.js/auto';

// Data yang diterima dari Dashboard.vue
const props = defineProps({
    // Label sumbu X
    label: {
        type: Array,
        default: () => [],
    },

    // Jumlah peminjaman
    jumlah: {
        type: Array,
        default: () => [],
    },

    // Judul data grafik
    judul: {
        type: String,
        default: 'Jumlah',
    },
});

// Menghubungkan elemen canvas
const kanvas = ref(null);

// Menyimpan objek grafik
let grafik = null;

// Membuat grafik setelah komponen ditampilkan
onMounted(() => {
    grafik = new Chart(kanvas.value, {
        type: 'bar',

        data: {
            labels: [...props.label],

            datasets: [
                {
                    label: props.judul,
                    data: [...props.jumlah],
                    backgroundColor: '#3b82f6',
                    borderRadius: 5,
                },
            ],
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false,
                },
            },

            scales: {
                y: {
                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                    },
                },
            },
        },
    });
});

// Menghapus grafik ketika komponen dilepas
onBeforeUnmount(() => {
    if (grafik) {
        grafik.destroy();
        grafik = null;
    }
});
</script>

<template>
    <div class="h-64 w-full">
        <canvas ref="kanvas"></canvas>
    </div>
</template>
