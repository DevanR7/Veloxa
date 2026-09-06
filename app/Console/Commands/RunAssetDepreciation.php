<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AssetDepreciationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RunAssetDepreciation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'asset:run-depreciation {period?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate draft simulasi penyusutan aset tetap per bulan';

    /**
     * Execute the console command.
     */
    public function handle(AssetDepreciationService $depreciationService)
    {
        $periodArg = $this->argument('period');
        $period = $periodArg ? Carbon::createFromFormat('Y-m', $periodArg)->startOfMonth() : Carbon::now()->startOfMonth();

        $this->info("Menyiapkan simulasi penyusutan untuk periode: " . $period->format('F Y'));

        try {
            // Mode true = simulasi/dry-run, tidak post jurnal
            $simulations = $depreciationService->runDepreciation($period, true);
            
            $totalAssets = count($simulations);
            $totalAmount = collect($simulations)->sum('amount');
            
            $this->info("Ditemukan {$totalAssets} aset yang siap disusutkan.");
            $this->info("Estimasi total beban penyusutan: Rp " . number_format($totalAmount, 2, ',', '.'));
            
            Log::info("Cron: Draft penyusutan aset untuk {$period->format('Y-m')} telah dihitung.", [
                'total_assets' => $totalAssets,
                'total_amount' => $totalAmount
            ]);

            $this->info("Draft berhasil dihitung. Silakan review dan Post melalui Dashboard Admin.");

        } catch (\Exception $e) {
            $this->error("Terjadi kesalahan: " . $e->getMessage());
            Log::error("Cron Asset Depreciation Error: " . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
