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
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-users', only: ['index', 'show']),
            new Middleware('can:create-users', only: ['create', 'store']),
            new Middleware('can:edit-users', only: ['edit', 'update', 'approve']),
            new Middleware('can:delete-users', only: ['restore']),
        ];
    }

    public function index(Request $request)
    {
        $query = User::with(['roles', 'branch']);

        $isTrashMode = $request->get('status') === 'trash';
        
        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        // 1. Filter Pencarian Teks
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // 2. Filter Berdasarkan Role
        if ($request->filled('role')) {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // 3. Filter Status (Aktif / Pending) - Abaikan jika mode trash
        if (!$isTrashMode && $request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_approved', true);
            } elseif ($request->status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        // 4. Pengurutan (Sort By)
        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'name_asc':
                    $query->orderBy('full_name', 'asc');
                    break;
                case 'name_desc':
                    $query->orderBy('full_name', 'desc');
                    break;
                case 'oldest':
                    $query->oldest('created_at');
                    break;
                case 'newest':
                default:
                    $query->latest('created_at');
                    break;
            }
        } else {
            // Default: Terhapus urut by deleted_at, Aktif urut by id
            if ($isTrashMode) {
                $query->latest('deleted_at');
            } else {
                $query->latest('user_id'); 
            }
        }

        $users = $query->paginate(10)->withQueryString(); 
        $roles = Role::all();

        return view('admin.users.index', compact('users', 'roles', 'isTrashMode'));
    }

    public function create()
    {
        $roles = Role::all();
        $branches = Branch::orderBy('name')->get(); 
        
        return view('admin.users.create', compact('roles', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'branch_id' => ['nullable', 'exists:branches,id'], // VALIDASI CABANG
            'sales_code' => ['nullable', 'string', 'max:10', 'unique:users,sales_code'],
            'nik' => ['nullable', 'string', 'max:20', Rule::unique('users')],
            'address' => ['nullable', 'string'],
            'phone_number' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'full_name' => $request->full_name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'branch_id' => $request->branch_id, 
            'sales_code' => $request->sales_code,
            'is_approved' => true,
            'email_verified_at' => now(), // <--- SUNTIKAN WAKTU VERIFIKASI OTOMATIS
            'nik' => $request->nik,
            'address' => $request->address,
            'phone_number' => $request->phone_number,
        ]);

        $user->assignRole($request->role);

        return redirect()->route('admin.users.index')->with('success', 'Staf baru berhasil didaftarkan.');
    }

    public function show(User $user)
    {
        $user->load(['roles', 'branch']);
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $roles = Role::all();
        $branches = Branch::orderBy('name')->get(); 
        
        return view('admin.users.edit', compact('user', 'roles', 'branches'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->user_id, 'user_id')],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->user_id, 'user_id')],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'branch_id' => ['nullable', 'exists:branches,id'], // VALIDASI CABANG
            'sales_code' => ['nullable', 'string', 'max:10', Rule::unique('users')->ignore($user->user_id, 'user_id')],
            'nik' => ['nullable', 'string', 'max:20', Rule::unique('users')->ignore($user->user_id, 'user_id')],
            'address' => ['nullable', 'string'],
            'phone_number' => ['nullable', 'string', 'max:20'],
        ]);

        $userData = $request->except('password', 'role');

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);
        $user->syncRoles($request->role);

        return redirect()->route('admin.users.index')->with('success', 'Data staf berhasil diperbarui.');
    }

    public function approve(User $user): RedirectResponse
    {
        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa menyetujui akun Anda sendiri.');
        }

        $user->update([
            'is_approved' => true,
            'email_verified_at' => now(), // <--- SUNTIKAN WAKTU VERIFIKASI OTOMATIS
        ]);

        return back()->with('success', 'Akun staf ' . $user->full_name . ' telah disetujui dan diverifikasi.');
    }

    public function archive(User $user): RedirectResponse
    {
        if ($user->user_id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        if ($user->hasRole('superadmin')) {
            return back()->with('error', 'Sistem menolak! Akun dengan role Superadmin tidak dapat dinonaktifkan.');
        }

        if ($user->hasRole('admin') && User::role('admin')->count() === 1) {
            return back()->with('error', 'Sistem membutuhkan setidaknya satu Admin yang aktif.');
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
}