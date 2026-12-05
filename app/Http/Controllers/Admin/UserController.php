<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Services\PermissionMatrixService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-users', only: ['index', 'show']),
            new Middleware('can:create-users', only: ['create', 'store']),
            new Middleware('can:edit-users', only: ['edit', 'update', 'approve', 'toggleLock']),
            new Middleware('can:delete-users', only: ['archive', 'restore']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = User::with(['roles', 'branch']);

        $isTrashMode = $request->get('status') === 'trash';
        
        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        if (!$isTrashMode && $request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_approved', true);
            } elseif ($request->status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'name_asc': $query->orderBy('full_name', 'asc'); break;
                case 'name_desc': $query->orderBy('full_name', 'desc'); break;
                case 'oldest': $query->oldest('created_at'); break;
                case 'newest': default: $query->latest('created_at'); break;
            }
        } else {
            if ($isTrashMode) {
                $query->latest('deleted_at');
            } else {
                $query->latest('user_id'); 
            }
        }

        $users = $query->paginate(request('per_page', 10))->withQueryString(); 

        if ($isTrashMode) {
            $users->getCollection()->transform(function ($user) {
                $user->can_force_delete = $user->canBeForceDeleted();
                $user->has_transactions = !$user->can_force_delete && !$user->hasRole('administrator');
                return $user;
            });
        }

        // Format Roles & Branches untuk dropdown PrimeVue
        $roles = Role::orderBy('name')->get(['name as value', 'name as label']);
        
        $allowRegistration = config('app.allow_registration');
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $settingValue = \App\Models\Setting::getValue('allow_admin_registration', null);
                if ($settingValue !== null) {
                    $allowRegistration = in_array($settingValue, [true, 'true', '1', 1], true);
                }
            }
        } catch (\Throwable $th) {
            // Fallback
        }

        return Inertia::render('Users/Index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => $request->only(['search', 'role', 'status', 'sort']),
            'allowRegistration' => $allowRegistration
        ]);
    }

    public function create(PermissionMatrixService $matrixService): Response
    {
        $roles = Role::orderBy('name')->get(['name as value', 'name as label']);
        $branches = Branch::orderBy('name')->get(['id as value', 'name as label']); 
        
        $availableEmployees = \App\Models\Employee::whereNull('user_id')
            ->orderBy('first_name')
            ->get()
            ->map(function ($e) {
                $baseUsername = '';
                if ($e->email) {
                    $baseUsername = explode('@', $e->email)[0];
                } else {
                    $baseUsername = strtolower($e->first_name . ($e->last_name ? $e->last_name : ''));
                }
                $baseUsername = preg_replace('/[^a-zA-Z0-9]/', '', $baseUsername);

                return [
                    'value' => $e->id, 
                    'label' => trim($e->first_name . ' ' . $e->last_name),
                    'full_name' => trim($e->first_name . ' ' . $e->last_name),
                    'email' => $e->email ?? '',
                    'username_suggestion' => strtolower($baseUsername)
                ];
            });

        return Inertia::render('Users/Create', [
            'roles' => $roles,
            'branches' => $branches,
            'permissionDomains' => $matrixService->getGroupedPermissions(),
            'rolePermissionsMap' => $matrixService->getRolePermissionsMap(),
            'availableEmployees' => $availableEmployees
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        $user = User::create([
            'full_name' => $request->full_name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'branch_id' => $request->branch_id, 
            'is_approved' => true,
            'email_verified_at' => now(), 
            'avatar_path' => $avatarPath,
        ]);

        $user->assignRole($request->role);
        $user->syncPermissions($request->permissions ?? []);

        if ($request->filled('employee_id')) {
            \App\Models\Employee::where('id', $request->employee_id)->update(['user_id' => $user->user_id]);
        }

        return redirect()->route('admin.users.index')->with('success', 'Staf baru berhasil didaftarkan.');
    }

    public function edit(User $user, PermissionMatrixService $matrixService): Response
    {
        $roles = Role::orderBy('name')->get(['name as value', 'name as label']);
        $branches = Branch::orderBy('name')->get(['id as value', 'name as label']); 
        
        $user->load('employee');
        
        // Ambil role pertama (karena 1 user biasanya 1 role utama di sistem ini)
        $userRole = $user->roles->first()->name ?? null;

        // Ambil direct permissions (hak akses langsung) milik user tersebut
        $userHasPermissions = $user->getDirectPermissions()->pluck('name')->all();

        $availableEmployees = \App\Models\Employee::where(function($q) use ($user) {
                $q->whereNull('user_id')->orWhere('user_id', $user->user_id);
            })
            ->orderBy('first_name')
            ->get()
            ->map(fn($e) => ['value' => $e->id, 'label' => trim($e->first_name . ' ' . $e->last_name)]);

        return Inertia::render('Users/Edit', [
            'user' => $user,
            'roles' => $roles,
            'branches' => $branches,
            'userRole' => $userRole,
            'permissionDomains' => $matrixService->getGroupedPermissions(),
            'rolePermissionsMap' => $matrixService->getRolePermissionsMap(),
            'userHasPermissions' => $userHasPermissions,
            'availableEmployees' => $availableEmployees
        ]);
    }

    public function show(User $user): Response
    {
        $user->load(['employee', 'branch']);
        
        $userRole = $user->roles->first()->name ?? 'N/A';
        
        // Ambil direct permissions (hak akses khusus tambahan)
        $directPermissions = $user->getDirectPermissions()->pluck('name')->all();
        
        // Ambil seluruh permissions (gabungan dari role + direct permissions)
        $allPermissions = $user->getAllPermissions()->pluck('name')->all();

        return Inertia::render('Users/Show', [
            'user' => $user,
            'userRole' => $userRole,
            'directPermissions' => $directPermissions,
            'allPermissions' => $allPermissions
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->user_id, 'user_id')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->user_id, 'user_id')],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'is_locked' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        // Validasi keamanan penguncian jika ada perubahan status is_locked
        if ($request->has('is_locked') && $request->boolean('is_locked') !== $user->is_locked) {
            if ($user->user_id === Auth::id()) {
                return back()->withErrors(['is_locked' => 'Anda tidak bisa mengubah status kunci akun Anda sendiri.']);
            }
            if ($user->hasRole('administrator')) {
                return back()->withErrors(['is_locked' => 'Akun dengan role Administrator tidak dapat dikunci demi keamanan sistem.']);
            }
            if ($user->hasRole('executive_admin') && !Auth::user()->hasRole('administrator')) {
                return back()->withErrors(['is_locked' => 'Hanya Administrator yang memiliki wewenang untuk menangguhkan atau membuka kunci akun Executive Admin.']);
            }
        }

        $userData = $request->except('password', 'role', 'avatar', 'remove_avatar');

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $userData['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        } elseif ($request->boolean('remove_avatar')) {
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $userData['avatar_path'] = null;
        }

        $user->update($userData);
        $user->syncRoles($request->role);
        $user->syncPermissions($request->permissions ?? []);

        if ($request->has('employee_id')) {
            $user->load('employee');
            if ($user->employee && $user->employee->id != $request->employee_id) {
                $user->employee->update(['user_id' => null]);
            }
            if ($request->employee_id) {
                \App\Models\Employee::where('id', $request->employee_id)->update(['user_id' => $user->user_id]);
            }
        }

        return redirect()->route('admin.users.index')->with('success', 'Data staf berhasil diperbarui.');
    }

    public function approve(User $user): RedirectResponse
    {
        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa menyetujui akun Anda sendiri.');
        }

        $user->update([
            'is_approved' => true,
            'email_verified_at' => now(), 
        ]);

        return back()->with('success', 'Akun staf ' . $user->full_name . ' telah disetujui dan diverifikasi.');
    }

    public function archive(User $user): RedirectResponse
    {
        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        if ($user->hasRole('administrator')) {
            return back()->with('error', 'Sistem menolak! Akun dengan role Administrator tidak dapat dinonaktifkan.');
        }

        if ($user->hasRole('executive_admin') && User::role('executive_admin')->count() === 1) {
            return back()->with('error', 'Sistem membutuhkan setidaknya satu Executive Admin yang aktif.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Staf berhasil dinonaktifkan dan dipindahkan ke arsip.');
    }

    public function restore($id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        
        return back()->with('success', 'Akun staf ' . $user->full_name . ' telah dipulihkan dan diaktifkan kembali.');
    }

    /**
     * Hapus akun staf secara permanen (hanya jika bersih tanpa riwayat transaksi ERP).
     */
    public function forceDelete($id): RedirectResponse
    {
        if (!Auth::user()->can('delete-users')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus staf secara permanen.');
        }

        $user = User::withTrashed()->findOrFail($id);

        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Sistem menolak! Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->hasRole('administrator')) {
            return back()->with('error', 'Sistem menolak! Akun dengan role Administrator tidak dapat dihapus.');
        }

        if ($user->hasRole('executive_admin') && User::role('executive_admin')->count() === 1) {
            return back()->with('error', 'Sistem membutuhkan setidaknya satu Executive Admin yang aktif.');
        }

        if (!$user->canBeForceDeleted()) {
            return back()->with('error', 'Sistem menolak! Akun staf "' . $user->full_name . '" tidak dapat dihapus permanen karena telah memiliki riwayat data/transaksi dalam sistem ERP (jejak audit akuntansi). Akun ini hanya dapat diarsipkan/dinonaktifkan.');
        }

        // 1. Lepaskan relasi ke data Employee jika tertaut
        \App\Models\Employee::where('user_id', $user->user_id)->update(['user_id' => null]);

        // 2. Bersihkan pivot announcement jika ada
        if (\Illuminate\Support\Facades\Schema::hasTable('announcement_user')) {
            \Illuminate\Support\Facades\DB::table('announcement_user')->where('user_id', $user->user_id)->delete();
        }

        // 3. Hapus foto avatar dari storage
        if ($user->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
        }

        // 4. Lepaskan role dan direct permission
        $user->roles()->detach();
        $user->permissions()->detach();

        // 5. Eksekusi force delete
        $fullName = $user->full_name;
        $user->forceDelete();

        return back()->with('success', 'Akun staf "' . $fullName . '" berhasil dihapus secara permanen dari sistem.');
    }

    /**
     * Mengunci atau membuka kunci akun staf secara instan.
     */
    public function toggleLock(User $user): RedirectResponse
    {
        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa mengunci akun Anda sendiri!');
        }

        // 1. Superadmin tidak bisa dikunci/ditangguhkan oleh siapa pun
        if ($user->hasRole('administrator')) {
            return back()->with('error', 'Sistem menolak! Akun dengan role Administrator tidak dapat dikunci.');
        }

        // 2. Admin tidak bisa dikunci/ditangguhkan oleh sesama Admin (Hanya Administrator yang bisa)
        if ($user->hasRole('executive_admin') && !Auth::user()->hasRole('administrator')) {
            return back()->with('error', 'Hanya Administrator yang memiliki wewenang untuk menangguhkan akun Executive Admin.');
        }

        $user->update([
            'is_locked' => !$user->is_locked,
        ]);

        $status = $user->is_locked ? 'dikunci/ditangguhkan' : 'dibuka kuncinya';
        return back()->with('success', "Akun staf {$user->full_name} berhasil {$status}.");
    }

    /**
     * Membuka atau menutup pendaftaran admin baru (hanya Superadmin).
     */
    public function toggleRegistration(Request $request): RedirectResponse
    {
        if (!Auth::user()->hasRole('administrator')) {
            abort(403, 'Hanya administrator yang dapat mengubah pengaturan pendaftaran.');
        }

        $current = config('app.allow_registration');
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $settingValue = \App\Models\Setting::getValue('allow_admin_registration', null);
                if ($settingValue !== null) {
                    $current = in_array($settingValue, [true, 'true', '1', 1], true);
                }
            }
        } catch (\Throwable $th) {}

        $newVal = $current ? 'false' : 'true';

        \App\Models\Setting::updateOrCreate(
            ['key' => 'allow_admin_registration'],
            ['value' => $newVal]
        );

        $status = $newVal === 'true' ? 'dibuka' : 'ditutup';
        return back()->with('success', "Pendaftaran admin publik berhasil {$status}.");
    }
}
