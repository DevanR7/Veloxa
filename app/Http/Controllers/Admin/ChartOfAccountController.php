<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class ChartOfAccountController extends Controller implements HasMiddleware
{
    /**
     * Pendaftaran Middleware untuk mengatur hak akses tiap fungsi.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-chart-of-accounts', only: ['index']),
            new Middleware('can:create-chart-of-accounts', only: ['create', 'store']),
            new Middleware('can:edit-chart-of-accounts', only: ['edit', 'update']),
            new Middleware('can:delete-chart-of-accounts', only: ['destroy']),
        ];
    }

    /**
     * [INDEX] Menampilkan daftar Bagan Akun.
     * Menggunakan fungsi rekursif untuk mengurutkan akun berdasarkan hirarki (Induk > Anak).
     */
    public function index(): View
    {
        // 1. Ambil semua akun diurutkan berdasarkan nomor akun
        $allAccounts = ChartOfAccount::orderBy('account_number', 'asc')->get();

        $flattenedAccounts = collect();

        /**
         * 2. Fungsi Rekursif: Menyusun urutan akun agar anak mengikuti induknya.
         * @param int|null $parentId ID akun induk yang dicari anak-anaknya
         * @param int $depth Tingkat kedalaman (0 = Induk Utama)
         * @param array $path Jalur ID dari atas sampai bawah
         */
        $buildTree = function($parentId, $depth, $path = []) use (&$buildTree, $allAccounts, &$flattenedAccounts) {
            // Cari semua akun yang merupakan anak dari $parentId
            $children = $allAccounts->where('parent_account_id', $parentId);
            
            foreach ($children as $child) {
                // Tambahkan informasi kedalaman untuk style indentasi di View
                $child->depth = $depth;
                $child->ancestors = $path;
                
                // Cek apakah akun ini masih punya anak lagi di bawahnya
                $child->has_children = $allAccounts->where('parent_account_id', $child->account_id)->isNotEmpty();
                
                // Masukkan ke koleksi hasil akhir
                $flattenedAccounts->push($child);
                
                // Cari anak dari akun ini (rekursif ke tingkat lebih dalam)
                $currentPath = array_merge($path, [$child->account_id]);
                $buildTree($child->account_id, $depth + 1, $currentPath);
            }
        };

        // Jalankan fungsi mulai dari akun paling atas (yang tidak punya parent)
        $buildTree(null, 0);

        return view('admin.chart_of_accounts.index', ['accounts' => $flattenedAccounts]);
    }

    public function create(): View
    {
        $parentAccounts = ChartOfAccount::orderBy('account_number', 'asc')->get();
        $accountTypes = ['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'];
        $normalBalances = ['Debit', 'Kredit'];

        return view('admin.chart_of_accounts.create', compact('parentAccounts', 'accountTypes', 'normalBalances'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_number' => 'required|string|max:20|unique:chart_of_accounts,account_number',
            'account_name' => 'required|string|max:255',
            'account_type' => ['required', Rule::in(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'])],
            'normal_balance' => ['required', Rule::in(['Debit', 'Kredit'])],
            'parent_account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['parent_account_id'] = $validated['parent_account_id'] ?? null;

        ChartOfAccount::create($validated);

        return redirect()->route('admin.chart-of-accounts.index')->with('success', 'Akun baru berhasil ditambahkan.');
    }

    public function edit(ChartOfAccount $chartOfAccount): View
    {
        $parentAccounts = ChartOfAccount::where('account_id', '!=', $chartOfAccount->account_id) 
                            ->orderBy('account_number', 'asc')
                            ->get();
        $accountTypes = ['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'];
        $normalBalances = ['Debit', 'Kredit'];

        return view('admin.chart_of_accounts.edit', compact('chartOfAccount', 'parentAccounts', 'accountTypes', 'normalBalances'));
    }

    public function update(Request $request, ChartOfAccount $chartOfAccount): RedirectResponse
    {
        $validated = $request->validate([
            'account_number' => [
                'required', 'string', 'max:20',
                Rule::unique('chart_of_accounts')->ignore($chartOfAccount->account_id, 'account_id')
            ],
            'account_name' => 'required|string|max:255',
            'account_type' => ['required', Rule::in(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'])],
            'normal_balance' => ['required', Rule::in(['Debit', 'Kredit'])],
            'parent_account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['parent_account_id'] = $validated['parent_account_id'] ?? null;
        $chartOfAccount->update($validated);

        return redirect()->route('admin.chart-of-accounts.index')->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * [DESTROY] Menghapus Akun.
     * Dilengkapi dengan 3 lapis validasi keamanan data akuntansi.
     */
    public function destroy(ChartOfAccount $chartOfAccount): RedirectResponse
    {
        // VALIDASI 1: Jangan hapus jika masih punya sub-akun (Anak)
        if ($chartOfAccount->children()->exists()) {
            return back()->with('error', 'Gagal: Akun ini tidak bisa dihapus karena memiliki sub-akun.');
        }

        // VALIDASI 2: Jangan hapus jika sudah pernah ada transaksi menggunakan akun ini
        $existsInLedger = \Illuminate\Support\Facades\DB::table('general_ledgers')
            ->where('chart_of_account_id', $chartOfAccount->account_id)
            ->exists();

        if ($existsInLedger) {
            return back()->with('error', 'Gagal: Akun ini sudah digunakan dalam transaksi jurnal. Silakan non-aktifkan saja status akunnya.');
        }

        // VALIDASI 3: Jangan hapus jika akun ini didaftarkan sebagai Akun Default di Pengaturan (Settings)
        $isDefault = \App\Models\Setting::where('value', $chartOfAccount->account_id)->exists();
        if ($isDefault) {
            return back()->with('error', 'Gagal: Akun ini digunakan sebagai Akun Default di Pengaturan Sistem.');
        }

        try {
            $chartOfAccount->delete();
            return redirect()->route('admin.chart-of-accounts.index')->with('success', 'Akun berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus akun: ' . $e->getMessage());
        }
    }
}