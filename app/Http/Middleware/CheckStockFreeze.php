<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\StockOpname;
use Illuminate\Support\Facades\Auth;

class CheckStockFreeze
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $branchId = $user ? $user->branch_id : null;

        $query = StockOpname::whereIn('status', ['draft', 'pending_approval']);
        
        if (!$user->isGlobal()) {
            $query->where('branch_id', $branchId);
        }

        $activeOpname = $query->first();

        if ($activeOpname) {
            $message = 'Tindakan ditolak (Stock Freeze): Terdapat Stock Opname (No: ' . $activeOpname->opname_number . ') yang masih berstatus draft/pending. Harap selesaikan atau batalkan proses opname terlebih dahulu sebelum memanipulasi stok.';
            
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        return $next($request);
    }
}
