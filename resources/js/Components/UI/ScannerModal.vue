<script setup>
import { watch, onBeforeUnmount } from 'vue';
import { Html5QrcodeScanner } from 'html5-qrcode';
import { X, ScanLine } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
});

const emit = defineEmits(['update:show', 'scanned']);

let html5QrcodeScanner = null;

watch(() => props.show, (newVal) => {
    if (newVal) {
        setTimeout(startScanner, 100);
    } else {
        stopScanner();
    }
});

const startScanner = () => {
    html5QrcodeScanner = new Html5QrcodeScanner(
        "reader",
        { fps: 10, qrbox: { width: 250, height: 150 } },
        /* verbose= */ false
    );
    
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
};

const stopScanner = () => {
    if (html5QrcodeScanner) {
        html5QrcodeScanner.clear().catch(error => {
            console.error("Gagal membersihkan scanner", error);
        });
        html5QrcodeScanner = null;
    }
};

const onScanSuccess = (decodedText, decodedResult) => {
    emit('scanned', decodedText);
    emit('update:show', false);
};

const onScanFailure = (error) => {
    // Abaikan error saat proses mencari fokus
};

const close = () => {
    emit('update:show', false);
};

onBeforeUnmount(() => {
    stopScanner();
});
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 transition-opacity">
        <div class="bg-gray-900 rounded-lg shadow-2xl w-full max-w-md overflow-hidden flex flex-col border border-gray-700">
            
            <div class="p-4 border-b border-gray-800 flex justify-between items-center bg-gray-800/80">
                <h3 class="font-bold text-gray-100 flex items-center gap-2">
                    <ScanLine :size="20" class="text-blue-500" /> Pindai Barcode Produk
                </h3>
                <button @click="close" class="text-gray-400 hover:text-red-400 bg-gray-800 hover:bg-red-900/30 p-1.5 rounded-lg transition-colors border border-gray-700">
                    <X :size="20" />
                </button>
            </div>
            
            <div class="p-5 flex justify-center items-center min-h-[300px]">
                <div id="reader" class="w-full rounded-lg overflow-hidden shadow-inner"></div>
            </div>
            
            <div class="p-4 bg-gray-800/80 text-center flex flex-col items-center gap-1 border-t border-gray-800">
                <p class="text-xs font-semibold text-gray-300">Arahkan kamera ke area barcode.</p>
                <p class="text-[10px] text-gray-500">Pastikan pencahayaan cukup agar mudah terbaca.</p>
            </div>

        </div>
    </div>
</template>

<style scoped>
/* =========================================================
   MENGAMBIL ALIH STYLING BAWAAN HTML5-QRCODE
   ========================================================= */

/* Menghilangkan border bawaan container */
:deep(#reader) { 
    border: none !important; 
    background: transparent !important;
}

/* Mengatur layout panel kontrol (tulisan dan dropdown) */
:deep(#reader__dashboard_section_csr) {
    display: flex !important;
    flex-direction: column !important;
    gap: 12px !important;
    padding-bottom: 15px !important;
}

/* Memperbaiki teks "Select Camera" agar berwarna abu-abu terang */
:deep(#reader__dashboard_section_csr span) { 
    color: #e5e7eb !important; 
    font-family: inherit !important; 
    font-size: 0.875rem !important;
    font-weight: 600 !important;
}

/* Menjinakkan form Select agar ala Tailwind/PrimeVue */
:deep(#reader select) { 
    width: 100% !important;
    padding: 0.6rem 1rem !important; 
    border-radius: 0.5rem !important; 
    background-color: #1f2937 !important; /* bg-gray-800 */
    border: 1px solid #374151 !important; /* border-gray-700 */
    color: #f3f4f6 !important; /* text-gray-100 */
    font-size: 0.875rem !important;
    outline: none !important;
    cursor: pointer;
}
:deep(#reader select option) {
    background-color: #1f2937 !important;
    color: #f3f4f6 !important;
}

/* Menjinakkan Tombol "Start/Stop Scanning" */
:deep(#reader button) { 
    width: 100% !important;
    background-color: #3b82f6 !important; /* bg-blue-500 */
    color: white !important; 
    border: none !important; 
    padding: 0.6rem 1rem !important; 
    border-radius: 0.5rem !important; 
    font-weight: 600 !important; 
    font-size: 0.875rem !important;
    cursor: pointer !important; 
    transition: background-color 0.2s !important;
    box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3) !important;
}
:deep(#reader button:hover) {
    background-color: #2563eb !important; /* bg-blue-600 */
}

/* Menjinakkan link "Scan an Image File" */
:deep(#reader__dashboard_section_swaplink) { 
    color: #60a5fa !important; 
    text-decoration: none !important; 
    font-weight: 600 !important;
    font-size: 0.875rem !important;
    margin-top: 10px !important;
    display: inline-block !important;
}
:deep(#reader__dashboard_section_swaplink:hover) {
    text-decoration: underline !important;
}

/* Menghapus link "Powered by" yang mengganggu dari library */
:deep(#reader__dashboard_section_csr > div > a) {
    display: none !important;
}

/* Mempercantik kotak video kamera */
:deep(#reader video) {
    border-radius: 0.75rem !important;
    width: 100% !important;
    object-fit: cover !important;
    border: 1px solid #374151 !important;
}
</style>

