<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeadActivity;
use App\Models\Lead;

class LeadActivityController extends Controller
{
    public function store(Request $request, $lead_id)
    {
        $validated = $request->validate([
            'type' => 'required|in:call,email,whatsapp,meeting,note,task',
            'description' => 'required|string',
            'due_date' => 'nullable|date',
        ]);

        Lead::findOrFail($lead_id);

        LeadActivity::create([
            'lead_id' => $lead_id,
            'user_id' => auth()->id(),
            'type' => $validated['type'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'] ?? null,
            'is_completed' => empty($validated['due_date']), // if no due date, it's considered done
        ]);

        return redirect()->back()->with('success', 'Activity added successfully.');
    }
}
