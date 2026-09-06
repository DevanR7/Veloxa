<?php

namespace App\Services;

use App\Models\PrintTemplate;
use App\Models\Setting;
use Illuminate\Support\Collection;

class PrintTemplateService
{
    /**
     * Standard built-in paper sizes with exact physical millimeter dimensions.
     */
    public function getStandardPaperSizes(): array
    {
        return [
            ['label' => 'A4 (210 x 297 mm)', 'value' => 'A4', 'width' => 210, 'height' => 297, 'is_custom' => false],
            ['label' => 'F4 / Folio (215 x 330 mm)', 'value' => 'F4', 'width' => 215, 'height' => 330, 'is_custom' => false],
            ['label' => 'Continuous Form 9.5" x 11" (Full: 241.3 x 279.4 mm)', 'value' => '9.5x11', 'width' => 241.3, 'height' => 279.4, 'is_custom' => false],
            ['label' => 'Continuous Form 9.5" x 11/2" (Half: 241.3 x 139.7 mm)', 'value' => '9.5x11_2', 'width' => 241.3, 'height' => 139.7, 'is_custom' => false],
            ['label' => 'A5 (148 x 210 mm)', 'value' => 'A5', 'width' => 148, 'height' => 210, 'is_custom' => false],
            ['label' => 'Letter (216 x 279 mm)', 'value' => 'Letter', 'width' => 216, 'height' => 279, 'is_custom' => false],
            ['label' => 'Legal (216 x 356 mm)', 'value' => 'Legal', 'width' => 216, 'height' => 356, 'is_custom' => false],
        ];
    }

    /**
     * Get all available paper sizes (standard built-ins + custom sizes saved in Setting).
     */
    public function getAvailablePaperSizes(): array
    {
        $standard = $this->getStandardPaperSizes();
        $customRaw = Setting::getValue('custom_paper_sizes', '[]');
        $custom = is_string($customRaw) ? json_decode($customRaw, true) : (array)$customRaw;
        if (!is_array($custom)) $custom = [];

        foreach ($custom as &$c) {
            $c['is_custom'] = true;
        }

        return array_merge($standard, $custom);
    }

    /**
     * Save a new custom paper size permanently in Setting so it can be used for any template.
     */
    public function saveCustomPaperSize(string $label, float $width, float $height): array
    {
        $customRaw = Setting::getValue('custom_paper_sizes', '[]');
        $custom = is_string($customRaw) ? json_decode($customRaw, true) : (array)$customRaw;
        if (!is_array($custom)) $custom = [];

        $cleanLabel = trim($label);
        $id = 'custom_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $cleanLabel)) . '_' . time();
        $newSize = [
            'id' => $id,
            'label' => $cleanLabel . " ({$width} x {$height} mm)",
            'value' => $id,
            'width' => round($width, 2),
            'height' => round($height, 2),
            'is_custom' => true,
        ];

        $custom[] = $newSize;
        Setting::updateOrCreate(
            ['key' => 'custom_paper_sizes'],
            ['value' => json_encode($custom)]
        );

        return $newSize;
    }

    /**
     * Delete a custom paper size from Setting.
     */
    public function deleteCustomPaperSize(string $id): bool
    {
        $customRaw = Setting::getValue('custom_paper_sizes', '[]');
        $custom = is_string($customRaw) ? json_decode($customRaw, true) : (array)$customRaw;
        if (!is_array($custom)) return false;

        $filtered = array_values(array_filter($custom, fn($c) => ($c['id'] ?? $c['value'] ?? '') !== $id));
        Setting::updateOrCreate(
            ['key' => 'custom_paper_sizes'],
            ['value' => json_encode($filtered)]
        );

        return true;
    }

    /**
     * Resolve exact physical [width, height] in mm for TCPDF AddPage($orientation, [$w, $h]).
     */
    public function resolvePaperDimensions(string $paperSize, array $templateData = []): array
    {
        if (!empty($templateData['custom_paper_width']) && !empty($templateData['custom_paper_height'])) {
            return [(float)$templateData['custom_paper_width'], (float)$templateData['custom_paper_height']];
        }

        $allSizes = $this->getAvailablePaperSizes();
        foreach ($allSizes as $size) {
            if (strcasecmp($size['value'], $paperSize) === 0 || (!empty($size['id']) && strcasecmp($size['id'], $paperSize) === 0)) {
                return [(float)$size['width'], (float)$size['height']];
            }
        }

        $map = [
            'A4' => [210, 297],
            'F4' => [215, 330],
            'A5' => [148, 210],
            'Letter' => [216, 279],
            'Legal' => [216, 356],
            'faktur_half' => [241.3, 139.7],
            '9.5x11_2' => [241.3, 139.7],
            '9.5x5.5' => [241.3, 139.7],
            'faktur_full' => [241.3, 279.4],
            '9.5x11' => [241.3, 279.4],
        ];

        $key = strtolower(str_replace([' ', '-', '_', '"', '/'], '', $paperSize));
        foreach ($map as $k => $dim) {
            if (strtolower(str_replace([' ', '-', '_', '"', '/'], '', $k)) === $key) {
                return $dim;
            }
        }

        return [210, 297];
    }

    /**
     * Get list of modules that support custom print layouts.
     */
    public function getSupportedModules(): array
    {
        $paperOptions = $this->getAvailablePaperSizes();

        return [
            'stock_opname' => [
                'key' => 'stock_opname',
                'label' => 'Stock Opname (Lembar Fisik)',
                'description' => 'Lembar audit fisik persediaan barang gudang untuk verifikasi stok sistem vs fisik.',
                'icon' => 'ClipboardCheck',
                'is_ready' => true,
                'paper_options' => $paperOptions,
            ],
            'stock_card' => [
                'key' => 'stock_card',
                'label' => 'Kartu Stok (Stock Card)',
                'description' => 'Laporan kronologis riwayat mutasi pergerakan barang, saldo stok, dan valuasi HPP.',
                'icon' => 'Layers',
                'is_ready' => true,
                'paper_options' => $paperOptions,
            ],
            'invoice' => [
                'key' => 'invoice',
                'label' => 'Faktur Penjualan (Invoice)',
                'description' => 'Dokumen penagihan resmi penjualan produk ke pelanggan.',
                'icon' => 'Receipt',
                'is_ready' => false,
                'paper_options' => $paperOptions,
            ],
            'delivery_order' => [
                'key' => 'delivery_order',
                'label' => 'Surat Jalan (Delivery Order)',
                'description' => 'Dokumen tanda terima pengiriman barang fisik oleh ekspedisi / driver.',
                'icon' => 'Truck',
                'is_ready' => false,
                'paper_options' => $paperOptions,
            ],
            'purchase_order' => [
                'key' => 'purchase_order',
                'label' => 'Purchase Order (PO)',
                'description' => 'Surat pesanan resmi pembelian barang persediaan ke supplier / vendor.',
                'icon' => 'ShoppingBag',
                'is_ready' => false,
                'paper_options' => $paperOptions,
            ],
        ];
    }

    /**
     * Get available columns metadata for a given module.
     */
    public function getAvailableColumns(string $module): array
    {
        if ($module === 'stock_opname') {
            return [
                [
                    'key' => 'no',
                    'default_label' => 'NO',
                    'default_width' => 4,
                    'default_align' => 'center',
                    'required' => true,
                    'description' => 'Nomor urut baris'
                ],
                [
                    'key' => 'sku',
                    'default_label' => 'KODE SKU',
                    'default_width' => 27,
                    'default_align' => 'left',
                    'required' => false,
                    'description' => 'Kode unik item produk'
                ],
                [
                    'key' => 'name',
                    'default_label' => 'NAMA PRODUK & SPESIFIKASI',
                    'default_width' => 35,
                    'default_align' => 'left',
                    'required' => true,
                    'description' => 'Nama produk dan spesifikasi lengkap'
                ],
                [
                    'key' => 'unit',
                    'default_label' => 'SATUAN',
                    'default_width' => 6,
                    'default_align' => 'center',
                    'required' => false,
                    'description' => 'Satuan barang (Pcs, Box, dll)'
                ],
                [
                    'key' => 'system_qty',
                    'default_label' => 'STOK BUKU',
                    'default_width' => 6,
                    'default_align' => 'center',
                    'required' => false,
                    'description' => 'Kuantitas persediaan tercatat di sistem'
                ],
                [
                    'key' => 'physical_qty',
                    'default_label' => 'HITUNG FISIK',
                    'default_width' => 11,
                    'default_align' => 'center',
                    'required' => true,
                    'description' => 'Kolom kosong untuk pencatatan hitung fisik lapangan'
                ],
                [
                    'key' => 'difference',
                    'default_label' => 'SELISIH',
                    'default_width' => 11,
                    'default_align' => 'center',
                    'required' => false,
                    'description' => 'Kolom selisih stok buku vs hitung fisik'
                ],
            ];
        }

        if ($module === 'stock_card') {
            return [
                [
                    'key' => 'no',
                    'default_label' => 'NO',
                    'default_width' => 4,
                    'default_align' => 'center',
                    'required' => true,
                    'description' => 'Nomor urut baris'
                ],
                [
                    'key' => 'date',
                    'default_label' => 'TANGGAL',
                    'default_width' => 8,
                    'default_align' => 'center',
                    'required' => true,
                    'description' => 'Tanggal mutasi transaksi'
                ],
                [
                    'key' => 'reference',
                    'default_label' => 'NO. REFERENSI',
                    'default_width' => 13,
                    'default_align' => 'left',
                    'required' => true,
                    'description' => 'Nomor dokumen referensi (PO, INV, DO, dll)'
                ],
                [
                    'key' => 'type',
                    'default_label' => 'TIPE TRANSAKSI',
                    'default_width' => 11,
                    'default_align' => 'left',
                    'required' => false,
                    'description' => 'Jenis transaksi arus pergerakan barang'
                ],
                [
                    'key' => 'branch',
                    'default_label' => 'GUDANG / CABANG',
                    'default_width' => 12,
                    'default_align' => 'left',
                    'required' => false,
                    'description' => 'Nama gudang atau cabang lokasi mutasi'
                ],
                [
                    'key' => 'in',
                    'default_label' => 'MASUK',
                    'default_width' => 7,
                    'default_align' => 'center',
                    'required' => true,
                    'description' => 'Kuantitas barang masuk (+)'
                ],
                [
                    'key' => 'out',
                    'default_label' => 'KELUAR',
                    'default_width' => 7,
                    'default_align' => 'center',
                    'required' => true,
                    'description' => 'Kuantitas barang keluar (-)'
                ],
                [
                    'key' => 'balance',
                    'default_label' => 'SALDO QTY',
                    'default_width' => 8,
                    'default_align' => 'right',
                    'required' => true,
                    'description' => 'Sisa kuantitas saldo akumulatif'
                ],
                [
                    'key' => 'unit_cost',
                    'default_label' => 'UNIT COST',
                    'default_width' => 9,
                    'default_align' => 'right',
                    'required' => false,
                    'description' => 'Harga pokok per unit barang (HPP)'
                ],
                [
                    'key' => 'tx_value',
                    'default_label' => 'NILAI MUTASI',
                    'default_width' => 9,
                    'default_align' => 'right',
                    'required' => false,
                    'description' => 'Total nilai mutasi masuk/keluar'
                ],
                [
                    'key' => 'balance_value',
                    'default_label' => 'VALUASI AKHIR',
                    'default_width' => 12,
                    'default_align' => 'right',
                    'required' => false,
                    'description' => 'Total nilai valuasi saldo persediaan'
                ],
            ];
        }

        return [];
    }

    /**
     * Get default template schema for a specific variant.
     */
    public function getDefaultTemplateData(string $module, string $variant = 'standard'): array
    {
        if ($module === 'stock_opname') {
            if ($variant === 'blind_count') {
                // Audit Buta (Stok buku disembunyikan agar petugas menghitung riil)
                return [
                    'module' => 'stock_opname',
                    'name' => 'Format Audit Buta (Blind Count)',
                    'description' => 'Kolom Stok Buku disembunyikan agar auditor menghitung fisik secara murni tanpa bias.',
                    'paper_size' => 'A4',
                    'orientation' => 'P',
                    'margins' => ['top' => 6, 'bottom' => 6, 'left' => 6, 'right' => 6],
                    'header_config' => [
                        'custom_title' => 'LEMBAR KERJA AUDIT FISIK (BLIND COUNT)',
                        'show_logo' => false,
                        'show_company_info' => true,
                        'show_metadata' => true,
                        'metadata_subtitle' => 'Sistem Kontrol Audit & Manajemen Persediaan Gudang',
                    ],
                    'columns_config' => [
                        ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                        ['key' => 'sku', 'label' => 'KODE SKU', 'width_pct' => 30, 'align' => 'left', 'visible' => true],
                        ['key' => 'name', 'label' => 'NAMA PRODUK & SPESIFIKASI', 'width_pct' => 42, 'align' => 'left', 'visible' => true],
                        ['key' => 'unit', 'label' => 'SATUAN', 'width_pct' => 8, 'align' => 'center', 'visible' => true],
                        ['key' => 'system_qty', 'label' => 'STOK BUKU', 'width_pct' => 0, 'align' => 'center', 'visible' => false],
                        ['key' => 'physical_qty', 'label' => 'HITUNG FISIK', 'width_pct' => 16, 'align' => 'center', 'visible' => true],
                        ['key' => 'difference', 'label' => 'SELISIH', 'width_pct' => 0, 'align' => 'center', 'visible' => false],
                    ],
                    'footer_config' => [
                        'show_signatures' => true,
                        'company_stamp' => [
                            'image_path' => null,
                            'width' => 28,
                            'opacity' => 0.85,
                        ],
                        'signatures' => [
                            ['title' => 'Petugas Penghitung Lapangan,', 'subtitle' => '(Auditor / Counter 1)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Saksi Penghitungan,', 'subtitle' => '(Staff Gudang / Counter 2)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Kepala Gudang / Supervisor,', 'subtitle' => '(Penanggung Jawab Verifikasi)', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ],
                        'custom_notes' => 'Hitung fisik dilakukan secara teliti. Semua selisih wajib diverifikasi ulang oleh saksi penghitungan.',
                    ],
                    'styling_config' => [
                        'theme' => 'ink_saver', // 'ink_saver' | 'classic'
                        'font_size' => 6.8,
                        'border_width' => 0.08,
                        'border_color' => '#333333',
                    ],
                    'is_default' => false,
                    'is_active' => true,
                ];
            }

            if ($variant === 'cf_9.5x11') {
                // Continuous Form 9.5" x 11" (Full Page Wartel)
                return [
                    'module' => 'stock_opname',
                    'name' => 'Format Continuous Form 9.5" x 11" (Full)',
                    'description' => 'Format khusus kertas continuous form ukuran utuh 9.5 x 11 inci untuk printer dot matrix / continuous paper.',
                    'paper_size' => '9.5x11',
                    'orientation' => 'P',
                    'margins' => ['top' => 6, 'bottom' => 6, 'left' => 8, 'right' => 8],
                    'header_config' => [
                        'custom_title' => 'LEMBAR KERJA STOCK OPNAME FISIK',
                        'show_logo' => false,
                        'show_company_info' => true,
                        'show_metadata' => true,
                        'metadata_subtitle' => 'Sistem Kontrol Audit & Manajemen Persediaan Gudang',
                    ],
                    'columns_config' => [
                        ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                        ['key' => 'sku', 'label' => 'KODE SKU', 'width_pct' => 27, 'align' => 'left', 'visible' => true],
                        ['key' => 'name', 'label' => 'NAMA PRODUK & SPESIFIKASI', 'width_pct' => 35, 'align' => 'left', 'visible' => true],
                        ['key' => 'unit', 'label' => 'SATUAN', 'width_pct' => 6, 'align' => 'center', 'visible' => true],
                        ['key' => 'system_qty', 'label' => 'STOK BUKU', 'width_pct' => 6, 'align' => 'center', 'visible' => true],
                        ['key' => 'physical_qty', 'label' => 'HITUNG FISIK', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                        ['key' => 'difference', 'label' => 'SELISIH', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                    ],
                    'footer_config' => [
                        'show_signatures' => true,
                        'company_stamp' => ['image_path' => null, 'width' => 28, 'opacity' => 0.85],
                        'signatures' => [
                            ['title' => 'Petugas Lapangan,', 'subtitle' => '(Auditor)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Saksi Penghitungan,', 'subtitle' => '(Staff Gudang)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Kepala Gudang,', 'subtitle' => '(Penanggung Jawab)', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ],
                        'custom_notes' => 'Catatan: Dokumen dicetak pada continuous form 9.5" x 11".',
                    ],
                    'styling_config' => [
                        'theme' => 'ink_saver',
                        'font_size' => 7.0,
                        'border_width' => 0.08,
                        'border_color' => '#333333',
                    ],
                    'is_default' => false,
                    'is_active' => true,
                ];
            }

            if ($variant === 'cf_9.5x11_2') {
                // Continuous Form 9.5" x 11/2" (Half Page 5.5 Inch)
                return [
                    'module' => 'stock_opname',
                    'name' => 'Format Continuous Form 9.5" x 11/2" (Half)',
                    'description' => 'Format continuous form setengah lembar (9.5 x 5.5 inci) berorientasi landscape untuk printer kasir / faktur ringkas.',
                    'paper_size' => '9.5x11_2',
                    'orientation' => 'L',
                    'margins' => ['top' => 5, 'bottom' => 5, 'left' => 8, 'right' => 8],
                    'header_config' => [
                        'custom_title' => 'STOCK OPNAME FISIK (HALF CONTINUOUS)',
                        'show_logo' => false,
                        'show_company_info' => true,
                        'show_metadata' => true,
                        'metadata_subtitle' => 'Audit Persediaan Gudang',
                    ],
                    'columns_config' => [
                        ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                        ['key' => 'sku', 'label' => 'KODE SKU', 'width_pct' => 25, 'align' => 'left', 'visible' => true],
                        ['key' => 'name', 'label' => 'NAMA PRODUK', 'width_pct' => 35, 'align' => 'left', 'visible' => true],
                        ['key' => 'unit', 'label' => 'SATUAN', 'width_pct' => 8, 'align' => 'center', 'visible' => true],
                        ['key' => 'system_qty', 'label' => 'BUKU', 'width_pct' => 8, 'align' => 'center', 'visible' => true],
                        ['key' => 'physical_qty', 'label' => 'FISIK', 'width_pct' => 10, 'align' => 'center', 'visible' => true],
                        ['key' => 'difference', 'label' => 'SELISIH', 'width_pct' => 10, 'align' => 'center', 'visible' => true],
                    ],
                    'footer_config' => [
                        'show_signatures' => true,
                        'company_stamp' => ['image_path' => null, 'width' => 26, 'opacity' => 0.85],
                        'signatures' => [
                            ['title' => 'Petugas Gudang,', 'subtitle' => '(Counter)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -8, 'stamp_size' => 26, 'signature_image' => null, 'signature_width' => 35, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Kepala Gudang,', 'subtitle' => '(Verifikator)', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -8, 'stamp_size' => 26, 'signature_image' => null, 'signature_width' => 35, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ],
                        'custom_notes' => 'Catatan: Continuous Form 9.5" x 11/2".',
                    ],
                    'styling_config' => [
                        'theme' => 'ink_saver',
                        'font_size' => 6.5,
                        'border_width' => 0.08,
                        'border_color' => '#333333',
                    ],
                    'is_default' => false,
                    'is_active' => true,
                ];
            }

            // Standard default variant
            return [
                'module' => 'stock_opname',
                'name' => 'Format Standar Gudang (Lengkap)',
                'description' => 'Format lengkap 7 kolom dengan Stok Buku dan Kolom Selisih, optimal hemat kertas dan tinta.',
                'paper_size' => 'A4',
                'orientation' => 'P',
                'margins' => ['top' => 6, 'bottom' => 6, 'left' => 6, 'right' => 6],
                'header_config' => [
                    'custom_title' => 'LEMBAR KERJA STOCK OPNAME FISIK',
                    'show_logo' => false,
                    'show_company_info' => true,
                    'show_metadata' => true,
                    'metadata_subtitle' => 'Sistem Kontrol Audit & Manajemen Persediaan Gudang',
                ],
                'columns_config' => [
                    ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                    ['key' => 'sku', 'label' => 'KODE SKU', 'width_pct' => 27, 'align' => 'left', 'visible' => true],
                    ['key' => 'name', 'label' => 'NAMA PRODUK & SPESIFIKASI', 'width_pct' => 35, 'align' => 'left', 'visible' => true],
                    ['key' => 'unit', 'label' => 'SATUAN', 'width_pct' => 6, 'align' => 'center', 'visible' => true],
                    ['key' => 'system_qty', 'label' => 'STOK BUKU', 'width_pct' => 6, 'align' => 'center', 'visible' => true],
                    ['key' => 'physical_qty', 'label' => 'HITUNG FISIK', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                    ['key' => 'difference', 'label' => 'SELISIH', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                ],
                'footer_config' => [
                    'show_signatures' => true,
                    'company_stamp' => [
                        'image_path' => null,
                        'width' => 28,
                        'opacity' => 0.85,
                    ],
                    'signatures' => [
                        ['title' => 'Petugas Penghitung Lapangan,', 'subtitle' => '(Auditor / Counter 1)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ['title' => 'Saksi Penghitungan,', 'subtitle' => '(Staff Gudang / Counter 2)', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ['title' => 'Kepala Gudang / Supervisor,', 'subtitle' => '(Penanggung Jawab Verifikasi)', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                    ],
                    'custom_notes' => '',
                ],
                'styling_config' => [
                    'theme' => 'ink_saver',
                    'font_size' => 6.8,
                    'border_width' => 0.08,
                    'border_color' => '#333333',
                ],
                'is_default' => true,
                'is_active' => true,
            ];
        }

        if ($module === 'stock_card') {
            if ($variant === 'physical_only') {
                // Ringkas Fisik: Hanya kuantitas masuk, keluar, dan saldo (tanpa harga/valuasi)
                return [
                    'module' => 'stock_card',
                    'name' => 'Format Mutasi Fisik Saja (Tanpa Valuasi)',
                    'description' => 'Format ringkas fokus pada kuantitas fisik mutasi barang masuk/keluar, tanpa memuat HPP dan nilai nominal uang.',
                    'paper_size' => 'A4',
                    'orientation' => 'L',
                    'margins' => ['top' => 8, 'bottom' => 8, 'left' => 10, 'right' => 10],
                    'header_config' => [
                        'custom_title' => 'KARTU STOK PERSEDIAAN (MUTASI FISIK)',
                        'show_logo' => false,
                        'show_company_info' => true,
                        'show_metadata' => true,
                        'show_product_card' => true,
                        'show_kpi_summary' => true,
                        'metadata_subtitle' => 'Laporan Riwayat Arus Barang Fisik Keluar & Masuk',
                    ],
                    'columns_config' => [
                        ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                        ['key' => 'date', 'label' => 'TANGGAL', 'width_pct' => 10, 'align' => 'center', 'visible' => true],
                        ['key' => 'reference', 'label' => 'NO. REFERENSI', 'width_pct' => 18, 'align' => 'left', 'visible' => true],
                        ['key' => 'type', 'label' => 'TIPE TRANSAKSI', 'width_pct' => 16, 'align' => 'left', 'visible' => true],
                        ['key' => 'branch', 'label' => 'GUDANG / CABANG', 'width_pct' => 18, 'align' => 'left', 'visible' => true],
                        ['key' => 'in', 'label' => 'MASUK', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                        ['key' => 'out', 'label' => 'KELUAR', 'width_pct' => 11, 'align' => 'center', 'visible' => true],
                        ['key' => 'balance', 'label' => 'SALDO QTY', 'width_pct' => 12, 'align' => 'right', 'visible' => true],
                        ['key' => 'unit_cost', 'label' => 'UNIT COST', 'width_pct' => 0, 'align' => 'right', 'visible' => false],
                        ['key' => 'tx_value', 'label' => 'NILAI MUTASI', 'width_pct' => 0, 'align' => 'right', 'visible' => false],
                        ['key' => 'balance_value', 'label' => 'VALUASI AKHIR', 'width_pct' => 0, 'align' => 'right', 'visible' => false],
                    ],
                    'footer_config' => [
                        'show_signatures' => true,
                        'company_stamp' => [
                            'image_path' => null,
                            'width' => 28,
                            'opacity' => 0.85,
                        ],
                        'signatures' => [
                            ['title' => 'Dibuat Oleh,', 'subtitle' => 'Petugas Gudang / Logistik', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Diperiksa Oleh,', 'subtitle' => 'Supervisor / Auditor Internal', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Diketahui Oleh,', 'subtitle' => 'Kepala Logistik / Gudang', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ],
                        'custom_notes' => 'Catatan: Dokumen mutasi fisik internal tanpa mencantumkan nilai komersial / valuasi modal.',
                    ],
                    'styling_config' => [
                        'theme' => 'ink_saver',
                        'font_size' => 7.5,
                        'border_width' => 0.08,
                        'border_color' => '#333333',
                    ],
                    'is_default' => false,
                    'is_active' => true,
                ];
            }

            if ($variant === 'cf_9.5x11') {
                // Continuous Form 9.5" x 11" Kartu Stok Lengkap
                return [
                    'module' => 'stock_card',
                    'name' => 'Format Continuous Form 9.5" x 11" (Lengkap)',
                    'description' => 'Format lengkap 11 kolom dengan valuasi persediaan pada kertas continuous form 9.5 x 11 inci.',
                    'paper_size' => '9.5x11',
                    'orientation' => 'L',
                    'margins' => ['top' => 6, 'bottom' => 6, 'left' => 8, 'right' => 8],
                    'header_config' => [
                        'custom_title' => 'KARTU STOK PERSEDIAAN (CONTINUOUS FORM)',
                        'show_logo' => false,
                        'show_company_info' => true,
                        'show_metadata' => true,
                        'show_product_card' => true,
                        'show_kpi_summary' => true,
                        'metadata_subtitle' => 'Laporan Riwayat Mutasi Arus Barang & Valuasi Persediaan',
                    ],
                    'columns_config' => [
                        ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                        ['key' => 'date', 'label' => 'TANGGAL', 'width_pct' => 8, 'align' => 'center', 'visible' => true],
                        ['key' => 'reference', 'label' => 'NO. REFERENSI', 'width_pct' => 13, 'align' => 'left', 'visible' => true],
                        ['key' => 'type', 'label' => 'TIPE TRANSAKSI', 'width_pct' => 11, 'align' => 'left', 'visible' => true],
                        ['key' => 'branch', 'label' => 'GUDANG / CABANG', 'width_pct' => 12, 'align' => 'left', 'visible' => true],
                        ['key' => 'in', 'label' => 'MASUK', 'width_pct' => 7, 'align' => 'center', 'visible' => true],
                        ['key' => 'out', 'label' => 'KELUAR', 'width_pct' => 7, 'align' => 'center', 'visible' => true],
                        ['key' => 'balance', 'label' => 'SALDO QTY', 'width_pct' => 8, 'align' => 'right', 'visible' => true],
                        ['key' => 'unit_cost', 'label' => 'UNIT COST', 'width_pct' => 9, 'align' => 'right', 'visible' => true],
                        ['key' => 'tx_value', 'label' => 'NILAI MUTASI', 'width_pct' => 9, 'align' => 'right', 'visible' => true],
                        ['key' => 'balance_value', 'label' => 'VALUASI AKHIR', 'width_pct' => 12, 'align' => 'right', 'visible' => true],
                    ],
                    'footer_config' => [
                        'show_signatures' => true,
                        'company_stamp' => ['image_path' => null, 'width' => 28, 'opacity' => 0.85],
                        'signatures' => [
                            ['title' => 'Dibuat Oleh,', 'subtitle' => 'Petugas Gudang / Logistik', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Diperiksa Oleh,', 'subtitle' => 'Supervisor / Auditor Internal', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Diketahui Oleh,', 'subtitle' => 'Kepala Logistik / Gudang', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ],
                        'custom_notes' => 'Catatan: Dokumen dicetak pada continuous form 9.5" x 11".',
                    ],
                    'styling_config' => [
                        'theme' => 'ink_saver',
                        'font_size' => 7.0,
                        'border_width' => 0.08,
                        'border_color' => '#333333',
                    ],
                    'is_default' => false,
                    'is_active' => true,
                ];
            }

            if ($variant === 'cf_9.5x11_2') {
                // Continuous Form 9.5" x 11/2" (Half Page 5.5 Inch)
                return [
                    'module' => 'stock_card',
                    'name' => 'Format Continuous Form 9.5" x 11/2" (Half)',
                    'description' => 'Format ringkas pada continuous form setengah lembar (9.5 x 5.5 inci) berorientasi landscape.',
                    'paper_size' => '9.5x11_2',
                    'orientation' => 'L',
                    'margins' => ['top' => 5, 'bottom' => 5, 'left' => 8, 'right' => 8],
                    'header_config' => [
                        'custom_title' => 'KARTU STOK PERSEDIAAN (HALF CONTINUOUS)',
                        'show_logo' => false,
                        'show_company_info' => true,
                        'show_metadata' => true,
                        'show_product_card' => true,
                        'show_kpi_summary' => false,
                        'metadata_subtitle' => 'Laporan Mutasi Barang',
                    ],
                    'columns_config' => [
                        ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                        ['key' => 'date', 'label' => 'TANGGAL', 'width_pct' => 10, 'align' => 'center', 'visible' => true],
                        ['key' => 'reference', 'label' => 'NO. REF', 'width_pct' => 18, 'align' => 'left', 'visible' => true],
                        ['key' => 'type', 'label' => 'TIPE', 'width_pct' => 14, 'align' => 'left', 'visible' => true],
                        ['key' => 'branch', 'label' => 'CABANG', 'width_pct' => 16, 'align' => 'left', 'visible' => true],
                        ['key' => 'in', 'label' => 'MASUK', 'width_pct' => 12, 'align' => 'center', 'visible' => true],
                        ['key' => 'out', 'label' => 'KELUAR', 'width_pct' => 12, 'align' => 'center', 'visible' => true],
                        ['key' => 'balance', 'label' => 'SALDO', 'width_pct' => 14, 'align' => 'right', 'visible' => true],
                        ['key' => 'unit_cost', 'label' => 'UNIT COST', 'width_pct' => 0, 'align' => 'right', 'visible' => false],
                        ['key' => 'tx_value', 'label' => 'NILAI MUTASI', 'width_pct' => 0, 'align' => 'right', 'visible' => false],
                        ['key' => 'balance_value', 'label' => 'VALUASI AKHIR', 'width_pct' => 0, 'align' => 'right', 'visible' => false],
                    ],
                    'footer_config' => [
                        'show_signatures' => true,
                        'company_stamp' => ['image_path' => null, 'width' => 26, 'opacity' => 0.85],
                        'signatures' => [
                            ['title' => 'Petugas Gudang,', 'subtitle' => 'Logistik', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -8, 'stamp_size' => 26, 'signature_image' => null, 'signature_width' => 35, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                            ['title' => 'Kepala Gudang,', 'subtitle' => 'Verifikator', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -8, 'stamp_size' => 26, 'signature_image' => null, 'signature_width' => 35, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ],
                        'custom_notes' => 'Catatan: Continuous Form 9.5" x 11/2".',
                    ],
                    'styling_config' => [
                        'theme' => 'ink_saver',
                        'font_size' => 6.5,
                        'border_width' => 0.08,
                        'border_color' => '#333333',
                    ],
                    'is_default' => false,
                    'is_active' => true,
                ];
            }

            // Standard: Format Standar Kartu Stok (Lengkap 11 Kolom + Valuasi HPP)
            return [
                'module' => 'stock_card',
                'name' => 'Format Standar Kartu Stok (Lengkap + Valuasi HPP)',
                'description' => 'Format komprehensif 11 kolom memuat riwayat kuantitas fisik, harga pokok per unit (HPP), dan akumulasi valuasi persediaan.',
                'paper_size' => 'A4',
                'orientation' => 'L',
                'margins' => ['top' => 8, 'bottom' => 8, 'left' => 10, 'right' => 10],
                'header_config' => [
                    'custom_title' => 'KARTU STOK PERSEDIAAN',
                    'show_logo' => false,
                    'show_company_info' => true,
                    'show_metadata' => true,
                    'show_product_card' => true,
                    'show_kpi_summary' => true,
                    'metadata_subtitle' => 'Laporan Riwayat Mutasi Arus Barang & Valuasi Persediaan',
                ],
                'columns_config' => [
                    ['key' => 'no', 'label' => 'NO', 'width_pct' => 4, 'align' => 'center', 'visible' => true],
                    ['key' => 'date', 'label' => 'TANGGAL', 'width_pct' => 8, 'align' => 'center', 'visible' => true],
                    ['key' => 'reference', 'label' => 'NO. REFERENSI', 'width_pct' => 13, 'align' => 'left', 'visible' => true],
                    ['key' => 'type', 'label' => 'TIPE TRANSAKSI', 'width_pct' => 11, 'align' => 'left', 'visible' => true],
                    ['key' => 'branch', 'label' => 'GUDANG / CABANG', 'width_pct' => 12, 'align' => 'left', 'visible' => true],
                    ['key' => 'in', 'label' => 'MASUK', 'width_pct' => 7, 'align' => 'center', 'visible' => true],
                    ['key' => 'out', 'label' => 'KELUAR', 'width_pct' => 7, 'align' => 'center', 'visible' => true],
                    ['key' => 'balance', 'label' => 'SALDO QTY', 'width_pct' => 8, 'align' => 'right', 'visible' => true],
                    ['key' => 'unit_cost', 'label' => 'UNIT COST', 'width_pct' => 9, 'align' => 'right', 'visible' => true],
                    ['key' => 'tx_value', 'label' => 'NILAI MUTASI', 'width_pct' => 9, 'align' => 'right', 'visible' => true],
                    ['key' => 'balance_value', 'label' => 'VALUASI AKHIR', 'width_pct' => 12, 'align' => 'right', 'visible' => true],
                ],
                'footer_config' => [
                    'show_signatures' => true,
                    'company_stamp' => [
                        'image_path' => null,
                        'width' => 28,
                        'opacity' => 0.85,
                    ],
                    'signatures' => [
                        ['title' => 'Dibuat Oleh,', 'subtitle' => 'Petugas Gudang / Logistik', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ['title' => 'Diperiksa Oleh,', 'subtitle' => 'Supervisor / Auditor Internal', 'has_stamp' => false, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                        ['title' => 'Diketahui Oleh,', 'subtitle' => 'Manajer Operasional / Pimpinan', 'has_stamp' => true, 'stamp_offset_x' => 0, 'stamp_offset_y' => -10, 'stamp_size' => 28, 'signature_image' => null, 'signature_width' => 38, 'signature_offset_x' => 0, 'signature_offset_y' => 0],
                    ],
                    'custom_notes' => '',
                ],
                'styling_config' => [
                    'theme' => 'ink_saver',
                    'font_size' => 7.2,
                    'border_width' => 0.08,
                    'border_color' => '#333333',
                ],
                'is_default' => true,
                'is_active' => true,
            ];
        }

        return [];
    }

    /**
     * Ensure default templates exist for a given module.
     */
    public function ensureDefaultTemplates(string $module = 'stock_opname'): void
    {
        $builtInVariants = [
            'stock_opname' => ['standard', 'blind_count', 'cf_9.5x11', 'cf_9.5x11_2'],
            'stock_card' => ['standard', 'physical_only', 'cf_9.5x11', 'cf_9.5x11_2'],
        ];

        if (isset($builtInVariants[$module])) {
            foreach ($builtInVariants[$module] as $variantKey) {
                $templateData = $this->getDefaultTemplateData($module, $variantKey);
                if (!empty($templateData)) {
                    $exists = PrintTemplate::where('module', $module)
                        ->where('name', $templateData['name'])
                        ->exists();
                    if (!$exists) {
                        PrintTemplate::create($templateData);
                    }
                }
            }
        }
    }

    /**
     * Get templates list for a module.
     */
    public function getTemplatesForModule(string $module): Collection
    {
        $this->ensureDefaultTemplates($module);
        return PrintTemplate::where('module', $module)
            ->orderBy('is_default', 'desc')
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Get active template for a module (by ID or default).
     */
    public function getTemplateForModule(string $module, ?int $templateId = null): PrintTemplate
    {
        $this->ensureDefaultTemplates($module);

        if ($templateId) {
            $template = PrintTemplate::where('module', $module)
                ->where('id', $templateId)
                ->first();
            if ($template) {
                return $template;
            }
        }

        // Return default template
        $default = PrintTemplate::where('module', $module)
            ->where('is_default', true)
            ->first();

        if ($default) {
            return $default;
        }

        // Fallback to first available
        return PrintTemplate::where('module', $module)->firstOrFail();
    }
}
