<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\FixedAsset;
use App\Services\AssetDepreciationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AssetDepreciationController extends Controller implements HasMiddleware
{
    protected $depreciationService;

    public function __construct(AssetDepreciationService $depreciationService)
    {
        $this->depreciationService = $depreciationService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-fixed-assets', only: ['review', 'showHistory']),
            new Middleware('can:edit-fixed-assets', only: ['run', 'dispose']),
        ];
    }

    /**
     * Tampilkan halaman review penyusutan bulanan (Draft / Simulation)
     */
    public function review(Request $request)
    {
        $periodString = $request->input('period', Carbon::now()->format('Y-m'));
        $period = Carbon::createFromFormat('Y-m', $periodString)->startOfMonth();

        // Ambil data dry-run dari service
        $simulations = $this->depreciationService->runDepreciation($period, true);

        // Ambil list periode 12 bulan terakhir untuk dropdown
        $periods = [];
        for ($i = 0; $i < 12; $i++) {
            $p = Carbon::now()->subMonths($i);
            $periods[] = [
                'value' => $p->format('Y-m'),
                'label' => $p->format('F Y')
            ];
        }

        return Inertia::render('FixedAssets/DepreciationReview', [
            'simulations' => $simulations,
            'selectedPeriod' => $period->format('Y-m'),
            'periods' => $periods,
            'summary' => [
                'total_assets' => count($simulations),
                'total_amount' => collect($simulations)->sum('amount'),
            ]
        ]);
    }

    /**
     * Eksekusi penyusutan dan posting jurnal
     */
    public function run(Request $request)
    {
        $request->validate([
            'period' => 'required|date_format:Y-m',
        ]);

        $period = Carbon::createFromFormat('Y-m', $request->period)->startOfMonth();

        try {
            // Jalankan tanpa mode simulasi
            $results = $this->depreciationService->runDepreciation($period, false);
            
            return redirect()->back()->with('success', count($results) . ' aset berhasil disusutkan untuk periode ' . $period->format('F Y'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memproses penyusutan: ' . $e->getMessage());
        }
    }

    /**
     * Halaman detail History Penyusutan sebuah aset
     */
    public function showHistory($id)
    {
        $asset = FixedAsset::with(['depreciations' => function($q) {
            $q->orderBy('depreciation_date', 'desc');
        }, 'assetAccount', 'accumulatedDepreciationAccount'])->findOrFail($id);

        return Inertia::render('FixedAssets/Show', [
            'asset' => $asset
        ]);
    }

    /**
     * Jual / Hapus Aset (Disposal)
     */
    public function dispose(Request $request, $id)
    {
        $asset = FixedAsset::findOrFail($id);

        if ($asset->status !== 'active') {
            return redirect()->back()->with('error', 'Hanya aset aktif yang dapat dilepas.');
        }

        $validated = $request->validate([
            'disposal_date' => 'required|date',
            'disposal_price' => 'required|numeric|min:0',
            'disposal_notes' => 'nullable|string',
        ]);

        try {
            $this->depreciationService->disposeAsset(
                $asset,
                $validated['disposal_date'],
                $validated['disposal_price'],
                $validated['disposal_notes']
            );

            return redirect()->route('admin.fixed-assets.index')->with('success', 'Aset berhasil dilepas (Disposal). Jurnal laba/rugi telah dicatat.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memproses disposal: ' . $e->getMessage());
        }
    }
}
