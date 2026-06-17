<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeMoneyInput
{
    /**
     * Fields yang biasanya mengandung format uang Rupiah
     */
    protected $moneyFields = [
        'amount', 'principal_amount', 'principal_paid', 'interest_paid', 
        'statement_balance', 'total_amount', 'purchase_cost', 'salvage_value',
        'credit_limit', 
        // --- TAMBAHKAN INI AGAR SISTEM MENGENALI HARGA PRODUK ---
        'purchase_price', 'selling_price', 'custom_price', 'price_per_unit'
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();
        
        // FIX: Sanitasi rekursif untuk menangani array multidimensi (seperti products[0][price_per_unit])
        $input = $this->sanitizeArray($input);

        $request->merge($input);

        return $next($request);
    }

    protected function sanitizeArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sanitizeArray($value);
            } elseif (in_array($key, $this->moneyFields) && is_string($value)) {
                
                // Jika value sudah format float standar (contoh: 10000 atau 10000.50)
                // dari input yang sudah dibersihkan app.js
                if (preg_match('/^-?\d+(\.\d+)?$/', $value)) {
                    $data[$key] = (float) $value;
                } else {
                    // Hapus titik ribuan, ubah koma jadi titik desimal
                    $cleanAmount = str_replace(['.', ','], ['', '.'], $value);
                    
                    // Handle angka minus (jika ada)
                    if (str_starts_with($value, '-')) {
                        $data[$key] = -1 * (float) preg_replace('/[^0-9.]/', '', $cleanAmount);
                    } else {
                        $data[$key] = (float) preg_replace('/[^0-9.]/', '', $cleanAmount);
                    }
                }
            }
        }
        return $data;
    }
}
