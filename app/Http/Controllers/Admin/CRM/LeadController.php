<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\Employee;
use App\Models\Client;
use App\Models\LeadActivity;
use App\Http\Requests\Admin\CRM\StoreLeadRequest;
use App\Http\Requests\Admin\CRM\UpdateLeadStageRequest;
use App\Http\Requests\Admin\CRM\ConvertLeadRequest;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Lead::class);

        $search = $request->query('search');
        $employeeId = $request->query('employee_id');
        $tab = $request->query('tab', 'all');

        $stages = LeadStage::orderBy('sequence_order')->with(['leads' => function ($query) use ($search, $employeeId, $tab) {
            $query->with(['picEmployee', 'branch'])
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('company_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone_number', 'like', "%{$search}%");
                    });
                })
                ->when($employeeId, function ($q) use ($employeeId) {
                    $q->where('assigned_employee_id', $employeeId);
                })
                ->when($tab === 'open', function ($q) {
                    $q->whereHas('stage', fn($sq) => $sq->where('is_terminal_state', false));
                })
                ->when($tab === 'won', function ($q) {
                    $q->whereHas('stage', fn($sq) => $sq->where('is_won_state', true));
                })
                ->when($tab === 'lost', function ($q) {
                    $q->whereHas('stage', fn($sq) => $sq->where('is_terminal_state', true)->where('is_won_state', false));
                })
                ->orderBy('created_at', 'desc');
        }])->get();

        // Compute KPI Summary Metrics via SQL / Collections for Rule 10
        $baseQuery = Lead::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('company_name', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                });
            })
            ->when($employeeId, function ($q) use ($employeeId) {
                $q->where('assigned_employee_id', $employeeId);
            });

        $totalLeads = (clone $baseQuery)->count();

        // Open Pipeline (not terminal state)
        $openLeads = (clone $baseQuery)->whereHas('stage', function ($q) {
            $q->where('is_terminal_state', false);
        })->with('stage:lead_stage_id,probability_percent')->get();

        $unweightedPipeline = (float) $openLeads->sum('expected_value');
        $weightedPipeline = (float) $openLeads->reduce(function ($carry, $lead) {
            $prob = $lead->stage ? ($lead->stage->probability_percent / 100) : 0;
            return $carry + ((float) $lead->expected_value * $prob);
        }, 0);

        // Won Deals
        $wonLeads = (clone $baseQuery)->whereHas('stage', function ($q) {
            $q->where('is_won_state', true);
        })->get();

        $wonDealsCount = $wonLeads->count();
        $wonDealsValue = (float) $wonLeads->sum(function ($lead) {
            return (float) ($lead->actual_value > 0 ? $lead->actual_value : $lead->expected_value);
        });

        // Lost Deals
        $lostDealsCount = (clone $baseQuery)->whereHas('stage', function ($q) {
            $q->where('is_terminal_state', true)->where('is_won_state', false);
        })->count();

        $metrics = [
            'total_leads' => $totalLeads,
            'weighted_pipeline' => $weightedPipeline,
            'unweighted_pipeline' => $unweightedPipeline,
            'won_deals_count' => $wonDealsCount,
            'won_deals_value' => $wonDealsValue,
        ];

        $tabCounts = [
            'all' => $totalLeads,
            'open' => $openLeads->count(),
            'won' => $wonDealsCount,
            'lost' => $lostDealsCount,
        ];

        $employees = Employee::where('status', 'active')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name']);

        return Inertia::render('CRM/Kanban', [
            'stages' => $stages,
            'employees' => $employees,
            'metrics' => $metrics,
            'tabCounts' => $tabCounts,
            'filters' => [
                'search' => $search ?? '',
                'employee_id' => $employeeId ?? '',
                'tab' => $tab,
            ],
        ]);
    }

    public function store(StoreLeadRequest $request)
    {
        $this->authorize('create', Lead::class);
        $validated = $request->validated();
        $validated['branch_id'] = $validated['branch_id'] ?? auth()->user()->branch_id;

        $lead = Lead::create($validated);

        LeadActivity::create([
            'lead_id' => $lead->lead_id,
            'user_id' => auth()->id(),
            'type' => 'system',
            'description' => 'Lead prospek berhasil dibuat.',
            'is_completed' => true,
        ]);

        return redirect()->back()->with('success', 'Lead baru berhasil ditambahkan.');
    }

    public function show($id)
    {
        $lead = Lead::with(['stage', 'picEmployee', 'activities.user', 'convertedClient', 'branch'])->findOrFail($id);
        $this->authorize('view', $lead);

        $stages = LeadStage::orderBy('sequence_order')->get();
        
        return Inertia::render('CRM/Show', [
            'lead' => $lead,
            'stages' => $stages,
        ]);
    }

    public function updateStage(UpdateLeadStageRequest $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $this->authorize('updateStage', $lead);

        $oldStageId = $lead->lead_stage_id;
        $newStageId = $request->validated()['lead_stage_id'];

        if ($oldStageId !== $newStageId) {
            $oldStage = LeadStage::find($oldStageId);
            $newStage = LeadStage::find($newStageId);

            $lead->update(['lead_stage_id' => $newStageId]);

            $oldName = $oldStage?->name ?? 'Awal';
            $newName = $newStage?->name ?? 'Baru';

            LeadActivity::create([
                'lead_id' => $lead->lead_id,
                'user_id' => auth()->id(),
                'type' => 'system',
                'description' => "Tahap prospek dipindahkan dari '{$oldName}' ke '{$newName}'.",
                'is_completed' => true,
            ]);
        }

        return redirect()->back()->with('success', 'Tahap prospek berhasil diperbarui.');
    }

    public function convertToClient(ConvertLeadRequest $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $this->authorize('convert', $lead);

        if ($lead->converted_client_id) {
            return redirect()->back()->with('error', 'Lead ini sudah dikonversi ke Klien sebelumnya.');
        }

        DB::beginTransaction();
        try {
            $contactPerson = trim(($lead->first_name ?? '') . ' ' . ($lead->last_name ?? ''));
            if (empty($contactPerson)) {
                $contactPerson = $lead->company_name;
            }

            // Search existing client by email or company name
            $client = null;
            if (!empty($lead->email)) {
                $client = Client::where('email', $lead->email)->first();
            }
            if (!$client) {
                $client = Client::where('client_name', $lead->company_name)->first();
            }

            if (!$client) {
                $client = Client::create([
                    'client_name' => $lead->company_name,
                    'person_in_charge' => $contactPerson,
                    'email' => $lead->email,
                    'phone_numbers' => $lead->phone_number ? [$lead->phone_number] : null,
                    'address' => $lead->address,
                    'is_active' => true,
                    'is_approved' => true,
                    'branch_id' => $lead->branch_id ?? auth()->user()->branch_id,
                    'employee_id_sales' => $lead->assigned_employee_id,
                ]);
            }

            $closingValue = $request->validated()['actual_value'] ?? $lead->expected_value;

            $lead->update([
                'converted_client_id' => $client->client_id,
                'actual_closing_date' => Carbon::now(),
                'actual_value' => $closingValue,
            ]);

            LeadActivity::create([
                'lead_id' => $lead->lead_id,
                'user_id' => auth()->id(),
                'type' => 'system',
                'description' => "Lead berhasil dikonversi menjadi Klien: {$client->client_name}.",
                'is_completed' => true,
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Lead berhasil dikonversi menjadi Klien.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mengonversi Lead: ' . $e->getMessage());
        }
    }
}
