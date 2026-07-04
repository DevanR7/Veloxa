<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Branch;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DashboardExport;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-dashboard', only: ['index']),
        ];
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $selectedYear = $request->input('year', date('Y'));
        $selectedUserId = $request->input('filter_user_id'); 
        $selectedBranchId = $request->input('filter_branch_id'); 
        
        $isAdmin = $user->hasRole(['executive_admin', 'administrator']);

        if (!$isAdmin) {
            $selectedUserId = $user->user_id;
            $selectedBranchId = $user->branch_id; 
        }

        $branches = Branch::orderBy('name')->get();
        // Eager load roles untuk Optgroup TomSelect di View
        $allUsers = $isAdmin ? User::with('roles')->orderBy('full_name')->get() : collect([]);

        $availableYears = DB::table('invoices')
            ->selectRaw('YEAR(order_date) as year')
            ->union(DB::table('purchase_orders')->selectRaw('YEAR(order_date) as year'))
            ->distinct()->orderByDesc('year')->pluck('year');
        
        if ($availableYears->isEmpty()) $availableYears = collect([date('Y')]);

        return Inertia::render('Dashboard/Index', [
            'user' => collect($user)->only('user_id', 'full_name', 'branch_id', 'roles'),
            'isAdmin' => $isAdmin,
            'availableYears' => $availableYears,
            'allUsers' => $allUsers,
            'branches' => $branches,
            
            // Current Filter States
            'selectedYear' => (int) $selectedYear,
            'selectedUserId' => $selectedUserId,
            'selectedBranchId' => $selectedBranchId,
            
            // Spatie Permissions untuk render tab di frontend
            'permissions' => [
                'finance' => $user->can('view-dashboard-finance') || $isAdmin,
                'sales' => $user->can('view-dashboard-sales') || $isAdmin,
                'invoices' => $user->can('view-dashboard-invoices') || $isAdmin,
                'purchases' => $user->can('view-dashboard-purchases') || $isAdmin,
                'inventory' => $user->can('view-dashboard-inventory') || $isAdmin,
            ]
        ]);
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('view-dashboard') && !$user->hasRole(['executive_admin', 'administrator'])) {
            abort(403);
        }

        // Export as PDF using TCPDF
        return Excel::download(new DashboardExport($request), 'Dashboard_Report_' . date('Ymd_His') . '.pdf', \Maatwebsite\Excel\Excel::TCPDF);
    }
}
