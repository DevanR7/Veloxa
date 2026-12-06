<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeContract;
use App\Models\Employee;
use App\Models\Department;
use App\Models\JobTitle;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;

class EmployeeContractController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-employee-contracts', only: ['index', 'show']),
            new Middleware('can:create-employee-contracts', only: ['create', 'store', 'renew', 'createAddendum', 'generateNumber']),
            new Middleware('can:edit-employee-contracts', only: ['edit', 'update', 'submit', 'approve', 'reject', 'revertToDraft']),
            new Middleware('can:delete-employee-contracts', only: ['destroy', 'restore', 'forceDestroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $now = Carbon::now();
        $query = EmployeeContract::with('employee');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('contract_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('employee', function ($q2) use ($request) {
                      $q2->where('first_name', 'like', '%' . $request->search . '%')
                         ->orWhere('last_name', 'like', '%' . $request->search . '%')
                         ->orWhere('employee_code', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'trashed') {
                $query->onlyTrashed();
            } elseif ($request->status === 'expiring') {
                $query->where('status', 'active')
                      ->whereNotNull('end_date')
                      ->where('end_date', '<=', Carbon::now()->addDays(30))
                      ->where('end_date', '>=', Carbon::now()->subDays(1));
            } elseif ($request->status === 'expired') {
                $query->where(function($q) use ($now) {
                    $q->where('status', 'expired')
                      ->orWhere(function($q2) use ($now) {
                          $q2->where('status', 'active')
                             ->whereNotNull('end_date')
                             ->where('end_date', '<', $now);
                      });
                });
            } elseif ($request->status === 'active') {
                $query->where('status', 'active')
                      ->where(function($q) use ($now) {
                          $q->whereNull('end_date')
                            ->orWhere('end_date', '>=', $now);
                      });
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('contract_type', $request->type);
        }

        $contracts = $query->latest('start_date')->paginate(request('per_page', 10))->withQueryString();

        $expiringContracts = EmployeeContract::with('employee')
            ->where('status', 'active')
            ->whereNotNull('end_date')
            ->where('end_date', '<=', Carbon::now()->addDays(30))
            ->where('end_date', '>=', Carbon::now()->subDays(1))
            ->get();

        // Calculate live counts for TabSwitcher
        $counts = [
            'all' => EmployeeContract::count(),
            'active' => EmployeeContract::where('status', 'active')
                ->where(function($q) use ($now) {
                    $q->whereNull('end_date')
                      ->orWhere('end_date', '>=', $now);
                })->count(),
            'expiring' => $expiringContracts->count(),
            'pending' => EmployeeContract::where('status', 'pending')->count(),
            'draft' => EmployeeContract::where('status', 'draft')->count(),
            'expired' => EmployeeContract::where(function($q) use ($now) {
                $q->where('status', 'expired')
                  ->orWhere(function($q2) use ($now) {
                      $q2->where('status', 'active')
                         ->whereNotNull('end_date')
                         ->where('end_date', '<', $now);
                  });
            })->count(),
            'trashed' => EmployeeContract::onlyTrashed()->count(),
        ];

        // Executive KPIs
        $kpis = [
            'total_contracts' => $counts['all'],
            'active_contracts' => $counts['active'],
            'expiring_contracts' => $counts['expiring'],
            'pending_approval' => $counts['pending'] + $counts['draft'],
            'new_this_month' => EmployeeContract::whereMonth('start_date', $now->month)
                ->whereYear('start_date', $now->year)
                ->count(),
        ];

        return Inertia::render('EmployeeContracts/Index', [
            'contracts' => $contracts,
            'filters' => $request->only(['search', 'status', 'type']),
            'counts' => $counts,
            'kpis' => $kpis,
            'expiringContracts' => $expiringContracts,
        ]);
    }

    public function create(): Response
    {
        $employees = Employee::orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        $jobTitles = JobTitle::orderBy('name')->get();

        return Inertia::render('EmployeeContracts/Create', [
            'employees' => $employees,
            'departments' => $departments,
            'jobTitles' => $jobTitles,
        ]);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'parent_contract_id' => 'nullable|exists:employee_contracts,contract_id',
            'department_id' => 'nullable|exists:departments,id',
            'job_title_id' => 'nullable|exists:job_titles,id',
            'basic_salary' => 'nullable|numeric|min:0',
            'contract_type' => 'required|in:pkwt,pkwtt,internship,freelance,daily',
            'contract_category' => 'required|in:new,renewal,addendum,amendment',
            'start_date' => 'required|date',
            'effective_date' => 'nullable|date|after_or_equal:start_date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'probation_end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string',
            'document_files' => 'nullable|array',
            'document_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120', // Max 5MB
        ]);

        $validator->sometimes('end_date', 'required|date|after_or_equal:start_date', function ($input) {
            return in_array($input->contract_type, ['pkwt', 'internship', 'freelance', 'daily']);
        });

        $validator->sometimes('probation_end_date', 'required|date|after_or_equal:start_date', function ($input) {
            return $input->contract_type === 'pkwtt';
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        
        $data['contract_number'] = $this->generateContractNumber();

        $data['start_date'] = Carbon::parse($data['start_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        if (!empty($data['effective_date'])) {
            $data['effective_date'] = Carbon::parse($data['effective_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }
        if (!empty($data['end_date'])) {
            $data['end_date'] = Carbon::parse($data['end_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }
        if (!empty($data['probation_end_date'])) {
            $data['probation_end_date'] = Carbon::parse($data['probation_end_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }

        $documentPaths = [];
        if ($request->hasFile('document_files')) {
            foreach ($request->file('document_files') as $file) {
                $documentPaths[] = $file->store('contracts', \App\Support\PrivateStorage::DISK);
            }
        }
        $data['document_path'] = $documentPaths;
        
        $data['status'] = 'draft';

        // Auto-calculate sequence_number per employee
        $lastSeq = EmployeeContract::where('employee_id', $data['employee_id'])
            ->max('sequence_number');
        $data['sequence_number'] = ($lastSeq ?? 0) + 1;

        // Effective date defaults to start_date if not specified
        if (empty($data['effective_date'])) {
            $data['effective_date'] = Carbon::parse($data['start_date'])->format('Y-m-d');
        }

        $contract = EmployeeContract::create($data);

        $this->syncEmployeeStatus($data['employee_id']);

        return redirect()->route('admin.employee-contracts.show', $contract->contract_id)->with('success', 'Kontrak karyawan berhasil ditambahkan.');
    }

    public function show(EmployeeContract $employee_contract): Response
    {
        $employee_contract->load(['employee', 'department', 'jobTitle', 'parentContract', 'childContracts']);

        // Build contract chain for timeline display
        $contractChain = $employee_contract->getContractChain();
        
        return Inertia::render('EmployeeContracts/Show', [
            'contract' => $employee_contract,
            'contractChain' => $contractChain,
        ]);
    }

    public function edit(EmployeeContract $employee_contract): Response
    {
        $employees = Employee::orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();
        $jobTitles = JobTitle::orderBy('name')->get();

        return Inertia::render('EmployeeContracts/Edit', [
            'contract' => $employee_contract,
            'employees' => $employees,
            'departments' => $departments,
            'jobTitles' => $jobTitles,
        ]);
    }

    public function update(Request $request, EmployeeContract $employee_contract)
    {
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'parent_contract_id' => 'nullable|exists:employee_contracts,contract_id',
            'department_id' => 'nullable|exists:departments,id',
            'job_title_id' => 'nullable|exists:job_titles,id',
            'basic_salary' => 'nullable|numeric|min:0',
            'contract_type' => 'required|in:pkwt,pkwtt,internship,freelance,daily',
            'contract_category' => 'required|in:new,renewal,addendum,amendment',
            'start_date' => 'required|date',
            'effective_date' => 'nullable|date|after_or_equal:start_date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'probation_end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string',
            'existing_documents' => 'nullable|array',
            'existing_documents.*' => 'string',
            'document_files' => 'nullable|array',
            'document_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
            'status' => 'nullable|in:draft,pending,active,rejected,expired,terminated',

        ]);

        $validator->sometimes('end_date', 'required|date|after_or_equal:start_date', function ($input) {
            return in_array($input->contract_type, ['pkwt', 'internship', 'freelance', 'daily']);
        });

        $validator->sometimes('probation_end_date', 'required|date|after_or_equal:start_date', function ($input) {
            return $input->contract_type === 'pkwtt';
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        $data['start_date'] = Carbon::parse($data['start_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        if (!empty($data['effective_date'])) {
            $data['effective_date'] = Carbon::parse($data['effective_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }
        if (!empty($data['end_date'])) {
            $data['end_date'] = Carbon::parse($data['end_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }
        if (!empty($data['probation_end_date'])) {
            $data['probation_end_date'] = Carbon::parse($data['probation_end_date'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }

        $existingDocuments = $request->input('existing_documents', []);
        $currentDocuments = $employee_contract->document_path ?? [];
        
        // Remove documents that are not in the new existing_documents array
        $documentsToDelete = array_diff($currentDocuments, $existingDocuments);
        foreach ($documentsToDelete as $docToDelete) {
            \App\Support\PrivateStorage::delete($docToDelete);
        }

        $finalDocuments = $existingDocuments;

        if ($request->hasFile('document_files')) {
            foreach ($request->file('document_files') as $file) {
                $finalDocuments[] = $file->store('contracts', \App\Support\PrivateStorage::DISK);
            }
        }
        
        $data['document_path'] = $finalDocuments;

        // remove status from data so it doesn't get updated unauthorized
        unset($data['status']);

        $employee_contract->update($data);

        $this->syncEmployeeStatus($employee_contract->employee_id);

        return redirect()->route('admin.employee-contracts.show', $employee_contract->contract_id)->with('success', 'Kontrak karyawan berhasil diperbarui.');
    }

    public function destroy(EmployeeContract $employee_contract)
    {
        $employee_contract->delete();

        $this->syncEmployeeStatus($employee_contract->employee_id);

        return redirect()->route('admin.employee-contracts.index')->with('success', 'Kontrak karyawan berhasil dipindahkan ke tempat sampah.');
    }

    public function submit(EmployeeContract $employee_contract)
    {
        $employee_contract->update(['status' => 'pending']);
        
        return redirect()->back()->with('success', 'Kontrak diajukan untuk persetujuan.');
    }

    public function approve(EmployeeContract $employee_contract)
    {
        $employee_contract->update(['status' => 'active']);
        $this->syncEmployeeStatus($employee_contract->employee_id);
        
        return redirect()->back()->with('success', 'Kontrak berhasil disetujui dan diaktifkan.');
    }

    public function reject(Request $request, EmployeeContract $employee_contract)
    {
        $employee_contract->update(['status' => 'rejected']);
        
        return redirect()->back()->with('success', 'Kontrak ditolak.');
    }

    public function revertToDraft(EmployeeContract $employee_contract)
    {
        $employee_contract->update(['status' => 'draft']);
        $this->syncEmployeeStatus($employee_contract->employee_id);
        
        return redirect()->back()->with('success', 'Kontrak berhasil dikembalikan ke Draft. Sekarang Anda dapat mengeditnya.');
    }

    public function restore($id)
    {
        $contract = EmployeeContract::withTrashed()->findOrFail($id);
        $contract->restore();
        
        $this->syncEmployeeStatus($contract->employee_id);

        return redirect()->back()->with('success', 'Kontrak berhasil dipulihkan.');
    }

    public function forceDestroy($id)
    {
        $contract = EmployeeContract::withTrashed()->findOrFail($id);

        if ($contract->document_path && is_array($contract->document_path)) {
            foreach ($contract->document_path as $path) {
                \App\Support\PrivateStorage::delete($path);
            }
        }

        $employeeId = $contract->employee_id;
        $contract->forceDelete();

        $this->syncEmployeeStatus($employeeId);

        return redirect()->back()->with('success', 'Kontrak berhasil dihapus secara permanen.');
    }

    public function generateNumber(Request $request)
    {
        $date = $request->input('date', Carbon::now()->format('Y-m-d'));
        $parsedDate = Carbon::parse($date);
        
        $prefix = 'CTR-' . $parsedDate->format('Ymd') . '-';
        
        $lastContract = EmployeeContract::withTrashed()
            ->where('contract_number', 'like', $prefix . '%')
            ->orderBy('contract_id', 'desc')
            ->first();
            
        $nextNumber = 1;
        if ($lastContract) {
            $lastSequence = (int) substr($lastContract->contract_number, -3);
            $nextNumber = $lastSequence + 1;
        }
        
        return response()->json([
            'contract_number' => $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT)
        ]);
    }

    /**
     * Contract type → Employment status mapping.
     * SAP-aligned: contract type determines the employment classification.
     */
    private const CONTRACT_TYPE_MAP = [
        'pkwt'       => 'contract',
        'pkwtt'      => 'permanent',
        'internship' => 'intern',
        'freelance'  => 'freelance',
        'daily'      => 'daily',
    ];

    private function syncEmployeeStatus($employeeId)
    {
        $today = Carbon::now();
        $activeContract = EmployeeContract::where('employee_id', $employeeId)
            ->where('status', 'active')
            ->where('start_date', '<=', $today)
            ->where(function($query) use ($today) {
                $query->where('end_date', '>=', $today)
                      ->orWhereNull('end_date');
            })
            ->orderBy('start_date', 'desc')
            ->first();

        $employee = Employee::with('user')->find($employeeId);
        if ($employee) {
            if ($activeContract) {
                // Map contract type to employment status using constant mapping
                $employmentStatus = self::CONTRACT_TYPE_MAP[$activeContract->contract_type] ?? 'contract';

                // Check for probation period (PKWTT with active probation)
                if ($activeContract->contract_type === 'pkwtt' 
                    && $activeContract->probation_end_date 
                    && Carbon::parse($activeContract->probation_end_date)->isFuture()) {
                    $employmentStatus = 'probation';
                }
                
                $employee->update([
                    'status' => 'active',
                    'employment_status' => $employmentStatus,
                    'department_id' => $activeContract->department_id,
                    'job_title_id' => $activeContract->job_title_id,
                ]);
                
                if ($employee->user) {
                    $employee->user->update([
                        'is_locked' => false,
                        'is_approved' => true
                    ]);
                }
            } else {
                if (!in_array($employee->status, ['terminated', 'resigned'])) {
                    $employee->update(['status' => 'inactive']);
                }
                if ($employee->user) {
                    if (!$employee->user->hasAnyRole(['administrator', 'executive_admin'])) {
                        $employee->user->update(['is_locked' => true]);
                    }
                }
            }
        }
    }

    public function renew(EmployeeContract $employee_contract)
    {
        $newContract = $employee_contract->replicate(['contract_id', 'contract_number', 'document_path', 'status', 'created_at', 'updated_at', 'deleted_at']);
        $newContract->status = 'draft';
        $newContract->parent_contract_id = $employee_contract->contract_id;
        $newContract->contract_category = 'renewal';
        $newContract->start_date = Carbon::now()->format('Y-m-d H:i:s');
        $newContract->end_date = null;
        $newContract->effective_date = Carbon::now()->format('Y-m-d H:i:s');
        
        // Auto-calculate sequence_number
        $lastSeq = EmployeeContract::where('employee_id', $employee_contract->employee_id)
            ->max('sequence_number');
        $newContract->sequence_number = ($lastSeq ?? 0) + 1;
        
        // Generate new contract number
        $prefix = 'CTR-' . Carbon::now()->format('Ymd') . '-';
        $lastContract = EmployeeContract::withTrashed()
            ->where('contract_number', 'like', $prefix . '%')
            ->orderBy('contract_id', 'desc')
            ->first();
            
        $nextNumber = 1;
        if ($lastContract) {
            $lastSequence = (int) substr($lastContract->contract_number, -3);
            $nextNumber = $lastSequence + 1;
        }
        $newContract->contract_number = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        
        $newContract->save();
        
        return redirect()->route('admin.employee-contracts.edit', $newContract->contract_id)->with('success', 'Draf kontrak perpanjangan berhasil dibuat dari kontrak sebelumnya.');
    }

    /**
     * Buat addendum/amendment dari kontrak yang ada.
     * Addendum mewarisi data dari kontrak induk tapi memungkinkan perubahan parsial
     * (misalnya: naik gaji, pindah departemen, pindah jabatan).
     */
    public function createAddendum(EmployeeContract $employee_contract)
    {
        $newContract = $employee_contract->replicate(['contract_id', 'contract_number', 'document_path', 'status', 'created_at', 'updated_at', 'deleted_at']);
        $newContract->status = 'draft';
        $newContract->parent_contract_id = $employee_contract->contract_id;
        $newContract->contract_category = 'addendum';
        $newContract->start_date = $employee_contract->start_date; // Same period as parent
        $newContract->end_date = $employee_contract->end_date;     // Same period as parent
        $newContract->effective_date = Carbon::now()->format('Y-m-d H:i:s');
        
        // Auto-calculate sequence_number
        $lastSeq = EmployeeContract::where('employee_id', $employee_contract->employee_id)
            ->max('sequence_number');
        $newContract->sequence_number = ($lastSeq ?? 0) + 1;
        
        // Generate new contract number with ADD prefix
        $prefix = 'ADD-' . Carbon::now()->format('Ymd') . '-';
        $lastAddendum = EmployeeContract::withTrashed()
            ->where('contract_number', 'like', $prefix . '%')
            ->orderBy('contract_id', 'desc')
            ->first();
            
        $nextNumber = 1;
        if ($lastAddendum) {
            $lastSequence = (int) substr($lastAddendum->contract_number, -3);
            $nextNumber = $lastSequence + 1;
        }
        $newContract->contract_number = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        
        $newContract->save();
        
        return redirect()->route('admin.employee-contracts.edit', $newContract->contract_id)->with('success', 'Draf addendum berhasil dibuat. Silakan ubah detail yang perlu diamandemen.');
    }

    private function generateContractNumber(): string
    {
        $prefix = 'CTR-' . Carbon::now()->format('Ymd') . '-';
        $lastContract = EmployeeContract::withTrashed()
            ->where('contract_number', 'like', $prefix . '%')
            ->orderBy('contract_id', 'desc')
            ->first();
            
        $nextNumber = 1;
        if ($lastContract) {
            $lastSequence = (int) substr($lastContract->contract_number, -3);
            $nextNumber = $lastSequence + 1;
        }
        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
