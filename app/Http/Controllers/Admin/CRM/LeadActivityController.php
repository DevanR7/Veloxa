<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\LeadActivity;
use App\Models\Lead;
use App\Http\Requests\Admin\CRM\StoreLeadActivityRequest;

class LeadActivityController extends Controller
{
    public function store(StoreLeadActivityRequest $request, $lead_id)
    {
        $lead = Lead::findOrFail($lead_id);
        $this->authorize('view', $lead);

        $validated = $request->validated();

        LeadActivity::create([
            'lead_id' => $lead->lead_id,
            'user_id' => auth()->id(),
            'type' => $validated['type'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'] ?? null,
            'is_completed' => empty($validated['due_date']),
        ]);

        return redirect()->back()->with('success', 'Aktivitas berhasil dicatat.');
    }
}
