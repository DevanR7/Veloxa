<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-roles', only: ['index']),
            new Middleware('can:create-roles', only: ['create', 'store']),
            new Middleware('can:edit-roles', only: ['edit', 'update']),
            new Middleware('can:delete-roles', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        // Ambil role beserta jumlah permission-nya untuk ditampilkan di tabel
        $roles = Role::with('permissions')->paginate(request('per_page', 10))->withQueryString();
        
        return Inertia::render('Roles/Index', [
            'roles' => $roles
        ]);
    }

    public function create(): Response
    {
        // Mengelompokkan berdasarkan modul (misal: 'view-users' -> grup 'users')
        $permissions = Permission::all()->groupBy(function ($permission) {
            $parts = explode('-', $permission->name);
            return count($parts) > 1 ? $parts[1] : $parts[0];
        });

        return Inertia::render('Roles/Create', [
            'permissions' => $permissions
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('name')) {
            $request->merge(['name' => Str::slug($request->name)]);
        }

        $validated = $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'nullable|array',
        ]);

        $role = Role::create(['name' => $validated['name']]);

        if (!empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        return redirect()->route('admin.roles.index')->with('success', 'Role baru berhasil dibuat.');
    }

    public function edit(Role $role): Response
    {
        $permissions = Permission::all()->groupBy(function ($permission) {
            $parts = explode('-', $permission->name);
            return count($parts) > 1 ? $parts[1] : $parts[0];
        });

        // Hanya kirim array of strings berisi nama permission yang dimiliki role
        $roleHasPermissions = $role->permissions->pluck('name')->all();

        return Inertia::render('Roles/Edit', [
            'role' => $role,
            'permissions' => $permissions,
            'roleHasPermissions' => $roleHasPermissions
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($request->has('name') && !in_array($role->name, ['executive_admin', 'administrator'])) {
            $request->merge(['name' => Str::slug($request->name)]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', Rule::unique('roles')->ignore($role->id)],
            'permissions' => 'nullable|array',
        ]);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'executive_admin' || $role->name === 'administrator') {
            return back()->with('error', 'Role sistem inti tidak boleh dihapus.');
        }

        $userCount = $role->users()->count();
        if ($userCount > 0) {
            return back()->with('error', 'Role "' . $role->name . '" tidak bisa dihapus karena masih digunakan oleh ' . $userCount . ' user.');
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role berhasil dihapus.');
    }
}
