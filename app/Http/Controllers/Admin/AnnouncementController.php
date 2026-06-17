<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Client;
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

        if ($request->get('status') === 'deleted') {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
        }

        $announcements = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Announcements/Index', [
            'announcementList' => $announcements,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        // Format klien untuk PrimeVue Dropdown
        $clients = Client::orderBy('client_name')->get(['client_id as value', 'client_name as label']);

        return Inertia::render('Announcements/Create', [
            'clients' => $clients
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => 'nullable|string|max:255',
            'content'     => 'required|string',
            'type'        => 'required|in:broadcast,targeted,internal',
            'is_active'   => 'nullable|boolean',
            'client_ids'  => 'required_if:type,targeted|array',
            'client_ids.*'=> 'exists:clients,client_id',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $announcement = Announcement::create($validated);

        if ($validated['type'] === 'targeted' && isset($validated['client_ids'])) {
            $announcement->clients()->sync($validated['client_ids']);
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman baru berhasil dibuat.');
    }

    public function edit(Announcement $announcement): Response
    {
        // Format klien untuk PrimeVue Dropdown
        $clients = Client::orderBy('client_name')->get(['client_id as value', 'client_name as label']);
        $selectedClientIds = $announcement->clients()->pluck('clients.client_id')->toArray();

        return Inertia::render('Announcements/Edit', [
            'announcement' => $announcement,
            'clients' => $clients,
            'selectedClientIds' => $selectedClientIds
        ]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => 'nullable|string|max:255',
            'content'     => 'required|string',
            'type'        => 'required|in:broadcast,targeted,internal',
            'is_active'   => 'nullable|boolean',
            'client_ids'  => 'required_if:type,targeted|array',
            'client_ids.*'=> 'exists:clients,client_id',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $announcement->update($validated);

        if ($validated['type'] === 'targeted' && isset($validated['client_ids'])) {
            $announcement->clients()->sync($validated['client_ids']);
        } else {
            $announcement->clients()->detach();
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();
        return redirect()->route('admin.announcements.index')->with('success', 'Pengumuman berhasil diarsipkan.');
    }

    public function restore($id): RedirectResponse
    {
        $announcement = Announcement::onlyTrashed()->findOrFail($id);
        $announcement->restore();
        return redirect()->route('admin.announcements.index', ['status' => 'deleted'])->with('success', 'Pengumuman berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $announcement = Announcement::onlyTrashed()->findOrFail($id);
        $announcement->clients()->detach(); // Hapus relasi pivot sebelum hapus permanen
        $announcement->forceDelete();
        return redirect()->route('admin.announcements.index', ['status' => 'deleted'])->with('success', 'Pengumuman telah dihapus permanen.');
    }
}
