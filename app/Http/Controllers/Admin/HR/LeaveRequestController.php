<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Employee;
use App\Services\LeaveService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller implements HasMiddleware
{
    protected $leaveService;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-leaves', only: ['index', 'show']),
            new Middleware('can:create-leaves', only: ['create', 'store']),
            new Middleware('can:edit-leaves', only: ['edit', 'update']),
            new Middleware('can:delete-leaves', only: ['destroy']),
            new Middleware('can:approve-leaves', only: ['approve']),
            new Middleware('can:reject-leaves', only: ['reject']),
            new Middleware('can:cancel-leaves', only: ['cancel']),
        ];
    }

    public function __construct(LeaveService $leaveService)
    {
        $this->leaveService = $leaveService;
    }

    public function index(Request $request): Response
    {
        $query = LeaveRequest::with([
            'employee.department', 
            'employee.jobTitle', 
            'leaveType', 
            'approvals.approver'
        ]);

        // Filter status tab
        $status = $request->get('status');
        if ($status && $status !== 'all') {
            if ($status === 'pending') {
                $query->whereIn('status', ['submitted', 'pending_approval']);
            } else {
                $query->where('status', $status);
            }
        }

        // Filter pencarian
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($eq) use ($search) {
                      $eq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('employee_code', 'like', "%{$search}%");
                  })
                  ->orWhereHas('leaveType', function ($tq) use ($search) {
                      $tq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        $leaveRequests = $query->orderByDesc('created_at')
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        $tabCounts = [
            'all' => LeaveRequest::count(),
            'pending' => LeaveRequest::whereIn('status', ['submitted', 'pending_approval'])->count(),
            'approved' => LeaveRequest::where('status', 'approved')->count(),
            'rejected' => LeaveRequest::where('status', 'rejected')->count(),
            'cancelled' => LeaveRequest::where('status', 'cancelled')->count(),
            'draft' => LeaveRequest::where('status', 'draft')->count(),
        ];

        return Inertia::render('HR/Leaves/Requests/Index', [
            'leaveRequests' => $leaveRequests,
            'filters' => $request->only(['search', 'status']),
            'tabCounts' => $tabCounts,
        ]);
    }

    public function create(): Response
    {
        $employees = Employee::where('status', 'active')
            ->with(['leaveBalances.leaveType', 'department', 'jobTitle'])
            ->get();
        $leaveTypes = LeaveType::where('is_active', true)->get();

        return Inertia::render('HR/Leaves/Requests/Create', [
            'employees' => $employees,
            'leaveTypes' => $leaveTypes,
            'isEditing' => false
        ]);
    }

    public function store(Request $request): RedirectResponse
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
        $validated['request_number'] = LeaveRequest::generateNumber($validated['start_date']);

        $leaveRequest = LeaveRequest::create($validated);

        return redirect()->route('admin.leaves.requests.show', $leaveRequest->leave_request_id)
            ->with('success', 'Draft Pengajuan Cuti berhasil dibuat.');
    }

    public function show($id): Response
    {
        $leaveRequest = LeaveRequest::with([
            'employee.department',
            'employee.jobTitle',
            'employee.leaveBalances.leaveType', 
            'leaveType', 
            'approvals.approver'
        ])->findOrFail($id);

        return Inertia::render('HR/Leaves/Requests/Show', [
            'leaveRequest' => $leaveRequest,
            'currentUserId' => Auth::id()
        ]);
    }

    public function edit($id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        if ($leaveRequest->status !== 'draft') {
            return redirect()->route('admin.leaves.requests.show', $id)
                ->with('error', 'Hanya pengajuan cuti berstatus draf yang dapat diubah.');
        }

        $employees = Employee::where('status', 'active')
            ->with(['leaveBalances.leaveType', 'department', 'jobTitle'])
            ->get();
        $leaveTypes = LeaveType::where('is_active', true)->get();

        return Inertia::render('HR/Leaves/Requests/Create', [
            'leaveRequest' => $leaveRequest,
            'employees' => $employees,
            'leaveTypes' => $leaveTypes,
            'isEditing' => true
        ]);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        if ($leaveRequest->status !== 'draft') {
            return back()->with('error', 'Hanya pengajuan cuti berstatus draf yang dapat diubah.');
        }

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,leave_type_id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason' => 'required|string|max:1000'
        ]);

        $leaveRequest->update($validated);

        return redirect()->route('admin.leaves.requests.show', $id)
            ->with('success', 'Pengajuan Cuti berhasil diperbarui.');
    }

    public function destroy($id): RedirectResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        if (!in_array($leaveRequest->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Pengajuan cuti yang sedang berjalan atau disetujui tidak dapat dihapus. Silakan batalkan pengajuan terlebih dahulu.');
        }

        $num = $leaveRequest->request_number ?? "#{$leaveRequest->leave_request_id}";
        $leaveRequest->delete();

        return redirect()->route('admin.leaves.requests.index')
            ->with('success', "Pengajuan Cuti {$num} berhasil dihapus.");
    }

    public function submit($id): RedirectResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        
        try {
            $this->leaveService->submit($leaveRequest);
            return back()->with('success', 'Pengajuan cuti berhasil disubmit dan menunggu persetujuan.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, $id): RedirectResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        
        try {
            $this->leaveService->approve($leaveRequest, Auth::id(), $request->input('notes'));
            return back()->with('success', 'Cuti disetujui.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, $id): RedirectResponse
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

    public function cancel(Request $request, $id): RedirectResponse
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        try {
            $this->leaveService->cancel($leaveRequest, Auth::id(), $request->input('reason'));
            return back()->with('success', 'Pengajuan cuti berhasil dibatalkan dan saldo telah dikembalikan.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

