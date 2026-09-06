<?php

namespace App\Helpers;

class SkuGenerator
{
    private static array $dictionary = [
        'ADAPTOR'   => 'ADP',
        'ADAPTER'   => 'ADP',
        'BEARING'   => 'BRG',
        'MESIN'     => 'MSN',
        'MACHINE'   => 'MCH',
        'FILTER'    => 'FLT',
        'SOCKET'    => 'SCK',
        'KABEL'     => 'KBL',
        'CABLE'     => 'CBL',
        'BATERAI'   => 'BAT',
        'BATTERY'   => 'BAT',
        'STAINLESS' => 'SST',
        'STEEL'     => 'STL',
        'ALUMINIUM' => 'ALU',
        'PLASTIK'   => 'PLST',
        'CONNECTOR' => 'CNT',
        'SENSOR'    => 'SNR',
        'SWITCH'    => 'SWT',
        'VALVE'     => 'VLV',
        'MOTOR'     => 'MTR',
        'POMPA'     => 'PMP',
        'PUMP'      => 'PMP',
        'LAMPU'     => 'LMP',
        'LIGHT'     => 'LGT',
        'MODUL'     => 'MOD',
        'MODULE'    => 'MOD',
        'POWER'     => 'PWR',
        'SUPPLY'    => 'SPLY',
        'CHARGE'    => 'CHG',
        'CHARGER'   => 'CHG',
        'UNIVERSAL' => 'UNV',
        'AUTOMATIC' => 'AUTO',
        'OTOMATIS'  => 'AUTO',
        'DIGITAL'   => 'DGT',
        'ANALOG'    => 'ALG',
        'PREMIUM'   => 'PRM',
        'ORIGINAL'  => 'ORI',
        'SUPER'     => 'SPR',
        'EXTRA'     => 'XTR',
        'MASTER'    => 'MSTR',
    ];

    public static function isTechnicalSpec(string $word): bool
    {
        if (empty($word)) return false;
        return preg_match('/[\d\-\/]/', $word) || preg_match('/^(PRO|MAX|MINI|PLUS|ULTRA|SUPER|SLIM|LITE|HD|FHD|UHD|4K|8K|RGB)$/i', $word);
    }

    public static function sanitizeText(?string $str): string
    {
        if (empty($str)) return '';
        $clean = strtoupper(trim($str));
        $clean = preg_replace('/[^A-Z0-9\-\s\.\/]/', '', $clean);
        return preg_replace('/\s+/', ' ', $clean);
    }

    public static function shortenWord(string $word): string
    {
        $upper = strtoupper($word);

        if (isset(self::$dictionary[$upper])) {
            return self::$dictionary[$upper];
        }

        if (self::isTechnicalSpec($upper)) {
            return $upper;
        }

        if (strlen($upper) <= 3) {
            return $upper;
        }

        $first = substr($upper, 0, 1);
        $rest = preg_replace('/[AEIOU]/i', '', substr($upper, 1));
        $consonants = $first . $rest;

        if (strlen($consonants) >= 3) {
            return substr($consonants, 0, 4);
        }

        return substr($upper, 0, 3);
    }

    /**
     * Engine Utama Generasi Kode SKU Presisi & Spesifikasi Industri
     *
     * Modes:
     * - 'formatted': Format Slug Nama & Spec Utuh (e.g. ADAPTOR-BOR-MT2-MT3)
     * - 'compact': Singkatan Industri + Spec (e.g. ADP-BOR-MT2-MT3)
     * - 'hybrid': Brand/Category + Compact Name + Spec (e.g. SHL-HLX-5W40)
     * - 'unique': Compact + 4-Digit Random Suffix (e.g. ADP-BOR-MT2-MT3-8392)
     */
    public static function generate(string $productName, ?string $categoryName = null, ?string $brandName = null, string $mode = 'formatted'): string
    {
        $clean = self::sanitizeText($productName);
        if (empty($clean)) return '';

        $words = array_values(array_filter(explode(' ', $clean)));
        if (empty($words)) return '';

        if ($mode === 'formatted') {
            return strtoupper(preg_replace('/-+/', '-', implode('-', $words)));
        }

        if ($mode === 'compact') {
            $shortened = array_map(fn($w) => self::shortenWord($w), $words);
            return strtoupper(preg_replace('/-+/', '-', implode('-', $shortened)));
        }

        if ($mode === 'hybrid') {
            $brandTag = $brandName ? self::shortenWord(self::sanitizeText($brandName)) : '';
            $catTag = $categoryName ? self::shortenWord(self::sanitizeText($categoryName)) : '';
            $nameTags = implode('-', array_map(fn($w) => self::shortenWord($w), $words));

            $prefix = $brandTag ?: $catTag;
            if ($prefix) {
                return strtoupper(preg_replace('/-+/', '-', "{$prefix}-{$nameTags}"));
            }
            return strtoupper(preg_replace('/-+/', '-', $nameTags));
        }

        // Mode Unique Suffix (ADP-BOR-MT2-MT3-8392)
        $compact = implode('-', array_map(fn($w) => self::shortenWord($w), $words));
        $randDigits = (string) rand(1000, 9999);
        return strtoupper(preg_replace('/-+/', '-', "{$compact}-{$randDigits}"));
    }
}
