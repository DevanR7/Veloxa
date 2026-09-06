<?php

namespace App\Services;

use App\Models\Tax;

class InvoiceCalculator
{
    /**
     * $options:
     * - subtotal (required)
     * - discount_percentage (float|null)
     * - discount_amount (float|null)
     * - apply_disc_fee (bool)
     * - disc_fee_percent (float|null)
     * - disc_fee_amount (float|null)
     * - apply_rounding_discount (bool)
     * - rounding_discount_amount (float|null)
     * - use_custom_dpp_factor (bool)
     * - custom_dpp_factor (float|null)
     * - tax_ids (array|null)
     * - additional_costs_total (float) // Dinamis menampung semua biaya tambahan
     * - currency_code (string|null) // Untuk menentukan tingkat presisi desimal
     *
     * returns array with keys: subtotal, global_discount_amount, disc_fee_amount, rounding_discount_amount, taxable_base, dpp, ppn, grand_total, total_tax_rate_percent, dpp_factor, additional_costs_total, tax_amounts
     */
    public static function calculate(array $options): array
    {
        $currencyCode = strtoupper($options['currency_code'] ?? 'IDR');

        // Helper untuk pembulatan dinamis sesuai mata uang (Hardcoded IDR)
        $roundVal = function ($value) {
            return round($value); // IDR tidak punya desimal
        };

        // 1. Subtotal
        $subtotal = $roundVal($options['subtotal'] ?? 0);

        $applyDiscFee = !empty($options['apply_disc_fee']);
        $discFeePercent = isset($options['disc_fee_percent']) ? floatval($options['disc_fee_percent']) : null;
        $discFeeAmountOverride = isset($options['disc_fee_amount']) ? floatval($options['disc_fee_amount']) : null;

        $applyRounding = !empty($options['apply_rounding_discount']);
        $roundingAmount = isset($options['rounding_discount_amount']) ? floatval($options['rounding_discount_amount']) : 0;

        $useCustomDpp = !empty($options['use_custom_dpp_factor']);
        $customDppFactor = isset($options['custom_dpp_factor']) ? floatval($options['custom_dpp_factor']) : null;

        $additionalCostsTotal = $roundVal($options['additional_costs_total'] ?? 0);

        // 2. Compute Global Discount Amount
        $discountPercent = isset($options['discount_percentage']) ? floatval($options['discount_percentage']) : null;
        $discountAmountOverride = isset($options['discount_amount']) ? floatval($options['discount_amount']) : null;
        
        $globalDiscountAmount = 0.0;
        if (!is_null($discountPercent) && $discountPercent > 0) {
            $globalDiscountAmount = ($discountPercent / 100.0) * $subtotal;
        } elseif (!is_null($discountAmountOverride)) {
            $globalDiscountAmount = $discountAmountOverride;
        }
        $globalDiscountAmount = $roundVal($globalDiscountAmount);

        $baseAfterGlobal = $subtotal - $globalDiscountAmount;

        // 3. Compute Disc Fee Amount (Potongan Khusus)
        $discFeeAmount = 0.0;
        if ($applyDiscFee) {
            if (!is_null($discFeePercent) && $discFeePercent > 0) {
                $discFeeAmount = ($discFeePercent / 100.0) * $baseAfterGlobal;
            } elseif (!is_null($discFeeAmountOverride)) {
                $discFeeAmount = $discFeeAmountOverride;
            }
            $discFeeAmount = $roundVal($discFeeAmount);
        }

        $roundDiscount = ($applyRounding ? $roundVal($roundingAmount) : 0.0);

        // 4. Taxable Base (Harga Setelah Diskon)
        $taxableBase = $baseAfterGlobal - $discFeeAmount - $roundDiscount;
        $taxableBase = $roundVal($taxableBase);
        
        if ($taxableBase < 0) $taxableBase = 0;

        // 4. DPP Calculation
        $dppFactor = $useCustomDpp ? ($customDppFactor ?? (11/12)) : null;
        
        if ($useCustomDpp && $dppFactor) {
            $dpp = $taxableBase * $dppFactor;
        } else {
            $dpp = $taxableBase; 
        }
        
        $dpp = $roundVal($dpp);

        // 5. PPN / Tax Calculation (Multiple Taxes)
        $taxAmounts = [];
        $totalPpn = 0;
        $totalTaxRatePercent = 0;

        if (!empty($options['tax_ids']) && is_array($options['tax_ids'])) {
            $taxes = Tax::whereIn('id', $options['tax_ids'])->where('is_active', true)->get();
            foreach ($taxes as $tax) {
                $rate = floatval($tax->rate);
                $taxAmount = $roundVal($dpp * ($rate / 100.0));
                
                $taxAmounts[] = [
                    'tax_id' => $tax->id,
                    'name' => $tax->name,
                    'rate' => $rate,
                    'amount' => $taxAmount
                ];
                
                $totalPpn += $taxAmount;
                $totalTaxRatePercent += $rate;
            }
        }

        // 6. Grand Total
        $grandTotal = $taxableBase + $totalPpn + $additionalCostsTotal;

        return [
            'subtotal' => $subtotal,
            'global_discount_amount' => $globalDiscountAmount,
            'disc_fee_amount' => $discFeeAmount,
            'rounding_discount_amount' => $roundDiscount,
            'taxable_base' => $taxableBase,
            'dpp' => $dpp,
            'ppn' => $totalPpn,
            'grand_total' => $roundVal($grandTotal),
            'total_tax_rate_percent' => $totalTaxRatePercent,
            'dpp_factor' => $dppFactor,
            'additional_costs_total' => $additionalCostsTotal,
            'tax_amounts' => $taxAmounts, // Detailed tax breakdown
        ];
    }
}
