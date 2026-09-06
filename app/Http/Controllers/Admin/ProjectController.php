<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Project;
use App\Models\Client;
use App\Models\Employee;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $query = Project::with(['client', 'manager']);
        
        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%")
                  ->orWhere('project_number', 'like', "%{$request->search}%");
        }
        
        if ($request->status) {
            $query->where('status', $request->status);
        }
        
        $projects = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 10))->withQueryString();
        
        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create()
    {
        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);
        $managers = Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        return Inertia::render('Projects/Create', [
            'clients' => $clients,
            'managers' => $managers,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'client_id' => 'required|exists:clients,client_id',
            'manager_id' => 'nullable|exists:employees,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'estimated_budget' => 'nullable|numeric|min:0',
            'estimated_revenue' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,active,on_hold,completed,cancelled',
        ]);

        $validated['project_number'] = 'PRJ-' . time(); // Simple random number for now
        
        $user = auth()->user();
        if ($user && $user->branch_id) {
            $validated['branch_id'] = $user->branch_id;
        }

        Project::create($validated);

        return redirect()->route('admin.projects.index')->with('success', 'Project created successfully.');
    }

    public function show($id)
    {
        $project = Project::with(['client', 'manager', 'invoices', 'expenses', 'purchaseOrders', 'materialUsages'])->findOrFail($id);
        
        // Compute P&L
        $totalRevenue = $project->invoices->where('status', 'paid')->sum('total_amount'); // Simplified revenue
        $totalExpense = $project->expenses->where('status', 'approved')->sum('amount');
        $totalPO = $project->purchaseOrders->where('status', 'completed')->sum('total_amount');
        $totalMaterial = $project->materialUsages->where('status', 'posted')->sum('total_cost');
        
        $totalCost = $totalExpense + $totalPO + $totalMaterial;
        $profit = $totalRevenue - $totalCost;
        
        return Inertia::render('Projects/Show', [
            'project' => $project,
            'metrics' => [
                'totalRevenue' => $totalRevenue,
                'totalExpense' => $totalExpense,
                'totalPO' => $totalPO,
                'totalMaterial' => $totalMaterial,
                'totalCost' => $totalCost,
                'profit' => $profit,
            ]
        ]);
    }

    public function edit($id)
    {
        $project = Project::findOrFail($id);
        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);
        $managers = Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        
        return Inertia::render('Projects/Edit', [
            'project' => $project,
            'clients' => $clients,
            'managers' => $managers,
        ]);
    }

    public function update(Request $request, $id)
    {
        $project = Project::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'client_id' => 'required|exists:clients,client_id',
            'manager_id' => 'nullable|exists:employees,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'estimated_budget' => 'nullable|numeric|min:0',
            'estimated_revenue' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,active,on_hold,completed,cancelled',
        ]);

        $project->update($validated);

        return redirect()->route('admin.projects.index')->with('success', 'Project updated successfully.');
    }
}
