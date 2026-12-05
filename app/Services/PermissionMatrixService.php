<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionMatrixService
{
    /**
     * Mengelompokkan seluruh permission ke dalam 10 Domain Bisnis ERP & Modul Spesifik
     * sesuai panduan arsitektur sistem di design.md
     */
    public function getGroupedPermissions(): array
    {
        $permissions = Permission::orderBy('name')->get();

        $domainDefinitions = [
            'system' => [
                'label' => 'Sistem & Pengaturan',
                'icon' => 'Settings',
                'modules' => [
                    'users' => ['label' => 'Pengguna Internal (Users)', 'pattern' => '/(^|-)(view|create|edit|delete)-users$/'],
                    'roles' => ['label' => 'Peran & Hak Akses (Roles)', 'pattern' => '/roles$/'],
                    'settings' => ['label' => 'Pengaturan Umum', 'pattern' => '/settings$/'],
                    'audit_logs' => ['label' => 'Log Audit Sistem', 'pattern' => '/audit-logs$/'],
                    'backups' => ['label' => 'Cadangan Basis Data (Backups)', 'pattern' => '/backups$/'],
                    'data_migration' => ['label' => 'Migrasi Data', 'pattern' => '/data-migration$/'],
                    'print_templates' => ['label' => 'Template Cetak', 'pattern' => '/print-templates$/'],
                    'company_gallery' => ['label' => 'Galeri Perusahaan', 'pattern' => '/company-gallery$/'],
                ]
            ],
            'master' => [
                'label' => 'Master Data',
                'icon' => 'Database',
                'modules' => [
                    'branches' => ['label' => 'Cabang', 'pattern' => '/branches$/'],
                    'currencies' => ['label' => 'Mata Uang', 'pattern' => '/currencies$/'],
                    'units' => ['label' => 'Satuan Barang', 'pattern' => '/units$/'],
                    'taxes' => ['label' => 'Tarif Pajak', 'pattern' => '/taxes$/'],
                    'payment_methods' => ['label' => 'Metode Pembayaran', 'pattern' => '/payment-methods$/'],
                    'categories' => ['label' => 'Kategori Produk', 'pattern' => '/categories$/'],
                    'brands' => ['label' => 'Merek / Brand', 'pattern' => '/brands$/'],
                    'products' => ['label' => 'Katalog Produk', 'pattern' => '/-products$/'],
                    'product_reviews' => ['label' => 'Ulasan Produk', 'pattern' => '/product-reviews$/'],
                ]
            ],
            'crm' => [
                'label' => 'Klien & CRM',
                'icon' => 'Users',
                'modules' => [
                    'clients' => ['label' => 'Data Klien', 'pattern' => '/-clients$/'],
                    'client_users' => ['label' => 'Akun Pengguna Klien', 'pattern' => '/client-users$/'],
                    'announcements' => ['label' => 'Pengumuman', 'pattern' => '/announcements$/'],
                    'leads' => ['label' => 'Prospek / Leads', 'pattern' => '/leads$/'],
                    'projects' => ['label' => 'Proyek', 'pattern' => '/projects$/'],
                ]
            ],
            'sales' => [
                'label' => 'Penjualan & Logistik',
                'icon' => 'ShoppingCart',
                'modules' => [
                    'client_orders' => ['label' => 'Pesanan Klien (Client Orders)', 'pattern' => '/client-orders$/'],
                    'order_change_requests' => ['label' => 'Perubahan Pesanan (OCR)', 'pattern' => '/order-change-requests$/'],
                    'sales_orders' => ['label' => 'Pesanan Penjualan (SO)', 'pattern' => '/sales-orders$/'],
                    'sales_commissions' => ['label' => 'Komisi Penjualan', 'pattern' => '/sales-commissions$/'],
                    'delivery_orders' => ['label' => 'Surat Jalan (DO)', 'pattern' => '/delivery-orders$/'],
                    'invoices' => ['label' => 'Faktur Penjualan (Invoice)', 'pattern' => '/-invoices$/'],
                    'invoice_adjustments' => ['label' => 'Penyesuaian Faktur', 'pattern' => '/invoice-adjustments$/'],
                    'invoice_returns' => ['label' => 'Retur Faktur', 'pattern' => '/invoice-returns$/'],
                    'single_payments' => ['label' => 'Pembayaran Tunggal', 'pattern' => '/single-payments$/'],
                    'bulk_payments' => ['label' => 'Pembayaran Massal', 'pattern' => '/bulk-payments$/'],
                    'payment_clearance' => ['label' => 'Kliring Pembayaran', 'pattern' => '/payment-clearance$/'],
                ]
            ],
            'purchasing' => [
                'label' => 'Pembelian & Vendor',
                'icon' => 'Truck',
                'modules' => [
                    'suppliers' => ['label' => 'Pemasok (Suppliers)', 'pattern' => '/suppliers$/'],
                    'purchase_orders' => ['label' => 'Pesanan Pembelian (PO)', 'pattern' => '/purchase-orders$/'],
                    'purchase_adjustments' => ['label' => 'Penyesuaian Pembelian', 'pattern' => '/purchase-adjustments$/'],
                    'purchase_returns' => ['label' => 'Retur Pembelian', 'pattern' => '/purchase-returns$/'],
                ]
            ],
            'inventory' => [
                'label' => 'Inventaris & Gudang',
                'icon' => 'Package',
                'modules' => [
                    'stock_transfers' => ['label' => 'Mutasi Barang (Transfer Stok)', 'pattern' => '/stock-transfers$/'],
                    'stock_opnames' => ['label' => 'Stok Opname', 'pattern' => '/stock-opnames$/'],
                ]
            ],
            'accounting' => [
                'label' => 'Keuangan & Akuntansi',
                'icon' => 'Landmark',
                'modules' => [
                    'bank_accounts' => ['label' => 'Rekening Bank Perusahaan', 'pattern' => '/bank-accounts$/'],
                    'bank_reconciliations' => ['label' => 'Rekonsiliasi Bank', 'pattern' => '/bank-reconciliations$/'],
                    'internal_transfers' => ['label' => 'Transfer Kas Internal', 'pattern' => '/internal-transfers$/'],
                    'expenses' => ['label' => 'Biaya Operasional (Expenses)', 'pattern' => '/expenses$/'],
                    'fixed_assets' => ['label' => 'Aset Tetap', 'pattern' => '/fixed-assets$/'],
                    'loans' => ['label' => 'Pinjaman (Loans)', 'pattern' => '/loans$/'],
                    'equity' => ['label' => 'Transaksi Ekuitas', 'pattern' => '/equity-transactions$/'],
                    'cost_centers' => ['label' => 'Pusat Biaya (Cost Centers)', 'pattern' => '/cost-centers$/'],
                    'budgets' => ['label' => 'Anggaran (Budgets)', 'pattern' => '/budgets$/'],
                    'chart_of_accounts' => ['label' => 'Bagan Akun (COA)', 'pattern' => '/chart-of-accounts$/'],
                    'manual_journals' => ['label' => 'Jurnal Manual', 'pattern' => '/manual-journals$/'],
                    'recurring_journals' => ['label' => 'Jurnal Berulang', 'pattern' => '/recurring-journals$/'],
                    'general_ledger' => ['label' => 'Buku Besar', 'pattern' => '/general-ledger$/'],
                    'closing_book' => ['label' => 'Tutup Buku Akuntansi', 'pattern' => '/closing-book$/'],
                ]
            ],
            'hr' => [
                'label' => 'SDM & Presensi',
                'icon' => 'Briefcase',
                'modules' => [
                    'departments' => ['label' => 'Departemen', 'pattern' => '/departments$/'],
                    'job_titles' => ['label' => 'Jabatan (Job Titles)', 'pattern' => '/job-titles$/'],
                    'employees' => ['label' => 'Data Karyawan', 'pattern' => '/-employees$/'],
                    'employee_contracts' => ['label' => 'Kontrak Kerja Karyawan', 'pattern' => '/employee-contracts$/'],
                    'shifts' => ['label' => 'Shift Kerja', 'pattern' => '/shifts$/'],
                    'presence_schedules' => ['label' => 'Jadwal Presensi', 'pattern' => '/presence-schedules$/'],
                    'presence_sessions' => ['label' => 'Sesi Presensi', 'pattern' => '/presence-sessions$/'],
                    'presence_logs' => ['label' => 'Log Kehadiran', 'pattern' => '/presence-logs$/'],
                    'my_presences' => ['label' => 'Presensi Mandiri', 'pattern' => '/my-presences$/'],
                    'overtime' => ['label' => 'Lembur (Overtime)', 'pattern' => '/overtime-requests$/'],
                    'leaves' => ['label' => 'Pengajuan & Tipe Cuti', 'pattern' => '/leaves$/'],
                    'payroll' => ['label' => 'Penggajian (Payroll)', 'pattern' => '/payroll$/'],
                    'reimbursements' => ['label' => 'Klaim & Reimbursement', 'pattern' => '/reimbursements$/'],
                ]
            ],
            'manufacturing' => [
                'label' => 'Manufaktur & Produksi',
                'icon' => 'Hammer',
                'modules' => [
                    'boms' => ['label' => 'Bill of Materials (BOM)', 'pattern' => '/boms$/'],
                    'production_orders' => ['label' => 'Perintah Produksi (PO)', 'pattern' => '/production-orders$/'],
                ]
            ],
            'reports' => [
                'label' => 'Dashboard & Laporan',
                'icon' => 'BarChart3',
                'modules' => [
                    'dashboards' => ['label' => 'Dashboard Metrik', 'pattern' => '/^view-dashboard/'],
                    'reports' => ['label' => 'Laporan Bisnis & Keuangan', 'pattern' => '/view-reports$/'],
                ]
            ],
        ];

        $actionLabels = [
            'view' => 'Lihat Data',
            'create' => 'Tambah / Buat',
            'edit' => 'Ubah / Edit',
            'update' => 'Perbarui',
            'delete' => 'Hapus / Arsip',
            'destroy' => 'Hapus Data',
            'restore' => 'Pulihkan Data',
            'force-delete' => 'Hapus Permanen',
            'approve' => 'Setujui (Approve)',
            'reject' => 'Tolak (Reject)',
            'cancel' => 'Batalkan',
            'void' => 'Batalkan (Void)',
            'submit' => 'Ajukan',
            'revert' => 'Tarik ke Draf',
            'process' => 'Proses Transaksi',
            'post' => 'Posting',
            'receive' => 'Terima Barang',
            'pay' => 'Bayar Tagihan',
            'generate' => 'Generate Data',
            'manage' => 'Kelola Penuh',
            'toggle' => 'Ubah Status',
            'convert' => 'Konversi',
            'mark' => 'Tandai Selesai',
            'reorganize' => 'Reorganisasi Nomor',
            'request' => 'Minta Persetujuan',
            'withdraw' => 'Tarik Pengajuan',
        ];

        $grouped = [];

        foreach ($domainDefinitions as $dKey => $dVal) {
            $grouped[$dKey] = [
                'key' => $dKey,
                'label' => $dVal['label'],
                'icon' => $dVal['icon'],
                'total_permissions' => 0,
                'modules' => [],
            ];
            foreach ($dVal['modules'] as $mKey => $mVal) {
                $grouped[$dKey]['modules'][$mKey] = [
                    'key' => $mKey,
                    'label' => $mVal['label'],
                    'permissions' => []
                ];
            }
        }

        foreach ($permissions as $perm) {
            $pName = $perm->name;
            $found = false;

            foreach ($domainDefinitions as $dKey => $dVal) {
                foreach ($dVal['modules'] as $mKey => $mVal) {
                    if (preg_match($mVal['pattern'], $pName)) {
                        $firstWord = explode('-', $pName)[0];
                        $action = $firstWord;
                        if (str_starts_with($pName, 'request-approval')) $action = 'request';
                        elseif (str_starts_with($pName, 'cancel-approval')) $action = 'cancel';
                        elseif (str_starts_with($pName, 'withdraw-approval')) $action = 'withdraw';
                        elseif (str_starts_with($pName, 'mark-paid')) $action = 'pay';
                        elseif (str_starts_with($pName, 'update-stage')) $action = 'edit';
                        elseif (str_starts_with($pName, 'toggle-status')) $action = 'toggle';

                        $label = $actionLabels[$action] ?? ucwords(str_replace('-', ' ', $pName));

                        $grouped[$dKey]['modules'][$mKey]['permissions'][] = [
                            'id' => $perm->id,
                            'name' => $pName,
                            'action' => $action,
                            'label' => $label,
                        ];
                        $grouped[$dKey]['total_permissions']++;
                        $found = true;
                        break 2;
                    }
                }
            }
        }

        $result = [];
        foreach ($grouped as $domain) {
            $moduleList = [];
            foreach ($domain['modules'] as $module) {
                if (!empty($module['permissions'])) {
                    $moduleList[] = $module;
                }
            }
            $domain['modules'] = $moduleList;
            if (!empty($domain['modules'])) {
                $result[] = $domain;
            }
        }

        return $result;
    }

    /**
     * Mengambil mapping role ke daftar nama permissions yang dimilikinya
     * Bentuk: ['administrator' => ['view-users', ...], 'manager-sales' => [...]]
     */
    public function getRolePermissionsMap(): array
    {
        $roles = Role::with('permissions')->get();
        $map = [];
        foreach ($roles as $role) {
            $map[$role->name] = $role->permissions->pluck('name')->values()->all();
        }
        return $map;
    }
}
