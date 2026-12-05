<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Project;
use App\Models\Client;
use App\Models\Employee;
use App\Http\Requests\Admin\Project\StoreProjectRequest;
use App\Http\Requests\Admin\Project\UpdateProjectRequest;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Project::class);

        $search = $request->query('search');
        $clientId = $request->query('client_id');
        $status = $request->query('status');
        $tab = $request->query('tab', 'all');

        $baseQuery = Project::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('project_number', 'like', "%{$search}%");
                });
            })
            ->when($clientId, function ($q) use ($clientId) {
                $q->where('client_id', $clientId);
            })
            ->when($tab !== 'all', function ($q) use ($tab) {
                $q->where('status', $tab);
            })
            ->when($status && $tab === 'all', function ($q) use ($status) {
                $q->where('status', $status);
            });

        $projects = (clone $baseQuery)
            ->with(['client', 'manager'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->query('per_page', 10))
            ->withQueryString();

        // Compute KPI Summary Metrics (Rule 10)
        $allProjectsQuery = Project::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('project_number', 'like', "%{$search}%");
                });
            })
            ->when($clientId, function ($q) use ($clientId) {
                $q->where('client_id', $clientId);
            });

        $totalProjects = (clone $allProjectsQuery)->count();
        $activeProjects = (clone $allProjectsQuery)->where('status', 'active')->count();
        $totalBudget = (float) (clone $allProjectsQuery)->where('status', 'active')->sum('estimated_budget');
        $totalRevenue = (float) (clone $allProjectsQuery)->where('status', 'active')->sum('estimated_revenue');

        $metrics = [
            'total_projects' => $totalProjects,
            'active_projects' => $activeProjects,
            'total_budget' => $totalBudget,
            'total_revenue' => $totalRevenue,
        ];

        // Dynamic TabCounts for TabSwitcher (Rule 4 & 5)
        $tabCounts = [
            'all' => $totalProjects,
            'active' => (clone $allProjectsQuery)->where('status', 'active')->count(),
            'draft' => (clone $allProjectsQuery)->where('status', 'draft')->count(),
            'completed' => (clone $allProjectsQuery)->where('status', 'completed')->count(),
            'on_hold' => (clone $allProjectsQuery)->where('status', 'on_hold')->count(),
            'cancelled' => (clone $allProjectsQuery)->where('status', 'cancelled')->count(),
        ];

        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'clients' => $clients,
            'metrics' => $metrics,
            'tabCounts' => $tabCounts,
            'filters' => [
                'search' => $search ?? '',
                'client_id' => $clientId ?? '',
                'tab' => $tab,
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Project::class);

        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);
        $managers = Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        return Inertia::render('Projects/Create', [
            'clients' => $clients,
            'managers' => $managers,
        ]);
    }

    public function store(StoreProjectRequest $request)
    {
        $this->authorize('create', Project::class);
        $validated = $request->validated();
        
        $user = auth()->user();
        $branchId = $user->branch_id ?? null;
        $validated['branch_id'] = $branchId;

        // SOP Penomoran Dokumen (Late Numbering)
        if ($validated['status'] === 'draft') {
            $validated['project_number'] = "DRAFT-PRJ-" . now()->format('YmdHis') . "-" . rand(100, 999);
        } else {
            $validated['project_number'] = Project::generateNumber($validated['start_date'], $branchId);
        }

        $project = Project::create($validated);

        return redirect()->route('admin.projects.index')->with('success', 'Proyek berhasil dibuat.');
    }

    public function show($id)
    {
        $project = Project::with([
            'client', 
            'manager', 
            'invoices.items', 
            'expenses.category', 
            'purchaseOrders.supplier', 
            'materialUsages.items.product',
            'materialUsages.issuer',
            'branch'
        ])->findOrFail($id);

        $this->authorize('view', $project);

        // Compute P&L
        $totalRevenue = (float) $project->invoices->where('status', 'paid')->sum('total_amount');
        $totalInvoiced = (float) $project->invoices->whereNotIn('status', ['draft', 'cancelled'])->sum('total_amount');
        $totalExpense = (float) $project->expenses->where('status', 'approved')->sum('amount');
        $totalPO = (float) $project->purchaseOrders->whereIn('status', ['approved', 'completed'])->sum('total_amount');
        $totalMaterial = (float) $project->materialUsages->where('status', 'posted')->sum('total_cost');

        $totalCost = $totalExpense + $totalPO + $totalMaterial;
        $profit = $totalRevenue - $totalCost;
        $budgetUtilization = $project->estimated_budget > 0 
            ? round(($totalCost / (float) $project->estimated_budget) * 100, 1) 
            : 0;

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'metrics' => [
                'totalRevenue' => $totalRevenue,
                'totalInvoiced' => $totalInvoiced,
                'totalExpense' => $totalExpense,
                'totalPO' => $totalPO,
                'totalMaterial' => $totalMaterial,
                'totalCost' => $totalCost,
                'profit' => $profit,
                'budgetUtilization' => $budgetUtilization,
            ]
        ]);
    }

    public function edit($id)
    {
        $project = Project::findOrFail($id);
        $this->authorize('update', $project);

        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);
        $managers = Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        return Inertia::render('Projects/Edit', [
            'project' => $project,
            'clients' => $clients,
            'managers' => $managers,
        ]);
    }

    public function update(UpdateProjectRequest $request, $id)
    {
        $project = Project::findOrFail($id);
        $this->authorize('update', $project);

        $validated = $request->validated();

        // SOP Penomoran Dokumen (Late Numbering transition from Draft to Active)
        if (str_starts_with($project->project_number, 'DRAFT-') && $validated['status'] !== 'draft') {
            $validated['project_number'] = Project::generateNumber($validated['start_date'], $project->branch_id);
        }

        $project->update($validated);

        return redirect()->route('admin.projects.show', $project->project_id)->with('success', 'Data proyek berhasil diperbarui.');
    }

    public function cancel(Request $request, $id)
    {
        $project = Project::findOrFail($id);
        $this->authorize('delete', $project);

        if ($project->status === 'cancelled') {
            return redirect()->back()->with('error', 'Proyek sudah dibatalkan sebelumnya.');
        }

        // SOP Penomoran Dokumen (Gap Filling on cancel/void)
        $reason = $request->input('reason', 'Dibatalkan oleh staf pengguna.');
        Project::cancelDocument($project, 'project_number', $reason);
        $project->update(['status' => 'cancelled']);

        return redirect()->back()->with('success', 'Proyek berhasil dibatalkan (VOID).');
    }

    public function destroy($id)
    {
        $project = Project::findOrFail($id);
        $this->authorize('delete', $project);

        if (
            $project->invoices()->exists() || 
            $project->expenses()->exists() || 
            $project->purchaseOrders()->exists() || 
            $project->materialUsages()->exists()
        ) {
            return redirect()->back()->with('error', 'Proyek tidak dapat dihapus karena memiliki transaksi terkait. Silakan batalkan (VOID) proyek ini.');
        }

        $project->delete();

        return redirect()->route('admin.projects.index')->with('success', 'Proyek berhasil dihapus.');
    }
}
