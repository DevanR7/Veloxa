<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller implements HasMiddleware
{   
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-audit-logs', only: ['index']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = AuditLog::with('user'); 

        // 1. Filter User
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        
        // Filter User Type (Admin vs Client)
        if ($request->filled('user_type')) {
            $query->where('user_type', $request->user_type);
        }

        // 2. Filter Action
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        
        // 3. Filter Tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // 4. Filter Subject Type
        if ($request->filled('subject_type')) {
            $query->where('subject_type', $request->subject_type);
        }

        // withQueryString() memastikan filter tetap ada saat pindah halaman paginasi
        // Ambil angka dari parameter 'per_page', jika tidak ada maka default-nya 20
        $perPage = $request->input('per_page', 20);
        $logs = $query->latest()->paginate($perPage)->withQueryString();

        // Data untuk Dropdown User (Format khusus untuk PrimeVue)
        $adminUsers = User::select((new User())->getKeyName(), 'full_name')
            ->orderBy('full_name')
            ->get()
            ->map(fn($user) => [
                'label' => 'Admin: ' . $user->full_name, 
                'value' => $user->getKey()
            ]);
            
        $clientUsers = \App\Models\ClientUser::select('client_user_id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn($user) => [
                'label' => 'Klien: ' . $user->name, 
                'value' => $user->client_user_id
            ]);
            
        $users = $adminUsers->merge($clientUsers)->values();

        // Memetakan Nama Model ke format PrimeVue Dropdown
        $subjects = collect([
            'App\Models\Invoice' => 'Sales Invoice',
            'App\Models\PurchaseOrder' => 'Purchase Order',
            'App\Models\ClientOrder' => 'Pesanan Klien (Online)',
            'App\Models\OrderChangeRequest' => 'Revisi Pesanan',
            'App\Models\Product' => 'Produk',
            'App\Models\Client' => 'Perusahaan Klien',
            'App\Models\ClientUser' => 'User Klien',
            'App\Models\Supplier' => 'Supplier',
            'App\Models\Payment' => 'Pembayaran (Sales)',
            'App\Models\BulkInvoicePayment' => 'Pembayaran Massal (Sales)',
            'App\Models\PurchaseOrderPayment' => 'Pembayaran (Purchase)',
            'App\Models\BulkPurchasePayment' => 'Pembayaran Massal (Purchase)',
            'App\Models\Expense' => 'Pengeluaran',
            'App\Models\User' => 'User System',
            'App\Models\StockOpname' => 'Stock Opname',
            'App\Models\Announcement' => 'Pengumuman',
            'App\Models\Loan' => 'Pinjaman',
            'App\Models\FixedAsset' => 'Aset Tetap',
            'App\Models\EquityTransaction' => 'Transaksi Modal',
            'App\Models\Employee' => 'Karyawan',
            'App\Models\Currency' => 'Mata Uang',
        ])->map(fn($label, $value) => ['label' => $label, 'value' => $value])->values();

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'users' => $users,
            'subjects' => $subjects,
            'filters' => $request->only(['user_id', 'user_type', 'action', 'start_date', 'end_date', 'subject_type'])
        ]);
    }
}
