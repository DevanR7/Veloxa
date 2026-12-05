/**
 * Engine Generasi Kode SKU Industri & Pintar (Advanced Industrial SKU Engine)
 * Trois Dinamika Sentosa ERP System
 */

// Kamus Singkatan Istilah Industri & Retail Umum (Indonesian & English)
const INDUSTRIAL_DICTIONARY = {
    'ADAPTOR': 'ADP',
    'ADAPTER': 'ADP',
    'BEARING': 'BRG',
    'MESIN': 'MSN',
    'MACHINE': 'MCH',
    'FILTER': 'FLT',
    'SOCKET': 'SCK',
    'KABEL': 'KBL',
    'CABLE': 'CBL',
    'BATERAI': 'BAT',
    'BATTERY': 'BAT',
    'STAINLESS': 'SST',
    'STEEL': 'STL',
    'ALUMINIUM': 'ALU',
    'PLASTIK': 'PLST',
    'CONNECTOR': 'CNT',
    'SENSOR': 'SNR',
    'SWITCH': 'SWT',
    'VALVE': 'VLV',
    'MOTOR': 'MTR',
    'POMPA': 'PMP',
    'PUMP': 'PMP',
    'LAMPU': 'LMP',
    'LIGHT': 'LGT',
    'MODUL': 'MOD',
    'MODULE': 'MOD',
    'POWER': 'PWR',
    'SUPPLY': 'SPLY',
    'CHARGE': 'CHG',
    'CHARGER': 'CHG',
    'UNIVERSAL': 'UNV',
    'AUTOMATIC': 'AUTO',
    'OTOMATIS': 'AUTO',
    'DIGITAL': 'DGT',
    'ANALOG': 'ALG',
    'PREMIUM': 'PRM',
    'ORIGINAL': 'ORI',
    'SUPER': 'SPR',
    'EXTRA': 'XTR',
    'MASTER': 'MSTR',
};

/**
 * Memeriksa apakah kata merupakan nomor model, ukuran, atau spesifikasi teknis
 * Contoh: MT2-MT3, 5W-40, 256GB, 12V, 50W, 4K, 15", V2, PRO, MAX, 6202-2RS
 */
const isTechnicalSpec = (word) => {
    if (!word) return false;
    return /[\d\-\/]/g.test(word) || /^(PRO|MAX|MINI|PLUS|ULTRA|SUPER|SLIM|LITE|HD|FHD|UHD|4K|8K|RGB)$/i.test(word);
};

/**
 * Membersihkan dan memformat kata untuk SKU
 */
export const sanitizeText = (str) => {
    if (!str) return '';
    return str.toString().trim().toUpperCase()
        .replace(/[^A-Z0-9\-\s\.\/]/g, '')
        .replace(/\s+/g, ' ');
};

/**
 * Mempersingkat kata menjadi singkatan pintar
 */
export const shortenWord = (word) => {
    if (!word) return '';
    const upper = word.toUpperCase();

    // 1. Jika terdaftar di Kamus Industri -> gunakan singkatan kamus
    if (INDUSTRIAL_DICTIONARY[upper]) {
        return INDUSTRIAL_DICTIONARY[upper];
    }

    // 2. Jika merupakan spesifikasi teknis / model -> pertahankan utuh!
    if (isTechnicalSpec(upper)) {
        return upper;
    }

    // 3. Jika kata sangat pendek (<= 3 karakter) -> pertahankan utuh
    if (upper.length <= 3) {
        return upper;
    }

    // 4. Ekstraksi konsonan jika panjang
    const firstChar = upper.charAt(0);
    const rest = upper.substring(1).replace(/[AEIOU]/g, '');
    const consonants = firstChar + rest;

    if (consonants.length >= 3) {
        return consonants.substring(0, 4);
    }

    return upper.substring(0, 3);
};

/**
 * Engine Utama Generasi Kode SKU Pintar & Spesifikasi Presisi
 *
 * @param {string} productName Nama Produk (misal: "ADAPTOR BOR MT2-MT3")
 * @param {Object} options Pilihan konfigurasi
 * @returns {string} Kode SKU presisi (misal: "ADAPTOR-BOR-MT2-MT3" atau "ADP-BOR-MT2-MT3")
 */
export const generateSmartSKU = (productName, options = {}) => {
    if (!productName || !productName.trim()) return '';

    const {
        categoryName = '',
        brandName = '',
        mode = 'formatted' // Mode: 'formatted', 'compact', 'hybrid', 'unique'
    } = options;

    const cleanName = sanitizeText(productName);
    const words = cleanName.split(' ').filter(Boolean);

    if (words.length === 0) return '';

    if (mode === 'formatted') {
        // MODE 1: FORMATTED SLUG (ADAPTOR BOR MT2-MT3 -> ADAPTOR-BOR-MT2-MT3)
        return words.join('-').replace(/-+/g, '-');
    }

    if (mode === 'compact') {
        // MODE 2: INDUSTRIAL COMPACT (ADAPTOR BOR MT2-MT3 -> ADP-BOR-MT2-MT3)
        const shortenedWords = words.map(w => shortenWord(w));
        return shortenedWords.join('-').replace(/-+/g, '-');
    }

    if (mode === 'hybrid') {
        // MODE 3: HIERARCHY HYBRID (Brand/Kategori + Singkatan Nama + Spesifikasi)
        const brandTag = brandName ? shortenWord(sanitizeText(brandName)) : '';
        const catTag = categoryName ? shortenWord(sanitizeText(categoryName)) : '';
        const nameTags = words.map(w => shortenWord(w)).join('-');

        const prefix = brandTag || catTag;
        if (prefix) {
            return `${prefix}-${nameTags}`.replace(/-+/g, '-');
        }
        return nameTags.replace(/-+/g, '-');
    }

    // MODE 4: COMPACT + UNIQUE SUFFIX (ADP-BOR-MT2-MT3-8392)
    const compactCode = words.map(w => shortenWord(w)).join('-');
    const randomDigits = Math.floor(1000 + Math.random() * 9000).toString();
    return `${compactCode}-${randomDigits}`.replace(/-+/g, '-');
};

export default {
    generateSmartSKU,
    shortenWord,
    sanitizeText
};
