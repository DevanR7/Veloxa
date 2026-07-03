<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobTitle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;

class JobTitleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-job-titles');

        $jobTitles = JobTitle::withCount('employees')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('JobTitles/Index', [
            'jobTitles' => $jobTitles,
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-job-titles');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        JobTitle::create($validated);

        return back()->with('success', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $request, JobTitle $jobTitle)
    {
        Gate::authorize('edit-job-titles');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $jobTitle->update($validated);

        return back()->with('success', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(JobTitle $jobTitle)
    {
        Gate::authorize('delete-job-titles');

        if ($jobTitle->employees()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus jabatan yang masih dimiliki karyawan.');
        }

        $jobTitle->delete();

        return back()->with('success', 'Jabatan berhasil dihapus.');
    }
}
