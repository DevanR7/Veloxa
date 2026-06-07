<script setup>
import { onMounted } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    products: Array,
    printDate: String,
    branchName: String,
    filterInfo: Object
});

// Otomatis memicu dialog Print di browser saat halaman selesai dimuat
onMounted(() => {
    // Beri jeda 500ms agar browser selesai merender tabel (penting untuk 6000 data)
    setTimeout(() => {
        window.print();
    }, 500);
});
</script>

<template>
    <Head title="Lembar Kerja Stock Opname" />

    <div class="print-container">
        
        <div class="header">
            <h2>LEMBAR KERJA STOCK OPNAME FISIK</h2>
            <div class="meta-info">
                <div><strong>Lokasi Gudang:</strong> {{ branchName }}</div>
                <div><strong>Waktu Cetak:</strong> {{ printDate }}</div>
            </div>
            <div class="meta-info mt-1.5 text-xs text-gray-700" v-if="filterInfo && (filterInfo.category !== 'Semua' || filterInfo.brand !== 'Semua')">
                <div v-if="filterInfo.category !== 'Semua'"><strong>Kategori:</strong> {{ filterInfo.category }}</div>
                <div v-if="filterInfo.brand !== 'Semua'"><strong>Merek (Brand):</strong> {{ filterInfo.brand }}</div>
            </div>
            <div class="meta-info mt-2">
                <div><strong>Nama Petugas:</strong> ___________________________</div>
                <div><strong>Tanda Tangan:</strong> ___________________________</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="col-no">No.</th>
                    <th class="col-code">Kode SKU</th>
                    <th class="col-name">Nama Barang</th>
                    <th class="col-qty">Stok Sistem</th>
                    <th class="col-qty">Hitung Fisik</th>
                    <th class="col-note">Catatan Selisih</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item, index) in products" :key="index">
                    <td class="text-center">{{ index + 1 }}</td>
                    <td class="font-mono text-xs">{{ item.code }}</td>
                    <td>{{ item.name }}</td>
                    <td class="text-center">{{ item.system_qty }} <span class="text-xs text-gray-500">{{ item.unit }}</span></td>
                    <td></td> <td></td> </tr>
            </tbody>
        </table>

        <div class="no-print back-button">
            <button @click="() => window.history.back()">Kembali ke Sistem</button>
        </div>
    </div>
</template>

<style scoped>
/* STYLING KHUSUS UNTUK KERTAS CETAK (A4) */
.print-container {
    background: white;
    color: black;
    font-family: Arial, Helvetica, sans-serif;
    padding: 20px;
    max-width: 100%;
}

.header {
    text-align: center;
    margin-bottom: 20px;
    border-bottom: 2px solid black;
    padding-bottom: 10px;
}

.header h2 {
    margin: 0 0 10px 0;
    font-size: 18px;
}

.meta-info {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

th, td {
    border: 1px solid #444;
    padding: 6px 8px;
}

th {
    background-color: #f3f4f6;
    font-weight: bold;
    text-align: left;
}

.text-center { text-align: center; }
.font-mono { font-family: monospace; }
.text-xs { font-size: 10px; }
.text-gray-500 { color: #666; }

.col-no { width: 40px; text-align: center; }
.col-code { width: 120px; }
.col-name { width: auto; }
.col-qty { width: 90px; }
.col-note { width: 150px; }

.back-button {
    margin-top: 20px;
    text-align: center;
}
.back-button button {
    padding: 10px 20px;
    background: #3b82f6;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

/* ATURAN KETIKA BENAR-BENAR MASUK KE SPOOLER PRINTER */
@media print {
    @page {
        size: A4 portrait;
        margin: 1cm;
    }
    body {
        margin: 0;
        padding: 0;
        background: white;
    }
    /* Sembunyikan elemen yang tidak perlu dicetak (seperti tombol kembali) */
    .no-print {
        display: none !important;
    }
    /* Mencegah baris tabel terpotong di tengah halaman */
    tr {
        page-break-inside: avoid;
    }
}
</style>
