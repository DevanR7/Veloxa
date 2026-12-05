<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SalesQuotation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use TCPDF; // Use TCPDF class directly

class QuotationPDF extends TCPDF {
    public function Header() {
        $bMargin = $this->getBreakMargin();
        $auto_page_break = $this->AutoPageBreak;
        $this->SetAutoPageBreak(false, 0);
        $this->SetFont('helvetica', 'B', 38);
        $this->SetTextColor(220, 220, 220);
        $this->SetAlpha(0.18);
        $this->StartTransform();
        $this->Rotate(25, 45, 75);
        $this->Text(35, 75, 'SALINAN KLIEN');
        $this->StopTransform();
        $this->SetAlpha(1);
        $this->SetAutoPageBreak($auto_page_break, $bMargin);
        $this->setPageMark();
        $this->SetY(8);
    }
}

class SalesQuotationController extends Controller
{
    public function index(Request $request): Response
    {
        $clientId = session('active_client_id');
        
        $baseQuery = SalesQuotation::where('client_id', $clientId)
            ->whereNotIn('status', ['draft', 'pending_internal_approval', 'approved_internal']);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'sent' => (clone $baseQuery)->where('status', 'sent')->count(),
            'accepted' => (clone $baseQuery)->where('status', 'accepted')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'revision_requested' => (clone $baseQuery)->where('status', 'revision_requested')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $metrics = [
            'total_amount' => (clone $baseQuery)->sum('total_amount'),
            'accepted_amount' => (clone $baseQuery)->where('status', 'accepted')->sum('total_amount'),
        ];

        $query = SalesQuotation::with(['creator', 'order:order_id,order_number,status'])
            ->where('client_id', $clientId)
            ->whereNotIn('status', ['draft', 'pending_internal_approval', 'approved_internal']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhereHas('creator', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('quotation_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('quotation_date', '<=', $request->date_to);
        }

        if ($request->filled('amount_min')) {
            $query->where('total_amount', '>=', $request->amount_min);
        }

        if ($request->filled('amount_max')) {
            $query->where('total_amount', '<=', $request->amount_max);
        }

        $sortField = $request->input('sort', 'created_at');
        $sortDirection = $request->input('direction', 'desc');
        
        $allowedSorts = ['quotation_number', 'quotation_date', 'valid_until', 'total_amount', 'status', 'created_at'];
        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortDirection);
        } else {
            $query->latest();
        }

        $perPage = $request->input('per_page', 10);
        $quotations = $query->paginate($perPage)->withQueryString();

        return Inertia::render('Client/SalesQuotations/Index', [
            'quotations' => $quotations,
            'counts' => $counts,
            'metrics' => $metrics,
            'filters' => $request->only(['search', 'status', 'date_from', 'date_to', 'amount_min', 'amount_max', 'sort', 'direction', 'per_page']),
        ]);
    }

    public function show($id): Response
    {
        $clientId = session('active_client_id');
        $quotation = SalesQuotation::with(['items.product.unit', 'client', 'creator', 'branch', 'order:order_id,order_number,status', 'logs.user', 'logs.client'])
            ->where('client_id', $clientId)
            ->whereNotIn('status', ['draft', 'pending_internal_approval', 'approved_internal'])
            ->findOrFail($id);

        return Inertia::render('Client/SalesQuotations/Show', [
            'quotation' => $quotation
        ]);
    }

    public function approve(Request $request, $id): RedirectResponse
    {
        return $this->accept($request, $id);
    }

    public function accept(Request $request, $id): RedirectResponse
    {
        $clientId = session('active_client_id');
        $quotation = SalesQuotation::where('client_id', $clientId)
            ->where('status', 'sent')
            ->findOrFail($id);

        $note = $request->input('notes') ?? $request->input('note');

        $quotation->update([
            'status' => 'accepted',
            'client_note' => $note
        ]);

        $quotation->logs()->create([
            'actor_type' => 'client',
            'actor_id' => $clientId,
            'action' => 'accepted',
            'notes' => $note ? "Penawaran disetujui klien dengan catatan: " . $note : "Penawaran disetujui oleh klien melalui Portal Pelanggan."
        ]);

        return back()->with('success', 'Penawaran harga berhasil disetujui.');
    }

    public function reject(Request $request, $id): RedirectResponse
    {
        $note = $request->input('notes') ?? $request->input('note');
        if (empty(trim($note ?? ''))) {
            return back()->withErrors(['note' => 'Alasan penolakan wajib diisi.']);
        }

        $clientId = session('active_client_id');
        $quotation = SalesQuotation::where('client_id', $clientId)
            ->where('status', 'sent')
            ->findOrFail($id);

        $quotation->update([
            'status' => 'rejected',
            'client_note' => $note
        ]);

        $quotation->logs()->create([
            'actor_type' => 'client',
            'actor_id' => $clientId,
            'action' => 'rejected',
            'notes' => "Penawaran ditolak oleh klien. Alasan: " . $note
        ]);

        return back()->with('success', 'Penawaran harga telah ditolak.');
    }

    public function cancelApproval(Request $request, $id): RedirectResponse
    {
        $clientId = session('active_client_id');
        $quotation = SalesQuotation::where('client_id', $clientId)
            ->where('status', 'accepted')
            ->whereNull('order_id')
            ->findOrFail($id);

        $reason = $request->input('reason') ?? $request->input('notes') ?? $request->input('note') ?? 'Pembatalan persetujuan atas permintaan klien.';

        $quotation->update([
            'status' => 'draft',
            'client_note' => $reason
        ]);

        $quotation->logs()->create([
            'actor_type' => 'client',
            'actor_id' => $clientId,
            'action' => 'revert_to_draft',
            'notes' => "Persetujuan penawaran dibatalkan oleh klien dan dikembalikan ke Draf. Alasan: " . $reason
        ]);

        return back()->with('success', 'Persetujuan penawaran berhasil dibatalkan dan dikembalikan ke Draf.');
    }

    public function requestRevision(Request $request, $id): RedirectResponse
    {
        $clientId = session('active_client_id');
        $quotation = SalesQuotation::where('client_id', $clientId)
            ->where('status', 'sent')
            ->findOrFail($id);

        $validated = $request->validate([
            'notes' => 'required|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price_per_unit' => 'required|numeric|min:0',
            'items.*.subtotal' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();
            
            $quotation->update([
                'status' => 'revision_requested',
            ]);
            
            $quotation->logs()->create([
                'actor_type' => 'client',
                'actor_id' => $clientId,
                'action' => 'revision_requested',
                'notes' => $validated['notes'],
                'payload' => ['items' => $validated['items']],
            ]);
            
            DB::commit();
            return back()->with('success', 'Permintaan perubahan/revisi berhasil dikirimkan ke Admin.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    public function reviewReconciliation($id): Response
    {
        $clientId = session('active_client_id');
        $quotation = SalesQuotation::with(['items.product.unit', 'logs' => function($q) {
            $q->where('action', 'reconciled')->latest();
        }])
            ->where('client_id', $clientId)
            ->where('status', 'negotiation')
            ->findOrFail($id);

        $reconciliationLog = $quotation->logs->first();
        
        if (!$reconciliationLog) {
            abort(404, 'Data rekonsiliasi tidak ditemukan.');
        }

        return Inertia::render('Client/SalesQuotations/ReviewReconciliation', [
            'quotation' => $quotation,
            'reconciliationLog' => collect($reconciliationLog)->only(['log_id', 'notes', 'payload', 'created_at']),
        ]);
    }

    public function respondReconciliation(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:accept,reject',
            'client_notes' => 'nullable|string|max:1000'
        ]);

        $clientId = session('active_client_id');
        $quotation = SalesQuotation::with(['items', 'logs' => function($q) {
            $q->where('action', 'reconciled')->latest();
        }])
            ->where('client_id', $clientId)
            ->where('status', 'negotiation')
            ->findOrFail($id);

        $reconciliationLog = $quotation->logs->first();
        
        if (!$reconciliationLog) {
            return back()->with('error', 'Data rekonsiliasi tidak ditemukan.');
        }

        try {
            DB::beginTransaction();

            if ($validated['action'] === 'accept') {
                $payload = $reconciliationLog->payload;

                // Hapus item lama
                $quotation->items()->delete();

                // Masukkan item baru
                foreach ($payload['items'] as $item) {
                    $quotation->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price_per_unit' => $item['price_per_unit'],
                        'subtotal' => $item['subtotal']
                    ]);
                }

                $quotation->update([
                    'status' => 'accepted', // atau 'sent' tergantung alur bisnis, tapi karena rekonsiliasi disetujui, lgsg accepted
                    'subtotal' => $payload['reconciled_subtotal'],
                    'discount_percentage' => $payload['reconciled_discount_percentage'] ?? 0,
                    'discount_amount' => $payload['reconciled_discount_amount'] ?? 0,
                    'total_amount' => $payload['reconciled_total'],
                ]);

                $quotation->logs()->create([
                    'actor_type' => 'client',
                    'actor_id' => $clientId,
                    'action' => 'reconciliation_accepted',
                    'notes' => $validated['client_notes'] ?? 'Klien menyetujui rekonsiliasi dari Admin.',
                ]);

                $msg = 'Rekonsiliasi Admin disetujui dan Penawaran berhasil diperbarui ke status Diterima.';
            } else {
                $quotation->update([
                    'status' => 'sent',
                ]);

                $quotation->logs()->create([
                    'actor_type' => 'client',
                    'actor_id' => $clientId,
                    'action' => 'reconciliation_rejected',
                    'notes' => $validated['client_notes'] ?? 'Klien menolak rekonsiliasi dari Admin.',
                ]);

                $msg = 'Rekonsiliasi Admin ditolak. Status dikembalikan ke Terkirim tanpa perubahan data.';
            }

            DB::commit();
            return redirect()->route('client.sales-quotations.show', $quotation->quotation_id)->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
    
    public function print($id)
    {
        $clientId = session('active_client_id');
        $quotation = SalesQuotation::with(['items.product.unit', 'client', 'branch', 'creator'])
            ->where('client_id', $clientId)
            ->whereNotIn('status', ['draft', 'pending_internal_approval', 'approved_internal'])
            ->findOrFail($id);
            
        $html = view('admin.sales-quotations.print', compact('quotation'))->render();

        // Continuous form 9.5" x 5.5" (241.3mm x 139.7mm)
        $pdf = new QuotationPDF('L', 'mm', [139.7, 241.3], true, 'UTF-8', false);
        $pdf->SetCreator('Trois Dinamika Sentosa ERP');
        $pdf->SetAuthor($quotation->creator->name ?? 'System');
        $pdf->SetTitle('Sales Quotation - ' . $quotation->quotation_number);
        $pdf->SetSubject('Sales Quotation');
        
        $pdf->setPrintHeader(true);
        $pdf->setPrintFooter(false);
        $pdf->setHeaderMargin(0);
        $pdf->SetMargins(8, 6, 8);
        $pdf->SetAutoPageBreak(TRUE, 5);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');
        
        // Output PDF
        $filename = 'Sales_Quotation_' . str_replace(['/', '\\'], '_', $quotation->quotation_number) . '.pdf';
        return response($pdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}
