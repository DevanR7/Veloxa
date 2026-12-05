<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobTitle;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class JobTitleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-job-titles', only: ['index', 'show']),
            new Middleware('can:create-job-titles', only: ['create', 'store']),
            new Middleware('can:edit-job-titles', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('can:delete-job-titles', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $tab = $request->query('tab', 'all');
        $search = trim($request->query('search', ''));
        $level = $request->query('level', '');

        $query = JobTitle::withCount('employees')
            ->when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when(!empty($level), function ($q) use ($level) {
                $q->where('level', (int)$level);
            });

        // Filter tab status
        if ($tab === 'active') {
            $query->where('is_active', true);
        } elseif ($tab === 'inactive') {
            $query->where('is_active', false);
        }

        // Ordered by level desc (5=Director down to 1=Staff), then name asc
        $jobTitles = $query->orderBy('level', 'desc')
            ->orderBy('name', 'asc')
            ->paginate($request->query('per_page', 15))
            ->withQueryString();

        // Map level label and salary range for frontend
        $jobTitles->getCollection()->transform(function ($jobTitle) {
            return array_merge($jobTitle->toArray(), [
                'level_label' => $jobTitle->level_label,
                'salary_range' => $jobTitle->salary_range,
            ]);
        });

        // Counter untuk TabSwitcher
        $counts = [
            'all' => JobTitle::count(),
            'active' => JobTitle::where('is_active', true)->count(),
            'inactive' => JobTitle::where('is_active', false)->count(),
        ];

        // 4 KPI Summary Cards
        $kpis = [
            'total_job_titles' => JobTitle::count(),
            'active_job_titles' => JobTitle::where('is_active', true)->count(),
            'managerial_titles' => JobTitle::whereIn('level', [4, 5])->count(),
            'total_employees' => Employee::whereNotNull('job_title_id')->count(),
        ];

        $levelFilterOptions = [
            ['value' => '', 'label' => 'Semua Level / Grade'],
            ...array_map(fn($k, $v) => ['value' => (string)$k, 'label' => "Level {$k}: {$v}"], array_keys(JobTitle::LEVEL_LABELS), array_values(JobTitle::LEVEL_LABELS))
        ];

        return Inertia::render('JobTitles/Index', [
            'jobTitles' => $jobTitles,
            'counts' => $counts,
            'kpis' => $kpis,
            'filters' => [
                'search' => $search,
                'tab' => $tab,
                'level' => $level,
            ],
            'levelFilterOptions' => $levelFilterOptions,
        ]);
    }

    public function create(): Response
    {
        $levelOptions = array_map(fn($k, $v) => ['value' => (int)$k, 'label' => "Level {$k}: {$v}"], array_keys(JobTitle::LEVEL_LABELS), array_values(JobTitle::LEVEL_LABELS));

        return Inertia::render('JobTitles/Create', [
            'levelOptions' => $levelOptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:20|unique:job_titles,code',
            'name' => 'required|string|max:255',
            'level' => 'required|integer|min:1|max:5',
            'min_salary' => 'nullable|numeric|min:0',
            'max_salary' => 'nullable|numeric|min:0|gte:min_salary',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        if (!empty($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        JobTitle::create($validated);

        return redirect()->route('admin.job-titles.index')->with('success', 'Jabatan baru berhasil ditambahkan.');
    }

    public function show(JobTitle $jobTitle): Response
    {
        $jobTitle->load([
            'employees' => function ($q) {
                $q->with('department')->orderBy('first_name');
            }
        ]);

        return Inertia::render('JobTitles/Show', [
            'jobTitle' => array_merge($jobTitle->toArray(), [
                'level_label' => $jobTitle->level_label,
                'salary_range' => $jobTitle->salary_range,
            ]),
            'employeesCount' => $jobTitle->employees()->count(),
        ]);
    }

    public function edit(JobTitle $jobTitle): Response
    {
        $levelOptions = array_map(fn($k, $v) => ['value' => (int)$k, 'label' => "Level {$k}: {$v}"], array_keys(JobTitle::LEVEL_LABELS), array_values(JobTitle::LEVEL_LABELS));

        return Inertia::render('JobTitles/Edit', [
            'jobTitle' => $jobTitle,
            'levelOptions' => $levelOptions,
        ]);
    }

    public function update(Request $request, JobTitle $jobTitle): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:20|unique:job_titles,code,' . $jobTitle->id,
            'name' => 'required|string|max:255',
            'level' => 'required|integer|min:1|max:5',
            'min_salary' => 'nullable|numeric|min:0',
            'max_salary' => 'nullable|numeric|min:0|gte:min_salary',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        if (!empty($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        $jobTitle->update($validated);

        return redirect()->route('admin.job-titles.index')->with('success', "Jabatan '{$jobTitle->name}' berhasil diperbarui.");
    }

    public function toggleStatus(JobTitle $jobTitle): RedirectResponse
    {
        $jobTitle->is_active = !$jobTitle->is_active;
        $jobTitle->save();

        $statusText = $jobTitle->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status jabatan '{$jobTitle->name}' berhasil {$statusText}.");
    }

    public function destroy(JobTitle $jobTitle): RedirectResponse
    {
        $employeeCount = $jobTitle->employees()->count();
        if ($employeeCount > 0) {
            return back()->with('error', "Jabatan '{$jobTitle->name}' tidak dapat dihapus karena masih dipegang oleh {$employeeCount} karyawan aktif.");
        }

        $name = $jobTitle->name;
        $jobTitle->delete();

        return redirect()->route('admin.job-titles.index')->with('success', "Jabatan '{$name}' berhasil dihapus.");
    }
}
