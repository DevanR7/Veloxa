<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-departments');

        $query = Department::withCount('employees')
            ->with('parent')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
            });

        // Build flat list with parent info for table view
        $departments = $query->latest()
            ->paginate(request('per_page', 10))
            ->withQueryString();

        // Build tree structure for hierarchy display
        $departmentTree = Department::roots()
            ->with('allChildren')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // All departments for parent dropdown (exclude current when editing)
        $allDepartments = Department::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'level', 'parent_department_id']);

        return Inertia::render('Departments/Index', [
            'departments' => $departments,
            'departmentTree' => $departmentTree,
            'allDepartments' => $allDepartments,
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-departments');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code',
            'parent_department_id' => 'nullable|exists:departments,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        // Auto-calculate level
        $validated['level'] = 0;
        if (!empty($validated['parent_department_id'])) {
            $parent = Department::find($validated['parent_department_id']);
            $validated['level'] = $parent ? $parent->level + 1 : 0;
        }

        Department::create($validated);

        return back()->with('success', 'Departemen berhasil ditambahkan.');
    }

    public function update(Request $request, Department $department)
    {
        Gate::authorize('edit-departments');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code,' . $department->id,
            'parent_department_id' => 'nullable|exists:departments,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        // Prevent setting parent to self or own descendant
        if (!empty($validated['parent_department_id'])) {
            if ($validated['parent_department_id'] == $department->id) {
                return back()->with('error', 'Departemen tidak bisa menjadi parent dari dirinya sendiri.');
            }
            
            $descendantIds = $department->getAllDescendantIds();
            if (in_array($validated['parent_department_id'], $descendantIds)) {
                return back()->with('error', 'Tidak bisa memilih sub-departemen sebagai parent (circular reference).');
            }

            $parent = Department::find($validated['parent_department_id']);
            $validated['level'] = $parent ? $parent->level + 1 : 0;
        } else {
            $validated['level'] = 0;
        }

        $department->update($validated);

        // Update children levels recursively
        $this->updateChildLevels($department);

        return back()->with('success', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {
        Gate::authorize('delete-departments');

        if ($department->employees()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus departemen yang masih memiliki karyawan.');
        }

        if ($department->children()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus departemen yang masih memiliki sub-departemen.');
        }

        $department->delete();

        return back()->with('success', 'Departemen berhasil dihapus.');
    }

    /**
     * Recursively update child department levels when parent changes.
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
