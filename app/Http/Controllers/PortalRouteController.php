<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PortalRouteController extends Controller
{
    public function adminRoot(): RedirectResponse
    {
        return auth()->check()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    }

    public function clientRoot(): RedirectResponse
    {
        return auth()->guard('client')->check()
            ? redirect()->route('client.dashboard')
            : redirect()->route('client.login');
    }

    public function adminDomainHome(): RedirectResponse
    {
        return redirect()->route('admin.login');
    }

    public function clientDomainHome(): RedirectResponse
    {
        return redirect()->route('client.login');
    }

    public function adminRegisterClosed(): RedirectResponse
    {
        return redirect()->route('admin.login')
            ->with('error', 'Pendaftaran publik saat ini ditutup. Silakan hubungi IT Support TDS.');
    }

    public function clientRegisterClosed(): RedirectResponse
    {
        return redirect()->route('client.login')
            ->with('error', 'Pendaftaran klien saat ini ditutup. Silakan hubungi tim kami untuk bantuan.');
    }

    public function dashboard(): InertiaResponse
    {
        return Inertia::render('Dashboard');
    }

    public function playground(): InertiaResponse
    {
        return Inertia::render('Playground');
    }

    public function errorPreview(string $code): Response
    {
        $views = [
            '401' => 'errors.401',
            '403' => 'errors.403',
            '404' => 'errors.404',
            '404-admin' => 'errors.404-admin',
            '404-client' => 'errors.404-client',
            '404-web' => 'errors.404-web',
            '419' => 'errors.419',
            '429' => 'errors.429',
            '500' => 'errors.500',
            '503' => 'errors.503',
        ];

        abort_unless(isset($views[$code]), 404, 'View error tidak ditemukan.');

        return response()->view($views[$code]);
    }

    public function inertiaErrorPreview(string $code): InertiaResponse
    {
        return Inertia::render('Error/Index', ['status' => (int) $code]);
    }
}
