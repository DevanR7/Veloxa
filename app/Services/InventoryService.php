<?php

namespace App\Services;

use App\Models\ProductStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    /**
     * Records a stock movement in the inventory ledger (stock_movements).
     * 
     * @param int $productId
     * @param int|null $branchId
     * @param string $referenceType
     * @param int|null $referenceId
     * @param string|null $referenceNumber
     * @param string|null $description
     * @param float $qtyIn
     * @param float $qtyOut
     * @param float $costPerUnit
     * @param int|null $userId
     * @param string|\Carbon\Carbon $movementDate
     * @param \Illuminate\Support\Carbon|string|null $createdAt Override the created_at timestamp for historical data sync
     * @return StockMovement|null
     */
    public static function recordMovement(
        $productId, 
        $branchId, 
        $referenceType, 
        $referenceId, 
        $referenceNumber, 
        $description,
        $qtyIn = 0, 
        $qtyOut = 0, 
        $costPerUnit = 0, 
        $userId = null, 
        $movementDate = null,
        $createdAt = null
    ) {
        try {
            $movementDate = $movementDate ? \Carbon\Carbon::parse($movementDate)->toDateString() : now()->toDateString();
            
            // Get current balance after this transaction
            // Note: For historical sync, this might be tricky, but ProductStock represents current snapshot.
            // If called during normal flow, the ProductStock should have just been updated before calling this.
            // Wait, we need to ensure this is called AFTER the ProductStock has been updated.
            $stockRecord = ProductStock::where('product_id', $productId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->first();
                
            $balanceAfter = $stockRecord ? $stockRecord->stock_quantity : 0;

            $movementData = [
                'branch_id' => $branchId,
                'product_id' => $productId,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reference_number' => $referenceNumber,
                'description' => $description,
                'qty_in' => $qtyIn,
                'qty_out' => $qtyOut,
                'balance_after' => $balanceAfter,
                'cost_per_unit' => $costPerUnit,
                'created_by' => $userId,
                'movement_date' => $movementDate,
            ];

            if ($createdAt) {
                $movementData['created_at'] = \Carbon\Carbon::parse($createdAt);
                $movementData['updated_at'] = \Carbon\Carbon::parse($createdAt);
            }

            return StockMovement::create($movementData);
        } catch (\Exception $e) {
            Log::error('Failed to record stock movement: ' . $e->getMessage(), [
                'product_id' => $productId,
                'branch_id' => $branchId,
                'reference' => $referenceNumber
            ]);
            return null;
        }
    }
}
