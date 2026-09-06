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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class LeadController extends Controller
{
    public function index()
    {
        Gate::authorize('view-leads');
        $stages = LeadStage::orderBy('sequence_order')->with(['leads' => function ($query) {
            $query->with('picEmployee')->orderBy('created_at', 'desc');
        }])->get();

        $employees = Employee::where('status', 'active')->get(['id', 'first_name', 'last_name']);

        return Inertia::render('CRM/Kanban', [
            'stages' => $stages,
            'employees' => $employees,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-leads');
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone_number' => 'nullable|string|max:50',
            'lead_stage_id' => 'required|exists:lead_stages,lead_stage_id',
            'expected_value' => 'nullable|numeric|min:0',
            'assigned_employee_id' => 'nullable|exists:employees,id',
        ]);

        $lead = Lead::create($validated);

        return redirect()->back()->with('success', 'Lead created successfully.');
    }

    public function show($id)
    {
        Gate::authorize('view-leads');
        $lead = Lead::with(['stage', 'picEmployee', 'activities.user', 'convertedClient'])->findOrFail($id);
        $stages = LeadStage::orderBy('sequence_order')->get();
        
        return Inertia::render('CRM/Show', [
            'lead' => $lead,
            'stages' => $stages,
        ]);
    }

    public function updateStage(Request $request, $id)
    {
        Gate::authorize('update-stage-leads');
        $request->validate([
            'lead_stage_id' => 'required|exists:lead_stages,lead_stage_id',
        ]);

        $lead = Lead::findOrFail($id);
        $oldStageId = $lead->lead_stage_id;
        $newStageId = $request->lead_stage_id;

        if ($oldStageId !== $newStageId) {
            $lead->update(['lead_stage_id' => $newStageId]);

            $stageName = LeadStage::find($newStageId)->name;

            LeadActivity::create([
                'lead_id' => $lead->lead_id,
                'user_id' => auth()->id(),
                'type' => 'system',
                'description' => "Moved lead to stage: {$stageName}",
            ]);
        }

        return redirect()->back()->with('success', 'Lead stage updated.');
    }

    public function convertToClient(Request $request, $id)
    {
        Gate::authorize('convert-leads');
        $lead = Lead::findOrFail($id);

        if ($lead->converted_client_id) {
            return redirect()->back()->with('error', 'Lead is already converted.');
        }

        DB::beginTransaction();
        try {
            // Idempotent creation of Client
            $client = Client::firstOrCreate(
                ['email' => $lead->email, 'company_name' => $lead->company_name],
                [
                    'name' => $lead->company_name,
                    'contact_person' => trim($lead->first_name . ' ' . $lead->last_name),
                    'phone' => $lead->phone_number,
                    'address' => $lead->address,
                    'status' => 'active',
                ]
            );

            $lead->update([
                'converted_client_id' => $client->client_id,
                'actual_closing_date' => Carbon::now(),
                'actual_value' => $lead->expected_value, // Can be overwritten if there is an input
            ]);

            LeadActivity::create([
                'lead_id' => $lead->lead_id,
                'user_id' => auth()->id(),
                'type' => 'system',
                'description' => "Converted to client: {$client->name}",
            ]);

            DB::commit();
            return redirect()->back()->with('success', 'Lead successfully converted to Client.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to convert lead: ' . $e->getMessage());
        }
    }
}
