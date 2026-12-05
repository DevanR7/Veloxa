<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-departments', only: ['index', 'show']),
            new Middleware('can:create-departments', only: ['create', 'store']),
            new Middleware('can:edit-departments', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('can:delete-departments', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $tab = $request->query('tab', 'all');
        $search = trim($request->query('search', ''));

        // Query dasar
        $query = Department::withCount('employees')
            ->with('parent')
            ->when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('code', 'like', "%{$search}%");
                });
            });

        // Filter tab status
        if ($tab === 'active') {
            $query->where('is_active', true);
        } elseif ($tab === 'inactive') {
            $query->where('is_active', false);
        }

        // Flat list terurut hierarki level & nama
        $departments = $query->orderBy('level', 'asc')
            ->orderBy('name', 'asc')
            ->paginate($request->query('per_page', 15))
            ->withQueryString();

        // Counter untuk TabSwitcher
        $counts = [
            'all' => Department::count(),
            'active' => Department::where('is_active', true)->count(),
            'inactive' => Department::where('is_active', false)->count(),
        ];

        // 4 KPI Summary Cards
        $kpis = [
            'total_departments' => Department::count(),
            'active_departments' => Department::where('is_active', true)->count(),
            'root_departments' => Department::roots()->count(),
            'total_employees' => Employee::whereNotNull('department_id')->count(),
        ];

        // Tree structure hierarki untuk visualisasi bagan organisasi
        $departmentTree = Department::roots()
            ->withCount('employees')
            ->with('allChildren')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('Departments/Index', [
            'departments' => $departments,
            'departmentTree' => $departmentTree,
            'counts' => $counts,
            'kpis' => $kpis,
            'filters' => [
                'search' => $search,
                'tab' => $tab,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Departments/Create', [
            'parentDepartments' => $this->getParentDepartmentOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code',
            'parent_department_id' => 'nullable|exists:departments,id',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        if (!empty($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        // Auto-calculate level
        $validated['level'] = 0;
        if (!empty($validated['parent_department_id'])) {
            $parent = Department::find($validated['parent_department_id']);
            $validated['level'] = $parent ? $parent->level + 1 : 0;
        }

        Department::create($validated);

        return redirect()->route('admin.departments.index')->with('success', 'Departemen baru berhasil ditambahkan.');
    }

    public function show(Department $department): Response
    {
        $department->load([
            'parent',
            'children.employees',
            'employees' => function ($q) {
                $q->with('jobTitle')->orderBy('first_name');
            }
        ]);

        return Inertia::render('Departments/Show', [
            'department' => $department,
            'employeesCount' => $department->employees()->count(),
        ]);
    }

    public function edit(Department $department): Response
    {
        return Inertia::render('Departments/Edit', [
            'department' => $department->load('parent'),
            'parentDepartments' => $this->getParentDepartmentOptions($department->id),
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code,' . $department->id,
            'parent_department_id' => 'nullable|exists:departments,id',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        if (!empty($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        // Proteksi circular reference
        if (!empty($validated['parent_department_id'])) {
            if ($validated['parent_department_id'] == $department->id) {
                return back()->with('error', 'Departemen tidak bisa menjadi induk dari dirinya sendiri.');
            }
            
            $descendantIds = $department->getAllDescendantIds();
            if (in_array($validated['parent_department_id'], $descendantIds)) {
                return back()->with('error', 'Tidak bisa memilih sub-departemen turunan sebagai induk (circular reference).');
            }

            $parent = Department::find($validated['parent_department_id']);
            $validated['level'] = $parent ? $parent->level + 1 : 0;
        } else {
            $validated['level'] = 0;
        }

        $department->update($validated);

        // Update level anak secara rekursif
        $this->updateChildLevels($department);

        return redirect()->route('admin.departments.index')->with('success', "Departemen '{$department->name}' berhasil diperbarui.");
    }

    public function toggleStatus(Department $department): RedirectResponse
    {
        $department->is_active = !$department->is_active;
        $department->save();

        $statusText = $department->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status departemen '{$department->name}' berhasil {$statusText}.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        $employeeCount = $department->employees()->count();
        if ($employeeCount > 0) {
            return back()->with('error', "Departemen '{$department->name}' tidak dapat dihapus karena masih menaungi {$employeeCount} karyawan aktif.");
        }

        $childrenCount = $department->children()->count();
        if ($childrenCount > 0) {
            return back()->with('error', "Departemen '{$department->name}' tidak dapat dihapus karena masih memiliki {$childrenCount} sub-departemen turunan.");
        }

        $name = $department->name;
        $department->delete();

        return redirect()->route('admin.departments.index')->with('success', "Departemen '{$name}' berhasil dihapus.");
    }

    /**
     * Opsi induk departemen berjenjang untuk dropdown.
     */
    private function getParentDepartmentOptions(?int $excludeDepartmentId = null): array
    {
        $query = Department::where('is_active', true)
            ->orderBy('level')
            ->orderBy('name');

        if ($excludeDepartmentId) {
            $dept = Department::find($excludeDepartmentId);
            $excludeIds = $dept ? array_merge([$excludeDepartmentId], $dept->getAllDescendantIds()) : [$excludeDepartmentId];
            $query->whereNotIn('id', $excludeIds);
        }

        return $query->get(['id', 'name', 'code', 'level', 'parent_department_id'])
            ->map(function ($dept) {
                $prefix = $dept->level > 0 ? str_repeat('— ', $dept->level) : '';
                return [
                    'id' => $dept->id,
                    'name' => $prefix . $dept->name . ($dept->code ? " ({$dept->code})" : ''),
                    'raw_name' => $dept->name,
                    'code' => $dept->code,
                    'level' => $dept->level,
                ];
            })
            ->toArray();
    }

    /**
     * Update level anak secara rekursif saat level induk berubah.
     */
    private function updateChildLevels(Department $department): void
    {
        $children = Department::where('parent_department_id', $department->id)->get();
        
        foreach ($children as $child) {
            $child->update(['level' => $department->level + 1]);
            $this->updateChildLevels($child);
        }
    }
}
