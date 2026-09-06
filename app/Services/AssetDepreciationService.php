<?php

namespace App\Services;

use App\Models\FixedAsset;
use App\Models\Depreciation;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\AccountingService;
use Exception;

class AssetDepreciationService
{
    protected $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * Simulasi atau Eksekusi Penyusutan untuk suatu periode (Bulan)
     */
    public function runDepreciation(Carbon $period, $isSimulation = true)
    {
        // Cari semua aset yang masih aktif dan belum full depreciated
        $assets = FixedAsset::where('status', 'active')
                    ->whereColumn('current_book_value', '>', 'salvage_value')
                    ->get();
                    
        $policy = Setting::where('key', 'depreciation_start_policy')->value('value') ?? 'full_month_from_acquisition';

        $results = [];

        foreach ($assets as $asset) {
            $startDate = $asset->placed_in_service_date ? Carbon::parse($asset->placed_in_service_date) : Carbon::parse($asset->purchase_date);
            
            // Cek apakah aset sudah mulai disusutkan di bulan ini berdasarkan policy
            if (!$this->isEligibleForDepreciation($startDate, $period, $policy)) {
                continue;
            }

            // Jika periode penyusutan sudah pernah dilakukan bulan ini, skip (idempotency)
            $alreadyDepreciated = Depreciation::where('fixed_asset_id', $asset->asset_id)
                                    ->whereYear('depreciation_date', $period->year)
                                    ->whereMonth('depreciation_date', $period->month)
                                    ->exists();
            if ($alreadyDepreciated) {
                continue;
            }

            $depreciationAmount = $this->calculateDepreciation($asset, $period, $startDate, $policy);
            
            if ($depreciationAmount <= 0) {
                continue;
            }

            $results[] = [
                'asset' => $asset,
                'amount' => $depreciationAmount,
            ];

            if (!$isSimulation) {
                $this->executeDepreciation($asset, $depreciationAmount, $period);
            }
        }

        return $results;
    }

    protected function isEligibleForDepreciation(Carbon $startDate, Carbon $period, $policy)
    {
        // Pastikan periode tidak sebelum bulan start
        if ($period->copy()->endOfMonth()->lt($startDate->copy()->startOfMonth())) {
            return false;
        }

        if ($period->year === $startDate->year && $period->month === $startDate->month) {
            if ($policy === 'next_month') {
                return false;
            }
            if ($policy === 'cutoff_15' && $startDate->day > 15) {
                return false;
            }
        }

        return true;
    }

    protected function calculateDepreciation(FixedAsset $asset, Carbon $period, Carbon $startDate, $policy)
    {
        $depreciableBase = $asset->purchase_cost - $asset->salvage_value;
        if ($depreciableBase <= 0 || $asset->useful_life_months <= 0) {
            return 0;
        }

        $monthlyAmount = 0;

        if ($asset->depreciation_method === 'straight_line') {
            $monthlyAmount = $depreciableBase / $asset->useful_life_months;
        } elseif ($asset->depreciation_method === 'double_declining') {
            // Double declining rate = (2 / useful_life_months) 
            $rate = 2 / $asset->useful_life_months;
            $monthlyAmount = ($asset->current_book_value - $asset->salvage_value) * $rate;
        }

        // Prorata on the first month
        if ($period->year === $startDate->year && $period->month === $startDate->month && $policy === 'prorated_daily') {
            $daysInMonth = $period->daysInMonth;
            $daysUsed = $daysInMonth - $startDate->day + 1;
            $monthlyAmount = $monthlyAmount * ($daysUsed / $daysInMonth);
        }

        // Jangan sampai menyusutkan di bawah nilai residu
        $availableToDepreciate = $asset->current_book_value - $asset->salvage_value;
        if ($monthlyAmount > $availableToDepreciate) {
            $monthlyAmount = $availableToDepreciate;
        }

        return round($monthlyAmount, 2);
    }

    protected function executeDepreciation(FixedAsset $asset, $amount, Carbon $period)
    {
        DB::transaction(function () use ($asset, $amount, $period) {
            $journalGroupId = "DEP-{$period->format('Ym')}-{$asset->asset_id}";
            
            $depreciation = Depreciation::create([
                'fixed_asset_id' => $asset->asset_id,
                'depreciation_date' => $period->copy()->endOfMonth(),
                'amount' => $amount,
                'journal_group_id' => $journalGroupId,
                'branch_id' => $asset->branch_id,
            ]);

            $asset->current_book_value -= $amount;
            $asset->save();

            // Journal entries
            $debitEntries = [
                [$asset->depreciation_expense_account_id, $amount]
            ];
            $creditEntries = [
                [$asset->accumulated_depreciation_account_id, $amount]
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                $period->copy()->endOfMonth(),
                "Penyusutan Aset: {$asset->asset_name} periode {$period->format('F Y')}",
                $debitEntries,
                $creditEntries,
                $asset,
                null
            );
        });
    }

    public function disposeAsset(FixedAsset $asset, $disposalDate, $disposalPrice, $notes)
    {
        return DB::transaction(function () use ($asset, $disposalDate, $disposalPrice, $notes) {
            $bookValue = $asset->current_book_value;
            $gainLoss = $disposalPrice - $bookValue;

            $asset->update([
                'status' => 'sold',
                'disposal_date' => $disposalDate,
                'disposal_price' => $disposalPrice,
                'disposal_notes' => $notes
            ]);

            $journalGroupId = "DISPOSE-{$asset->asset_id}";
            
            $debits = [];
            $credits = [];

            // 1. Akui Kas (jika ada penjualan)
            if ($disposalPrice > 0) {
                if (!$asset->cash_bank_account_id) {
                    throw new Exception("Akun Kas/Bank untuk penerimaan aset belum disetting pada aset ini.");
                }
                $debits[] = [$asset->cash_bank_account_id, $disposalPrice];
            }

            // 2. Balik Akumulasi Penyusutan (Debit)
            $accumulatedDepreciation = $asset->purchase_cost - $bookValue;
            if ($accumulatedDepreciation > 0) {
                $debits[] = [$asset->accumulated_depreciation_account_id, $accumulatedDepreciation];
            }

            // 3. Balik Nilai Perolehan Aset (Kredit)
            $credits[] = [$asset->fixed_asset_account_id, $asset->purchase_cost];

            // 4. Akui Laba / Rugi
            if ($gainLoss > 0) {
                // Gain = Kredit
                $gainAccountId = Setting::where('key', 'acct_default_asset_disposal_gain')->value('value');
                if (!$gainAccountId) throw new Exception("Akun Laba Pelepasan Aset belum disetting.");
                $credits[] = [$gainAccountId, $gainLoss];
            } elseif ($gainLoss < 0) {
                // Loss = Debit
                $lossAccountId = Setting::where('key', 'acct_default_asset_disposal_loss')->value('value');
                if (!$lossAccountId) throw new Exception("Akun Rugi Pelepasan Aset belum disetting.");
                $debits[] = [$lossAccountId, abs($gainLoss)];
            }

            $this->accountingService->postJournal(
                $journalGroupId,
                $disposalDate,
                "Pelepasan Aset: {$asset->asset_name}",
                $debits,
                $credits,
                $asset,
                null
            );

            return $asset;
        });
    }
}
