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

        $departments = Department::withCount('employees')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Departments/Index', [
            'departments' => $departments,
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-departments');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code',
            'is_active' => 'boolean',
        ]);

        Department::create($validated);

        return back()->with('success', 'Departemen berhasil ditambahkan.');
    }

    public function update(Request $request, Department $department)
    {
        Gate::authorize('edit-departments');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code,' . $department->id,
            'is_active' => 'boolean',
        ]);

        $department->update($validated);

        return back()->with('success', 'Departemen berhasil diperbarui.');
    }

    public function destroy(Department $department)
    {
        Gate::authorize('delete-departments');

        if ($department->employees()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus departemen yang masih memiliki karyawan.');
        }

        $department->delete();

        return back()->with('success', 'Departemen berhasil dihapus.');
    }
}
