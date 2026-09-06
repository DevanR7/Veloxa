<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Employee;
use App\Services\LeaveService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    protected $leaveService;

    public function __construct(LeaveService $leaveService)
    {
        $this->leaveService = $leaveService;
    }

    public function index(Request $request)
    {
        $leaveRequests = LeaveRequest::with(['employee', 'leaveType', 'approvals.approver'])
            ->orderBy('created_at', 'desc')
            ->paginate(request('per_page', 15));

        return Inertia::render('HR/Leaves/Requests/Index', [
            'leaveRequests' => $leaveRequests
        ]);
    }

    public function create()
    {
        $employees = Employee::where('is_active', true)->with('leaveBalances.leaveType')->get();
        $leaveTypes = LeaveType::where('is_active', true)->get();

        return Inertia::render('HR/Leaves/Requests/Create', [
            'employees' => $employees,
            'leaveTypes' => $leaveTypes
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,leave_type_id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason' => 'required|string|max:1000'
        ]);

        $validated['status'] = 'draft';

        $leaveRequest = LeaveRequest::create($validated);

        return redirect()->route('admin.leave-requests.show', $leaveRequest->leave_request_id)
            ->with('success', 'Draft Pengajuan Cuti berhasil dibuat.');
    }

    public function show($id)
    {
        $leaveRequest = LeaveRequest::with([
            'employee.leaveBalances.leaveType', 
            'leaveType', 
            'approvals.approver'
        ])->findOrFail($id);

        return Inertia::render('HR/Leaves/Requests/Show', [
            'leaveRequest' => $leaveRequest,
            'currentUserId' => Auth::id()
        ]);
    }

    public function submit($id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        
        try {
            $this->leaveService->submit($leaveRequest);
            return back()->with('success', 'Pengajuan cuti berhasil disubmit dan menunggu persetujuan.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, $id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        
        try {
            $this->leaveService->approve($leaveRequest, Auth::id(), $request->input('notes'));
            return back()->with('success', 'Cuti disetujui.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['reason' => 'required|string']);
        $leaveRequest = LeaveRequest::findOrFail($id);
        
        try {
            $this->leaveService->reject($leaveRequest, Auth::id(), $request->reason);
            return back()->with('success', 'Cuti ditolak.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
