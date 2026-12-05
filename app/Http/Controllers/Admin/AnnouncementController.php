<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-announcements', only: ['index']),
            new Middleware('can:create-announcements', only: ['create', 'store']),
            new Middleware('can:edit-announcements', only: ['edit', 'update']),
            new Middleware('can:delete-announcements', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Announcement::query();

        // Target audience filter (default to client)
        $audience = $request->get('audience', 'client');
        $query->where('target_audience', $audience);

        if ($request->get('status') === 'deleted') {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
            });
        }

        $announcements = $query->latest()->paginate(request('per_page', 15))->withQueryString();

        return Inertia::render('Announcements/Index', [
            'announcementList' => $announcements,
            'filters' => $request->only(['search', 'status', 'audience'])
        ]);
    }

    public function create(Request $request): Response
    {
        $audience = $request->get('audience', 'client');
        if (!in_array($audience, ['client', 'staff'])) {
            $audience = 'client';
        }

        // Format klien untuk PrimeVue Dropdown
        $clients = Client::orderBy('client_name')->get(['client_id as value', 'client_name as label']);
        $users = User::orderBy('full_name')->get(['user_id as value', 'full_name as label']);

        return Inertia::render('Announcements/Create', [
            'initialAudience' => $audience,
            'clients' => $clients,
            'users' => $users
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'           => 'nullable|string|max:255',
            'content'         => 'required|string',
            'type'            => 'required|in:broadcast,targeted',
            'target_audience' => 'required|in:client,staff',
            'is_active'       => 'nullable|boolean',
            'client_ids'      => 'required_if:type,targeted|array', // Will be ignored if target_audience is staff because the frontend should clear it
            'client_ids.*'    => 'exists:clients,client_id',
            'user_ids'        => 'required_if:type,targeted|array',
            'user_ids.*'      => 'exists:users,user_id',
        ]);
        
        // Ensure proper required_if validation since required_if for multiple conditions is complex.
        if ($validated['type'] === 'targeted') {
            if ($validated['target_audience'] === 'client' && empty($request->client_ids)) {
                return back()->withErrors(['client_ids' => 'Klien target harus dipilih.'])->withInput();
            }
            if ($validated['target_audience'] === 'staff' && empty($request->user_ids)) {
                return back()->withErrors(['user_ids' => 'Staff target harus dipilih.'])->withInput();
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $announcement = Announcement::create($validated);

        if ($validated['type'] === 'targeted') {
            if ($validated['target_audience'] === 'client' && !empty($request->client_ids)) {
                $announcement->clients()->sync($request->client_ids);
            } elseif ($validated['target_audience'] === 'staff' && !empty($request->user_ids)) {
                $announcement->users()->sync($request->user_ids);
            }
        }

        return redirect()->route('admin.announcements.index', ['audience' => $validated['target_audience']])->with('success', 'Pengumuman baru berhasil dibuat.');
    }

    public function edit(Announcement $announcement): Response
    {
        // Format klien untuk PrimeVue Dropdown
        $clients = Client::orderBy('client_name')->get(['client_id as value', 'client_name as label']);
        $users = User::orderBy('full_name')->get(['user_id as value', 'full_name as label']);
        
        $selectedClientIds = $announcement->clients()->pluck('clients.client_id')->toArray();
        $selectedUserIds = $announcement->users()->pluck('users.user_id')->toArray();

        return Inertia::render('Announcements/Edit', [
            'announcement' => $announcement,
            'clients' => $clients,
            'users' => $users,
            'selectedClientIds' => $selectedClientIds,
            'selectedUserIds' => $selectedUserIds
        ]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title'           => 'nullable|string|max:255',
            'content'         => 'required|string',
            'type'            => 'required|in:broadcast,targeted',
            'target_audience' => 'required|in:client,staff',
            'is_active'       => 'nullable|boolean',
            'client_ids'      => 'nullable|array',
            'client_ids.*'    => 'exists:clients,client_id',
            'user_ids'        => 'nullable|array',
            'user_ids.*'      => 'exists:users,user_id',
        ]);

        if ($validated['type'] === 'targeted') {
            if ($validated['target_audience'] === 'client' && empty($request->client_ids)) {
                return back()->withErrors(['client_ids' => 'Klien target harus dipilih.'])->withInput();
            }
            if ($validated['target_audience'] === 'staff' && empty($request->user_ids)) {
                return back()->withErrors(['user_ids' => 'Staff target harus dipilih.'])->withInput();
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $announcement->update($validated);

        if ($validated['type'] === 'targeted') {
            if ($validated['target_audience'] === 'client') {
                $announcement->clients()->sync($request->client_ids);
                $announcement->users()->detach();
            } elseif ($validated['target_audience'] === 'staff') {
                $announcement->users()->sync($request->user_ids);
                $announcement->clients()->detach();
            }
        } else {
            $announcement->clients()->detach();
            $announcement->users()->detach();
        }

        return redirect()->route('admin.announcements.index', ['audience' => $validated['target_audience']])->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $audience = $announcement->target_audience;
        $announcement->delete();
        return redirect()->route('admin.announcements.index', ['audience' => $audience])->with('success', 'Pengumuman berhasil diarsipkan.');
    }

    public function restore($id): RedirectResponse
    {
        $announcement = $id instanceof Announcement ? $id : Announcement::withTrashed()->findOrFail($id);
        if ($announcement->trashed()) {
            $announcement->restore();
        }

        return redirect()->route('admin.announcements.index', [
            'status' => 'deleted',
            'audience' => $announcement->target_audience
        ])->with('success', 'Pengumuman berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $announcement = $id instanceof Announcement ? $id : Announcement::withTrashed()->findOrFail($id);
        $audience = $announcement->target_audience;
        $wasTrashed = $announcement->trashed();

        $announcement->clients()->detach(); // Hapus relasi pivot sebelum hapus permanen
        $announcement->users()->detach();
        $announcement->forceDelete();

        $params = ['audience' => $audience];
        if ($wasTrashed || request('status') === 'deleted') {
            $params['status'] = 'deleted';
        }

        return redirect()->route('admin.announcements.index', $params)->with('success', 'Pengumuman telah dihapus permanen.');
    }
}
