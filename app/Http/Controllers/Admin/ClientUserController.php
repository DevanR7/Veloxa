<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ClientUserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-client-users', only: ['index', 'show']),
            new Middleware('can:create-client-users', only: ['create', 'store']),
            new Middleware('can:edit-client-users', only: ['edit', 'update', 'toggleLock']),
            new Middleware('can:delete-client-users', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');

        $users = ClientUser::with('clients')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', function ($query) {
                $query->where('is_locked', false);
            })
            ->when($status === 'locked', function ($query) {
                $query->where('is_locked', true);
            })
            ->orderBy('name')
            ->paginate(request('per_page', 15))
            ->withQueryString();

        return Inertia::render('ClientUsers/Index', [
            'clientUsers' => $users,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(Request $request)
    {
        // Get all clients to show in the multiselect
        $clients = Client::orderBy('client_name')->get(['client_id', 'client_name']);
        
        return Inertia::render('ClientUsers/Create', [
            'clients' => $clients,
            'prefill' => [
                'client_id' => $request->query('client_id') ? (int) $request->query('client_id') : null,
                'name' => $request->query('name', ''),
                'email' => $request->query('email', ''),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|email|max:100|unique:client_users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'clients' => 'nullable|array',
            'clients.*.client_id' => 'required|exists:clients,client_id',
            'clients.*.role' => 'required|string|in:admin,staff',
        ]);

        DB::transaction(function () use ($validated) {
            $user = ClientUser::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_locked' => false,
            ]);

            if (!empty($validated['clients'])) {
                $pivotData = [];
                foreach ($validated['clients'] as $index => $clientData) {
                    $pivotData[$clientData['client_id']] = [
                        'is_default' => $index === 0, // First client is default
                        'role' => $clientData['role']
                    ];
                }
                $user->clients()->sync($pivotData);
            }
        });

        return redirect()->route('admin.client-users.index')
            ->with('success', 'Akun portal klien berhasil dibuat.');
    }

    public function edit(ClientUser $clientUser)
    {
        $clientUser->load('clients');
        $clients = Client::orderBy('client_name')->get(['client_id', 'client_name']);

        return Inertia::render('ClientUsers/Edit', [
            'clientUser' => $clientUser,
            'clients' => $clients
        ]);
    }

    public function update(Request $request, ClientUser $clientUser)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|email|max:100|unique:client_users,email,' . $clientUser->client_user_id . ',client_user_id',
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'clients' => 'nullable|array',
            'clients.*.client_id' => 'required|exists:clients,client_id',
            'clients.*.role' => 'required|string|in:admin,staff',
        ]);

        DB::transaction(function () use ($validated, $clientUser) {
            $updateData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $clientUser->update($updateData);

            if (isset($validated['clients'])) {
                $pivotData = [];
                foreach ($validated['clients'] as $index => $clientData) {
                    $pivotData[$clientData['client_id']] = [
                        'is_default' => $index === 0,
                        'role' => $clientData['role']
                    ];
                }
                $clientUser->clients()->sync($pivotData);
            } else {
                $clientUser->clients()->sync([]);
            }
        });

        return redirect()->route('admin.client-users.index')
            ->with('success', 'Akun portal klien berhasil diperbarui.');
    }

    public function toggleLock(ClientUser $clientUser)
    {
        $clientUser->update([
            'is_locked' => !$clientUser->is_locked
        ]);

        $status = $clientUser->is_locked ? 'dinonaktifkan' : 'diaktifkan';
        
        return back()->with('success', "Akun portal klien berhasil {$status}.");
    }

    public function destroy(ClientUser $clientUser)
    {
        $clientUser->delete();
        return redirect()->route('admin.client-users.index')
            ->with('success', 'Akun portal klien berhasil dihapus.');
    }
}
