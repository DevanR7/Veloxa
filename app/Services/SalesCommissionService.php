<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\SalesCommission;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SalesCommissionService
{
    /**
     * Calculate and generate sales commission for a paid invoice.
     * 
     * @param Invoice $invoice
     * @return void
     */
    public static function calculateForInvoice(Invoice $invoice)
    {
        try {
            if ($invoice->status !== 'paid') {
                return;
            }

            // Calculate Base Amount (Net Sales excluding tax)
            // Net Sales = Subtotal - Discounts - Credit Notes - Returns + Debit Notes
            
            $baseSales = $invoice->subtotal - $invoice->discount_amount - $invoice->disc_fee_amount - $invoice->rounding_discount_amount;
            
            // Adjustments
            $totalDebit = $invoice->adjustments()
                ->where('is_calculation_adjustment', true)
                ->where('type', 'debit_note')
                ->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')
                ->sum('amount');
                
            $totalCredit = $invoice->adjustments()
                ->where('is_calculation_adjustment', true)
                ->where('type', 'credit_note')
                ->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')
                ->sum('amount');
                
            // Returns
            $totalReturns = $invoice->deductingReturns()->sum('total_amount');

            $netSales = $baseSales + $totalDebit - $totalCredit - $totalReturns;

            if ($netSales <= 0) {
                return; // No commission if net sales is 0 or negative
            }

            DB::beginTransaction();

            // Clear existing unpaid commissions if recalculated
            SalesCommission::where('invoice_id', $invoice->invoice_id)->where('status', 'unpaid')->delete();

            // 1. Primary Sales Person (Employee ID mapped to User ID)
            if ($invoice->employee_id_sales) {
                $primaryUser = \App\Models\User::where('employee_id', $invoice->employee_id_sales)->first();
                $primaryUser = $primaryUser ?? \App\Models\User::find($invoice->employee_id_sales); // Fallback if employee_id_sales is actually user_id

                $primaryPercentage = $invoice->primary_commission_percentage > 0 
                                     ? $invoice->primary_commission_percentage 
                                     : 0; // Default or fetched from config later

                if ($primaryUser && $primaryPercentage > 0) {
                    $amount = ($netSales * $primaryPercentage) / 100;
                    
                    SalesCommission::create([
                        'invoice_id' => $invoice->invoice_id,
                        'sales_person_id' => $primaryUser->user_id ?? $primaryUser->id,
                        'base_amount' => $netSales,
                        'commission_percentage' => $primaryPercentage,
                        'commission_amount' => $amount,
                        'status' => 'unpaid',
                        'notes' => 'Primary Sales Commission'
                    ]);
                }
            }

            // 2. Serving/Secondary Sales Person
            if ($invoice->serving_employee_id) {
                $servingUser = \App\Models\User::where('employee_id', $invoice->serving_employee_id)->first();
                $servingUser = $servingUser ?? \App\Models\User::find($invoice->serving_employee_id);
                
                $servingPercentage = $invoice->serving_commission_percentage > 0 
                                     ? $invoice->serving_commission_percentage 
                                     : 0;

                if ($servingUser && $servingPercentage > 0) {
                    $amount = ($netSales * $servingPercentage) / 100;
                    
                    SalesCommission::create([
                        'invoice_id' => $invoice->invoice_id,
                        'sales_person_id' => $servingUser->user_id ?? $servingUser->id,
                        'base_amount' => $netSales,
                        'commission_percentage' => $servingPercentage,
                        'commission_amount' => $amount,
                        'status' => 'unpaid',
                        'notes' => 'Serving Sales Commission'
                    ]);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to calculate Sales Commission: ' . $e->getMessage(), [
                'invoice_id' => $invoice->invoice_id
            ]);
        }
    }
}
