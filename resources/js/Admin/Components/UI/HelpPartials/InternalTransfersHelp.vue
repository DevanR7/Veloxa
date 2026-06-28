<script setup>
import { Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Fitur sapu jagat untuk memindahkan fisik dan catatan uang antar rekening bank/kas milik perusahaan sendiri. <br><br><i>Contoh penggunaan harian: Membawa setor uang tunai puluhan juta hasil penjualan laci Kasir Cabang, untuk dimasukkan ke Rekening Giro Bank BCA Pusat.</i></p>
        <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border border-blue-100 dark:border-blue-800 text-xs flex items-start gap-2">
            <Info :size="14" class="text-blue-800 dark:text-blue-400 shrink-0 mt-0.5" />
            <span><span class="font-bold text-blue-800 dark:text-blue-400">Fakta Akuntansi:</span> Transaksi ini murni hanya pergeseran dompet harta (Aset ke Aset). Sistem menjamin transaksi ini <b>sama sekali tidak mempengaruhi Laporan Laba/Rugi (Profit/Loss)</b> perusahaan Anda (kecuali jika ada potongan Biaya Admin).</span>
        </div>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-gray-700 dark:text-gray-300 text-sm mb-2 flex items-center gap-2">
                Pembaruan Alur Kerja (Workflow)
            </h4>
            <ul class="list-disc list-inside text-gray-600 dark:text-gray-400 text-xs space-y-1.5">
                <li><b>Alur Status Baru:</b> Mutasi sekarang memiliki tahapan lengkap: <i>Draft -> Pending -> Selesai -> Batal (Void)</i>. Anda bisa menyusun Draft sebelum yakin melakukan posting.</li>
                <li><b>Penomoran Gapless:</b> Nomor otomatis (contoh: <code>TR-2605-0001</code>) tidak akan bolong/hangus jika dokumen di-void. Dokumen baru akan mendaur ulang urutan yang kosong.</li>
                <li><b>Reversal Otomatis:</b> Jika membatalkan (void) mutasi yang sudah 'Selesai', sistem tidak menghapus jejak, melainkan menerbitkan Jurnal Pembalik otomatis di buku besar.</li>
            </ul>
        </div>
    </div>
</template>
