<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\Announcement;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the root view that is loaded on the first page visit.
     */
    public function rootView(Request $request)
    {
        if ($request->is('velx') || $request->is('velx/*')) {
            return 'admin.app';
        }

        if ($request->is('client') || $request->is('client/*')) {
            return 'client.app';
        }

        if ($request->is('partner') || $request->is('partner/*')) {
            return 'partner.app';
        }

        return $this->rootView;
    }

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     * Variabel di sini bisa diakses di semua komponen Vue via usePage().props
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            
            // 1. Konfigurasi Aplikasi Global (Lazy Evaluation & Caching)
            'appName' => config('app.name'),
            'systemVersion' => fn () => Cache::remember('system_version', 3600, function () {
                try {
                    return DB::table('settings')->where('key', 'system_version')->value('value') ?? '1.0.0';
                } catch (\Exception $e) {
                    return '1.0.0';
                }
            }),
            
            // 2. Status Bawaan Laravel (Reset Password dll)
            'status' => $request->session()->get('status'),
            
            // 3. Flash Messages
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
            
            // 4. Pengumuman Internal/Broadcast untuk Dashboard (Vue)
            'announcements' => fn () => $request->user() 
                ? Announcement::where('is_active', true)
                    ->whereIn('type', ['internal', 'broadcast'])
                    ->latest()
                    ->take(5)
                    ->get(['id', 'title', 'content', 'created_at'])
                : [],
            
            // 5. Informasi User & Spatie Permissions yang dipetakan secara presisi
            'auth' => [
                'user' => fn () => $request->user() ? [
                    'id'          => $request->user()->user_id, 
                    'full_name'   => $request->user()->full_name,
                    'username'    => $request->user()->username,
                    'email'       => $request->user()->email,
                    'avatar_url'  => $request->user()->avatar_url,
                    'isGlobal'    => $request->user()->isGlobal(),
                    'branch'      => $request->user()->branch,
                    'roles'       => $request->user()->getRoleNames(),
                    'permissions' => $request->user()->getAllPermissions()->pluck('name'),
                    'employee_id' => $request->user()->employee ? $request->user()->employee->id : null,
                ] : null,
            ],
        ];
    }
}
