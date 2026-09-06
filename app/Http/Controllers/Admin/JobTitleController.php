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
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(request('per_page', 10))
            ->withQueryString();
            
        // Map level label and salary range for frontend
        $jobTitles->getCollection()->transform(function ($jobTitle) {
            return array_merge($jobTitle->toArray(), [
                'level_label' => $jobTitle->level_label,
                'salary_range' => $jobTitle->salary_range,
            ]);
        });

        return Inertia::render('JobTitles/Index', [
            'jobTitles' => $jobTitles,
            'filters' => $request->only(['search']),
            'levelOptions' => array_map(fn($k, $v) => ['value' => $k, 'label' => $v], array_keys(JobTitle::LEVEL_LABELS), array_values(JobTitle::LEVEL_LABELS))
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-job-titles');

        $validated = $request->validate([
            'code' => 'nullable|string|max:20|unique:job_titles,code',
            'name' => 'required|string|max:255',
            'level' => 'required|integer|min:1|max:5',
            'min_salary' => 'nullable|numeric|min:0',
            'max_salary' => 'nullable|numeric|min:0|gte:min_salary',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        JobTitle::create($validated);

        return back()->with('success', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $request, JobTitle $jobTitle)
    {
        Gate::authorize('edit-job-titles');

        $validated = $request->validate([
            'code' => 'nullable|string|max:20|unique:job_titles,code,' . $jobTitle->id,
            'name' => 'required|string|max:255',
            'level' => 'required|integer|min:1|max:5',
            'min_salary' => 'nullable|numeric|min:0',
            'max_salary' => 'nullable|numeric|min:0|gte:min_salary',
            'description' => 'nullable|string',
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
