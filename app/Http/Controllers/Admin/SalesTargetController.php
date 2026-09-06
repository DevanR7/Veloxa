<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalesTarget;
use App\Models\Branch;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SalesTargetController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:edit-settings'),
        ];
    }
    public function index(Request $request)
    {
        $year = $request->input('year', date('Y'));
        $branchId = $request->input('branch_id', null);

        $query = SalesTarget::with(['branch', 'creator'])->where('year', $year);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        } else {
            $query->whereNull('branch_id'); // Global by default if no branch selected
        }

        $targets = $query->orderBy('month', 'asc')->get();
        $branches = Branch::where('is_active', true)->get();

        return Inertia::render('Settings/SalesTargets', [
            'targets' => $targets,
            'branches' => $branches,
            'filters' => [
                'year' => (int) $year,
                'branch_id' => $branchId ? (int) $branchId : null,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'year' => 'required|integer|min:2020|max:2099',
            'month' => 'required|integer|min:1|max:12',
            'branch_id' => 'nullable|exists:branches,branch_id',
            'target_amount' => 'required|numeric|min:0',
        ]);

        $target = SalesTarget::updateOrCreate(
            [
                'year' => $request->year,
                'month' => $request->month,
                'branch_id' => $request->branch_id,
            ],
            [
                'target_amount' => $request->target_amount,
                'created_by' => Auth::id(),
            ]
        );

        return redirect()->back()->with('success', 'Sales target updated successfully.');
    }
}
