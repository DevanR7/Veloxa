<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class BudgetController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-budgets', only: ['index']),
            new Middleware('can:create-budgets', only: ['store']),
        ];
    }
    public function index(Request $request)
    {
        $year = $request->get('year', date('Y'));
        $month = $request->get('month', date('n'));
        $branchId = $request->get('branch_id', Auth::user()->branch_id);

        $accounts = ChartOfAccount::where('account_type', 'Beban')->orderBy('account_number')->get();
        $budgets = Budget::where('year', $year)
            ->where('month', $month)
            ->where('branch_id', $branchId)
            ->get()
            ->keyBy('chart_of_account_id');

        $branches = Branch::all();

        return Inertia::render('Budgets/Index', [
            'accounts' => $accounts,
            'budgets' => $budgets,
            'filters' => [
                'year' => $year,
                'month' => $month,
                'branch_id' => $branchId,
            ],
            'branches' => $branches
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer',
            'branch_id' => 'nullable|exists:branches,id',
            'budgets' => 'required|array',
            'budgets.*.chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'budgets.*.amount' => 'required|numeric|min:0',
        ]);

        foreach ($validated['budgets'] as $b) {
            Budget::updateOrCreate(
                [
                    'chart_of_account_id' => $b['chart_of_account_id'],
                    'branch_id' => $validated['branch_id'],
                    'year' => $validated['year'],
                    'month' => $validated['month'],
                ],
                [
                    'amount' => $b['amount'],
                ]
            );
        }

        return redirect()->back()->with('success', 'Budgets updated successfully.');
    }
}
