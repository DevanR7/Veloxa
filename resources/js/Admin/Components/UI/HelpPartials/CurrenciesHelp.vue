<template>
    <div class="space-y-6">
        <div>
            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Mata Uang (Currencies)</h4>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Modul Mata Uang digunakan untuk mengelola daftar mata uang asing beserta nilai tukarnya (kurs) terhadap mata uang dasar (Base Currency). Nilai tukar ini penting untuk memastikan pencatatan nilai transaksi (seperti Faktur atau Purchase Order) ke dalam sistem akuntansi utama (General Ledger) tetap akurat.
            </p>
        </div>
        
        <div class="bg-blue-50 dark:bg-blue-900/30 p-4 rounded-lg border border-blue-100 dark:border-blue-800">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 mb-2">Prosedur Penggunaan:</h5>
            <ol class="list-decimal list-inside text-sm text-blue-700 dark:text-blue-300 space-y-2">
                <li>Tambahkan mata uang baru dengan menentukan <b>Kode</b> (misal: USD), <b>Simbol</b>, dan <b>Nilai Kurs</b> terhadap Rupiah (IDR).</li>
                <li>Tentukan satu mata uang sebagai <b>Base Currency</b> (biasanya IDR). Hanya boleh ada 1 Base Currency.</li>
                <li>Saat membuat Invoice atau Purchase Order, Anda dapat memilih mata uang yang tersedia dan nilai tukar akan disesuaikan.</li>
                <li>Jika suatu mata uang sudah dipakai dalam transaksi, ia tidak dapat dihapus permanen melainkan hanya akan <b>dinonaktifkan</b> demi menjaga integritas data akuntansi.</li>
            </ol>
        </div>
    </div>
</template>

