<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = Auth::guard('client')->id();

        $query = AuditLog::with('user')
            ->where('user_type', 'client')
            ->where('user_id', $userId);

        // 1. Filter Action
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        
        // 2. Filter Tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // 3. Filter Subject Type
        if ($request->filled('subject_type')) {
            $query->where('subject_type', $request->subject_type);
        }

        $perPage = $request->input('per_page', 20);
        $logs = $query->latest()->paginate($perPage)->withQueryString();

        $subjects = collect([
            'App\Models\ClientUser' => 'Profil Saya',
            'App\Models\ClientOrder' => 'Pesanan',
            'App\Models\OrderChangeRequest' => 'Revisi Pesanan',
            'App\Models\Payment' => 'Pembayaran',
            'App\Models\BulkInvoicePayment' => 'Pembayaran Massal',
            'App\Models\ClientLedger' => 'Saldo Kredit',
        ])->map(fn($label, $value) => ['label' => $label, 'value' => $value])->values();

        return Inertia::render('Client/ActivityLogs/Index', [
            'logs' => $logs,
            'subjects' => $subjects,
            'filters' => $request->only(['action', 'start_date', 'end_date', 'subject_type'])
        ]);
    }
}
