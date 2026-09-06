<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalesQuotation;
use App\Models\SalesQuotationItem;
use App\Models\Client;
use App\Models\Product;
use App\Models\ClientOrder;
use App\Models\ClientOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use TCPDF;

class QuotationPDF extends TCPDF {
    public function Header() {
        $bMargin = $this->getBreakMargin();
        $auto_page_break = $this->AutoPageBreak;
        $this->SetAutoPageBreak(false, 0);
        $this->SetFont('helvetica', 'B', 40);
        $this->SetTextColor(230, 230, 230);
        $this->SetAlpha(0.2);
        $this->StartTransform();
        $this->Rotate(25, 45, 75);
        $this->Text(45, 75, 'VELOXA - ASLI');
        $this->StopTransform();
        $this->SetAlpha(1);
        $this->SetAutoPageBreak($auto_page_break, $bMargin);
        $this->setPageMark();
        $this->SetY(8);
    }
}
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\SalesQuotationMail;
use Illuminate\Support\Facades\Gate;

class SalesQuotationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-sales-orders', only: ['index', 'show']),
            new Middleware('can:create-sales-orders', only: ['create', 'store', 'convertToOrder', 'submitInternalApproval', 'postToClient', 'cancelQuotation']),
            new Middleware('can:edit-sales-orders', only: ['edit', 'update', 'revertToDraft']),
            new Middleware('can:delete-sales-orders', only: ['destroy', 'forceDestroy']),
            new Middleware('can:approve-sales-orders', only: ['approveInternal', 'approve', 'reject', 'rejectRevision']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = SalesQuotation::with(['client', 'creator', 'order:order_id,order_number,status']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                  ->orWhereHas('client', function($cq) use ($search) {
                      $cq->where('client_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date') && $request->date !== 'all') {
            if ($request->date === 'today') {
                $query->whereDate('quotation_date', Carbon::today());
            } elseif ($request->date === 'this_week') {
                $query->whereBetween('quotation_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            } elseif ($request->date === 'this_month') {
                $query->whereMonth('quotation_date', Carbon::now()->month)->whereYear('quotation_date', Carbon::now()->year);
            } elseif ($request->date === 'last_month') {
                $query->whereMonth('quotation_date', Carbon::now()->subMonth()->month)->whereYear('quotation_date', Carbon::now()->subMonth()->year);
            } elseif ($request->date === 'this_year') {
                $query->whereYear('quotation_date', Carbon::now()->year);
            }
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('sort')) {
            $sort = $request->sort;
            if ($sort === 'terbaru') {
                $query->latest('quotation_date')->latest('created_at');
            } elseif ($sort === 'terlama') {
                $query->oldest('quotation_date')->oldest('created_at');
            } elseif ($sort === 'klien_az') {
                $query->join('clients', 'sales_quotations.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'asc')
                      ->select('sales_quotations.*');
            } elseif ($sort === 'klien_za') {
                $query->join('clients', 'sales_quotations.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'desc')
                      ->select('sales_quotations.*');
            }
        } else {
            $query->latest('quotation_date')->latest('created_at');
        }

        $quotations = $query->paginate(request('per_page', 20))->appends($request->query());

        $metrics = [
            'totalQuotations' => SalesQuotation::count(),
            'draftQuotations' => SalesQuotation::where('status', 'draft')->count(),
            'sentQuotations' => SalesQuotation::where('status', 'sent')->count(),
            'revisionQuotations' => SalesQuotation::where('status', 'revision_requested')->count(),
            'acceptedQuotations' => SalesQuotation::where('status', 'accepted')->count(),
            'totalAmount' => (float) SalesQuotation::sum('total_amount'),
            'acceptedAmount' => (float) SalesQuotation::where('status', 'accepted')->sum('total_amount'),
        ];

        $counts = [
            'all' => SalesQuotation::count(),
            'draft' => SalesQuotation::where('status', 'draft')->count(),
            'pending_internal' => SalesQuotation::where('status', 'pending_internal_approval')->count(),
            'approved_internal' => SalesQuotation::where('status', 'approved_internal')->count(),
            'sent' => SalesQuotation::where('status', 'sent')->count(),
            'revision_requested' => SalesQuotation::where('status', 'revision_requested')->count(),
            'accepted' => SalesQuotation::where('status', 'accepted')->count(),
            'rejected' => SalesQuotation::where('status', 'rejected')->count(),
            'cancelled' => SalesQuotation::where('status', 'cancelled')->count(),
        ];

        $clients = Client::select('client_id', 'client_name')->where('is_active', true)->orderBy('client_name')->get();

        return Inertia::render('SalesQuotations/Index', [
            'quotations' => $quotations,
            'filters' => $request->only(['search', 'status', 'sort', 'date', 'client_id']),
            'counts' => $counts,
            'metrics' => $metrics,
            'clients' => $clients,
        ]);
    }

    public function create(): Response
    {
        $clients = Client::select('client_id', 'client_name', 'email', 'phone_numbers', 'person_in_charge', 'address')
            ->where('is_active', true)
            ->orderBy('client_name')
            ->get();
        
        $products = Product::with(['unit:unit_id,name'])
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get()
            ->each->append(['selling_price']);

        return Inertia::render('SalesQuotations/Create', [
            'clients' => $clients,
            'products' => $products,
        ]);
    }

    public function predictNumber(Request $request)
    {
        $date = $request->get('quotation_date') ?: now();
        $branchId = Auth::user()->branch_id;
        $clientId = $request->get('client_id');
        if (!$branchId && $clientId) {
            $client = Client::find($clientId);
            $branchId = $client?->branch_id;
        }

        $predictedNumber = SalesQuotation::generateQuotationNumber($date, $branchId);

        return response()->json([
            'predicted_number' => $predictedNumber
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'quotation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quotation_date',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'subtotal' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric',
            'taxable_amount' => 'nullable|numeric|min:0',
            'dpp' => 'nullable|numeric|min:0',
            'ppn' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,product_id',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.selling_price' => 'required|numeric|min:0',
            'items.*.discounts' => 'nullable|array',
            'items.*.discounts.*.type' => 'nullable|string',
            'items.*.discounts.*.value' => 'nullable|numeric',
            'items.*.subtotal' => 'required|numeric',
        ]);

        try {
            DB::beginTransaction();

            $date = Carbon::parse($validated['quotation_date']);
            $user = Auth::user();
            
            $quotationNumber = 'DRAFT-SQ-' . time() . '-' . rand(100, 999);

            $quotation = SalesQuotation::create([
                'branch_id' => $user->branch_id ?? null,
                'client_id' => $validated['client_id'],
                'quotation_number' => $quotationNumber,
                'quotation_date' => $validated['quotation_date'],
                'valid_until' => $validated['valid_until'],
                'notes' => $validated['notes'],
                'terms_conditions' => $validated['terms_conditions'],
                'status' => 'draft',
                'created_by' => $user->user_id,
                'subtotal' => $validated['subtotal'] ?? 0,
                'discount_percentage' => $validated['discount_percentage'] ?? 0,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'apply_disc_fee' => $validated['apply_disc_fee'] ?? false,
                'disc_fee_percent' => $validated['disc_fee_percent'] ?? null,
                'disc_fee_amount' => $validated['disc_fee_amount'] ?? null,
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $validated['rounding_discount_amount'] ?? null,
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $validated['custom_dpp_factor'] ?? null,
                'taxable_amount' => $validated['taxable_amount'] ?? null,
                'dpp' => $validated['dpp'] ?? null,
                'ppn' => $validated['ppn'] ?? null,
                'total_amount' => $validated['total_amount'] ?? 0,
            ]);

            foreach ($validated['items'] as $itemData) {
                $prod = !empty($itemData['product_id']) ? Product::find($itemData['product_id']) : null;
                $desc = !empty($itemData['description']) ? $itemData['description'] : ($prod ? $prod->product_name : '-');

                $quotation->items()->create([
                    'product_id' => $itemData['product_id'] ?? null,
                    'description' => $desc,
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $itemData['selling_price'],
                    'discounts' => $itemData['discounts'] ?? null,
                    'subtotal' => $itemData['subtotal'],
                ]);
            }

            DB::commit();

            return redirect()->route('admin.sales-quotations.show', $quotation->quotation_id)
                ->with('success', 'Sales Quotation berhasil dibuat.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Sales Quotation: ' . $e->getMessage());
        }
    }

    public function show(SalesQuotation $sales_quotation): Response
    {
        $sales_quotation->load(['client', 'items.product.unit', 'creator', 'order', 'logs.user', 'logs.client', 'cancellationLog.user']);

        if (!$sales_quotation->order_id) {
            $existingOrder = ClientOrder::where('notes', 'like', "%#{$sales_quotation->quotation_number}%")
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->first();
            if ($existingOrder) {
                $sales_quotation->update(['order_id' => $existingOrder->order_id]);
                $sales_quotation->setRelation('order', $existingOrder);
            }
        }

        return Inertia::render('SalesQuotations/Show', [
            'quotation' => $sales_quotation,
        ]);
    }

    public function edit(SalesQuotation $sales_quotation): Response
    {
        if (!in_array($sales_quotation->status, ['draft', 'revision_requested'])) {
            abort(403, 'Hanya penawaran berstatus Draf atau Permintaan Revisi yang dapat diedit. Tarik kembali ke status Draf jika ingin mengubah data.');
        }

        $sales_quotation->load(['items.product.unit', 'client', 'logs']);
        $clients = Client::select('client_id', 'client_name', 'email', 'phone_numbers', 'person_in_charge', 'address')
            ->where('is_active', true)
            ->orderBy('client_name')
            ->get();
        
        $products = Product::with(['unit:unit_id,name'])
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get()
            ->each->append(['selling_price']);

        return Inertia::render('SalesQuotations/Edit', [
            'quotation' => $sales_quotation,
            'clients' => $clients,
            'products' => $products,
        ]);
    }

    public function update(Request $request, SalesQuotation $sales_quotation): RedirectResponse
    {
        if (!in_array($sales_quotation->status, ['draft', 'revision_requested', 'rejected'])) {
            return back()->with('error', 'Hanya penawaran berstatus Draf, Permintaan Revisi, atau Ditolak yang dapat diupdate.');
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'quotation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quotation_date',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'subtotal' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric',
            'taxable_amount' => 'nullable|numeric|min:0',
            'dpp' => 'nullable|numeric|min:0',
            'ppn' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,product_id',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.selling_price' => 'required|numeric|min:0',
            'items.*.discounts' => 'nullable|array',
            'items.*.discounts.*.type' => 'nullable|string',
            'items.*.discounts.*.value' => 'nullable|numeric',
            'items.*.subtotal' => 'required|numeric',
        ]);

        try {
            DB::beginTransaction();

            $oldQuotationDate = Carbon::parse($sales_quotation->quotation_date);
            $newQuotationDate = Carbon::parse($validated['quotation_date']);

            $newQuotationNumber = $sales_quotation->quotation_number;
            $numberChanged = false;
            $oldNumber = $sales_quotation->quotation_number;

            // Jika periode tahun/bulan berubah (misal dari Agustus 2026 ke Juli 2026), 
            // regenerasi nomor penawaran HANYA jika dokumen sudah memiliki nomor resmi.
            if ($oldQuotationDate->format('Y-m') !== $newQuotationDate->format('Y-m')) {
                if (!str_starts_with($sales_quotation->quotation_number, 'DRAFT-')) {
                    // Bebaskan sementara nomor lama agar sequence Gap Finder berjalan bersih
                    DB::table('sales_quotations')->where('quotation_id', $sales_quotation->quotation_id)->update([
                        'quotation_number' => 'TEMP-EDIT-' . $sales_quotation->quotation_id
                    ]);

                    $branchId = $sales_quotation->branch_id ?? Auth::user()->branch_id;
                    $newQuotationNumber = SalesQuotation::generateQuotationNumber($newQuotationDate, $branchId);
                    $numberChanged = true;
                }
            }

            $oldStatus = $sales_quotation->status;

            $sales_quotation->update([
                'status' => 'draft',
                'quotation_number' => $newQuotationNumber,
                'client_id' => $validated['client_id'],
                'quotation_date' => $validated['quotation_date'],
                'valid_until' => $validated['valid_until'],
                'notes' => $validated['notes'],
                'terms_conditions' => $validated['terms_conditions'],
                'subtotal' => $validated['subtotal'] ?? 0,
                'discount_percentage' => $validated['discount_percentage'] ?? 0,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'apply_disc_fee' => $validated['apply_disc_fee'] ?? false,
                'disc_fee_percent' => $validated['disc_fee_percent'] ?? null,
                'disc_fee_amount' => $validated['disc_fee_amount'] ?? null,
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $validated['rounding_discount_amount'] ?? null,
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $validated['custom_dpp_factor'] ?? null,
                'taxable_amount' => $validated['taxable_amount'] ?? null,
                'dpp' => $validated['dpp'] ?? null,
                'ppn' => $validated['ppn'] ?? null,
                'total_amount' => $validated['total_amount'] ?? 0,
            ]);

            if ($oldStatus === 'revision_requested' || $oldStatus === 'rejected') {
                \App\Models\SalesQuotationLog::create([
                    'quotation_id' => $sales_quotation->quotation_id,
                    'actor_type'   => 'admin',
                    'actor_id'     => Auth::id(),
                    'action'       => 'revert_to_draft',
                    'notes'        => $oldStatus === 'revision_requested' 
                        ? 'Admin memperbarui dokumen berdasarkan permintaan revisi dari klien dan menyimpannya ke Draf.' 
                        : 'Admin memperbarui dokumen yang sebelumnya ditolak dan menyimpannya ke Draf.',
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }

            if ($numberChanged) {
                \App\Models\SalesQuotationLog::create([
                    'quotation_id' => $sales_quotation->quotation_id,
                    'actor_type'   => 'admin',
                    'actor_id'     => Auth::id(),
                    'action'       => 'date_period_changed',
                    'notes'        => "Nomor penawaran diperbarui dari {$oldNumber} menjadi {$newQuotationNumber} karena perubahan periode tanggal penawaran ({$oldQuotationDate->format('d/m/Y')} ke {$newQuotationDate->format('d/m/Y')}).",
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }

            $sales_quotation->items()->delete();

            foreach ($validated['items'] as $itemData) {
                $prod = !empty($itemData['product_id']) ? Product::find($itemData['product_id']) : null;
                $desc = !empty($itemData['description']) ? $itemData['description'] : ($prod ? $prod->product_name : '-');

                $sales_quotation->items()->create([
                    'product_id' => $itemData['product_id'] ?? null,
                    'description' => $desc,
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $itemData['selling_price'],
                    'discounts' => $itemData['discounts'] ?? null,
                    'subtotal' => $itemData['subtotal'],
                ]);
            }

            DB::commit();

            return redirect()->route('admin.sales-quotations.show', $sales_quotation->quotation_id)
                ->with('success', 'Sales Quotation berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui Sales Quotation: ' . $e->getMessage());
        }
    }

    public function destroy(SalesQuotation $sales_quotation): RedirectResponse
    {
        if ($sales_quotation->status === 'accepted') {
            return back()->with('error', 'Cannot delete an accepted quotation.');
        }

        $sales_quotation->delete();
        return redirect()->route('admin.sales-quotations.index')
            ->with('success', 'Sales Quotation berhasil dihapus.');
    }

    public function forceDestroy(SalesQuotation $quotation): RedirectResponse
    {
        SalesQuotation::forceDestroyDocument($quotation, 'quotation_number');
        $quotation->items()->delete();
        $quotation->logs()->delete();
        $quotation->forceDelete();
        return redirect()->route('admin.sales-quotations.index')->with('success', 'Sales Quotation berhasil dihapus permanen.');
    }

    public function submitInternalApproval(SalesQuotation $quotation): RedirectResponse
    {
        if ($quotation->status !== 'draft') {
            return back()->with('error', 'Hanya penawaran berstatus Draf yang dapat diajukan untuk persetujuan internal.');
        }

        // IMPLEMENTASI LATE NUMBERING: Generate nomor hanya saat di-Submit (dikunci dari draft)
        if (str_starts_with($quotation->quotation_number, 'DRAFT-')) {
            $branchId = $quotation->branch_id ?? Auth::user()->branch_id;
            $quotation->quotation_number = SalesQuotation::generateQuotationNumber($quotation->quotation_date, $branchId);
        }

        $quotation->update(['status' => 'pending_internal_approval', 'quotation_number' => $quotation->quotation_number]);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'pending_internal_approval',
            'notes' => 'Mengajukan persetujuan internal. Nomor dokumen resmi digenerate: ' . $quotation->quotation_number,
        ]);
        return back()->with('success', 'Sales Quotation berhasil diajukan untuk persetujuan internal dengan nomor resmi: ' . $quotation->quotation_number);
    }

    public function approveInternal(SalesQuotation $quotation): RedirectResponse
    {
        if ($quotation->status !== 'pending_internal_approval') {
            return back()->with('error', 'Hanya penawaran berstatus Menunggu Persetujuan Internal yang dapat disetujui.');
        }

        $quotation->update(['status' => 'approved_internal']);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'approved_internal',
            'notes' => 'Persetujuan internal diberikan',
        ]);
        return back()->with('success', 'Persetujuan internal telah diberikan. Dokumen siap diposting ke klien.');
    }

    public function postToClient(SalesQuotation $quotation): RedirectResponse
    {
        if (!in_array($quotation->status, ['approved_internal', 'revision_requested'])) {
            return back()->with('error', 'Hanya penawaran berstatus Disetujui Internal atau Permintaan Revisi yang dapat dikirimkan ke Klien.');
        }

        $quotation->update(['status' => 'sent']);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'sent',
            'notes' => 'Penawaran dikirim/diposting ke portal klien',
        ]);
        return back()->with('success', 'Sales Quotation berhasil diposting dan dikirimkan ke Klien.');
    }

    public function revertToDraft(SalesQuotation $quotation): RedirectResponse
    {
        if ($quotation->status === 'draft') {
            return back()->with('error', 'Penawaran ini sudah dalam status Draf.');
        }

        if ($quotation->status === 'accepted') {
            if ($quotation->order_id && $quotation->order && !in_array($quotation->order->status, ['cancelled', 'rejected'])) {
                return back()->with('error', "Penawaran ini telah dikonversi menjadi Sales Order #{$quotation->order->order_number}. Batalkan Sales Order terkait terlebih dahulu untuk mengembalikannya ke Draf.");
            }

            $hasActiveSO = ClientOrder::where('notes', 'like', "%#{$quotation->quotation_number}%")
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->exists();
            if ($hasActiveSO) {
                return back()->with('error', 'Penawaran ini telah dikonversi menjadi Sales Order aktif. Batalkan Sales Order terkait terlebih dahulu untuk mengembalikannya ke Draf.');
            }
        }

        $quotation->update([
            'status' => 'draft',
            'order_id' => null,
        ]);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'revert_to_draft',
            'notes' => 'Penawaran dikembalikan ke draf',
        ]);
        return back()->with('success', 'Sales Quotation berhasil dikembalikan ke status Draf.');
    }

    public function approve(SalesQuotation $quotation): RedirectResponse
    {
        if (!in_array($quotation->status, ['draft', 'sent', 'revision_requested'])) {
            return back()->with('error', 'Penawaran ini tidak dalam status yang dapat disetujui.');
        }

        // IMPLEMENTASI LATE NUMBERING: Generate nomor jika disetujui langsung dari draft
        if (str_starts_with($quotation->quotation_number, 'DRAFT-')) {
            $branchId = $quotation->branch_id ?? Auth::user()->branch_id;
            $quotation->quotation_number = SalesQuotation::generateQuotationNumber($quotation->quotation_date, $branchId);
        }

        $quotation->update(['status' => 'accepted', 'quotation_number' => $quotation->quotation_number]);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'accepted',
            'notes' => 'Disetujui secara manual oleh Admin. Nomor dokumen: ' . $quotation->quotation_number,
        ]);
        return back()->with('success', 'Sales Quotation berhasil disetujui (Accepted) dengan nomor: ' . $quotation->quotation_number);
    }

    public function reject(Request $request, SalesQuotation $quotation): RedirectResponse
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
            'reason' => 'nullable|string|max:1000'
        ]);

        if (in_array($quotation->status, ['cancelled', 'rejected'])) {
            return back()->with('error', 'Penawaran ini sudah dalam status ditolak atau dibatalkan.');
        }

        $notes = $request->input('notes') ?? $request->input('reason') ?? 'Ditolak secara manual oleh Admin';

        $quotation->update(['status' => 'rejected']);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'rejected',
            'notes' => $notes,
        ]);
        return back()->with('success', 'Sales Quotation berhasil ditolak (Rejected).');
    }

    public function rejectRevision(Request $request, SalesQuotation $quotation): RedirectResponse
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        if ($quotation->status !== 'revision_requested') {
            return back()->with('error', 'Hanya penawaran dalam status Permintaan Revisi yang dapat ditolak revisinya.');
        }

        $reason = $request->input('reason');

        // Kembalikan status ke 'sent' (posting ke portal klien dengan penawaran awal tetap berlaku)
        $quotation->update([
            'status' => 'sent',
            'client_note' => null,
        ]);

        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'revision_rejected',
            'notes' => "Permintaan revisi klien ditolak oleh Tim Sales. Alasan: {$reason}",
        ]);

        return back()->with('success', 'Permintaan revisi dari klien telah ditolak. Penawaran harga asli dikembalikan ke status Terkirim di portal Klien.');
    }

    public function reconcileRevision(Request $request, SalesQuotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price_per_unit' => 'required|numeric|min:0',
            'items.*.discounts' => 'nullable|array',
            'items.*.subtotal' => 'required|numeric|min:0',
            'reconciled_subtotal' => 'required|numeric|min:0',
            'reconciled_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'reconciled_discount_amount' => 'nullable|numeric|min:0',
            'reconciled_total' => 'required|numeric|min:0',
        ]);

        if ($quotation->status !== 'revision_requested' && $quotation->status !== 'negotiation') {
            return back()->with('error', 'Penawaran ini tidak dalam status Permintaan Revisi.');
        }

        try {
            DB::beginTransaction();

            $quotation->update([
                'status' => 'negotiation',
            ]);

            $payload = [
                'reconciled_subtotal' => $validated['reconciled_subtotal'],
                'reconciled_discount_percentage' => $validated['reconciled_discount_percentage'] ?? 0,
                'reconciled_discount_amount' => $validated['reconciled_discount_amount'] ?? 0,
                'reconciled_total' => $validated['reconciled_total'],
                'items' => $validated['items']
            ];

            $quotation->logs()->create([
                'actor_type' => 'admin',
                'actor_id' => Auth::id() ?? 1,
                'action' => 'reconciled',
                'notes' => $validated['admin_notes'] ?? 'Admin mengirimkan penyesuaian (Rekonsiliasi) atas ajuan revisi.',
                'payload' => $payload,
            ]);

            DB::commit();

            return back()->with('success', 'Counter-proposal berhasil dikirim ke Klien (Status: NEGOTIATION).');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengirim counter-proposal: ' . $e->getMessage());
        }
    }

    public function cancelQuotation(Request $request, SalesQuotation $quotation): RedirectResponse
    {
        $request->validate([
            'reason' => 'nullable|string|max:1000',
            'cancel_reason' => 'nullable|string|max:1000'
        ]);

        if (in_array($quotation->status, ['cancelled', 'rejected'])) {
            return back()->with('error', 'Penawaran ini sudah dalam status dibatalkan atau ditolak.');
        }

        if ($quotation->order_id && $quotation->order && !in_array($quotation->order->status, ['cancelled', 'rejected'])) {
            return back()->with('error', "Penawaran ini telah dikonversi menjadi Sales Order #{$quotation->order->order_number}. Batalkan Sales Order terkait terlebih dahulu.");
        }

        $reason = $request->input('reason') ?? $request->input('cancel_reason') ?? 'Dibatalkan oleh Admin';

        // Mutasi nomor dokumen dengan penanda VOID agar nomor urut lama terlepas dan bisa di-reuse tanpa gap
        if (!str_contains($quotation->quotation_number, '-VOID') && !str_contains($quotation->quotation_number, '-CANC')) {
            SalesQuotation::cancelDocument($quotation, 'quotation_number', $reason);
        }

        $quotation->update(['status' => 'cancelled']);
        $quotation->logs()->create([
            'actor_type' => 'admin',
            'actor_id' => Auth::id() ?? 1,
            'action' => 'cancelled',
            'notes' => $reason,
        ]);

        return back()->with('success', 'Sales Quotation berhasil dibatalkan dan nomor dokumen telah ditandai VOID.');
    }

    public function convertToOrder(SalesQuotation $quotation): RedirectResponse
    {
        if ($quotation->status !== 'accepted') {
            return back()->with('error', 'Hanya Quotation yang disetujui yang dapat dikonversi menjadi Sales Order.');
        }

        if ($quotation->order_id && $quotation->order && !in_array($quotation->order->status, ['cancelled', 'rejected'])) {
            return redirect()->route('admin.sales-orders.show', $quotation->order_id)
                ->with('info', "Penawaran ini sudah pernah diterbitkan menjadi Sales Order #{$quotation->order->order_number}.");
        }

        try {
            DB::beginTransaction();

            $client = Client::find($quotation->client_id);
            $branchId = $quotation->branch_id ?? ($client ? $client->branch_id : null);
            $salesPersonId = $quotation->creator->employee->employee_id ?? $quotation->creator->employee_id ?? null;

            $orderNumber = ClientOrder::generateOrderNumber(
                salesUserId: $salesPersonId,
                orderDate: now(),
                orderSource: 'sales',
                branchId: $branchId,
                clientId: $quotation->client_id
            );

            $order = ClientOrder::create([
                'branch_id' => $branchId,
                'client_id' => $quotation->client_id,
                'employee_id_sales' => $salesPersonId,
                'order_number' => $orderNumber,
                'order_date' => now(),
                'due_date' => $quotation->valid_until,
                'status' => 'draft', 
                'order_source' => 'sales',
                'notes' => 'Generated from Quotation #' . $quotation->quotation_number . ($quotation->notes ? "\n" . $quotation->notes : ''),
                'subtotal' => $quotation->subtotal,
                'discount_percentage' => $quotation->discount_percentage,
                'discount_amount' => $quotation->discount_amount,
                'apply_disc_fee' => $quotation->apply_disc_fee,
                'disc_fee_percent' => $quotation->disc_fee_percent,
                'disc_fee_amount' => $quotation->disc_fee_amount,
                'apply_rounding_discount' => $quotation->apply_rounding_discount,
                'rounding_discount_amount' => $quotation->rounding_discount_amount,
                'use_custom_dpp_factor' => $quotation->use_custom_dpp_factor,
                'custom_dpp_factor' => $quotation->custom_dpp_factor,
                'taxable_amount' => $quotation->taxable_amount,
                'dpp' => $quotation->dpp,
                'ppn' => $quotation->ppn,
                'total_amount' => $quotation->total_amount,
            ]);

            foreach ($quotation->items as $item) {
                if (!$item->product_id) continue;

                $order->items()->create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price_per_unit' => $item->price_per_unit,
                    'discounts' => $item->discounts,
                    'subtotal' => $item->subtotal,
                ]);
            }

            // Simpan link relasi order_id ke quotation
            $quotation->update(['order_id' => $order->order_id]);

            $order->appendSystemLog("Sales Order dibuat (status Draf) dari Quotation: {$quotation->quotation_number}");

            DB::commit();

            return redirect()->route('admin.sales-orders.show', $order->order_id)
                ->with('success', 'Quotation berhasil dikonversi menjadi Draf Sales Order.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal konversi ke SO: ' . $e->getMessage());
        }
    }

    public function print(SalesQuotation $quotation)
    {
        $quotation->load(['client', 'creator', 'items.product.unit']);

        $html = view('admin.sales-quotations.print', compact('quotation'))->render();

        // Continuous form 9.5" x 5.5" (241.3mm x 139.7mm)
        $pdf = new QuotationPDF('L', 'mm', [139.7, 241.3], true, 'UTF-8', false);
        $pdf->SetCreator('Veloxa ERP');
        $pdf->SetAuthor('Sistem ERP Veloxa');
        $pdf->SetTitle('Sales Quotation - ' . $quotation->quotation_number);
        $pdf->SetMargins(8, 6, 8);
        $pdf->setPrintHeader(true);
        $pdf->setPrintFooter(false);
        $pdf->setHeaderMargin(0);
        $pdf->SetAutoPageBreak(TRUE, 5);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        return response($pdf->Output('SQ-' . $quotation->quotation_number . '.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }

    public function sendEmail(SalesQuotation $quotation): RedirectResponse
    {
        $quotation->load(['client', 'creator', 'items.product.unit']);

        if (!$quotation->client || !$quotation->client->email) {
            return back()->with('error', 'Klien tidak memiliki alamat email yang valid.');
        }

        try {
            $html = view('admin.sales-quotations.print', compact('quotation'))->render();

            $pdf = new QuotationPDF('L', 'mm', [139.7, 241.3], true, 'UTF-8', false);
            $pdf->SetCreator('Veloxa ERP');
            $pdf->SetAuthor('Sistem ERP Veloxa');
            $pdf->SetTitle('Sales Quotation - ' . $quotation->quotation_number);
            $pdf->SetMargins(8, 6, 8);
            $pdf->setPrintHeader(true);
            $pdf->setPrintFooter(false);
            $pdf->setHeaderMargin(0);
            $pdf->SetAutoPageBreak(TRUE, 5);
            $pdf->AddPage();
            $pdf->writeHTML($html, true, false, true, false, '');

            $pdfOutput = $pdf->Output('', 'S');
            
            $settings = [
                'company_name' => \App\Models\Setting::getValue('company_name', 'Trois Dinamika Sentosa'),
                'company_phone' => \App\Models\Setting::getValue('company_phone', '081-809-550-671')
            ];

            Mail::to($quotation->client->email)->send(new SalesQuotationMail($quotation, $settings, $pdfOutput));

            $quotation->appendSystemLog("Email Sales Quotation berhasil dikirim ke: {$quotation->client->email}");

            return back()->with('success', 'Email Surat Penawaran Harga berhasil dikirim ke Klien.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send Sales Quotation email: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengirim email: ' . $e->getMessage());
        }
    }
    public function reorganizeNumbers(Request $request)
    {
        $scope = $request->input('scope', 'drafts_only');

        DB::beginTransaction();
        try {
            $query = SalesQuotation::query()->whereNotIn('status', ['cancelled', 'rejected']);
            
            if ($scope === 'drafts_only') {
                $query->whereIn('status', ['draft', 'pending_internal_approval', 'revision_requested']);
            }
            
            $quotations = $query->orderBy('quotation_date', 'asc')->orderBy('quotation_id', 'asc')->get();

            // Step 1: Temporarily wipe numbers to free up the sequence and prevent collision
            foreach ($quotations as $quot) {
                DB::table('sales_quotations')->where('quotation_id', $quot->quotation_id)->update([
                    'quotation_number' => 'TEMP-REORG-SQ-' . $quot->quotation_id
                ]);
            }

            // Step 2: Regenerate numbers. They will automatically fill the lowest available gaps.
            foreach ($quotations as $quot) {
                $oldNumber = $quot->quotation_number; // Original number was already gone from DB, but wait, $quot->quotation_number still holds the original value loaded from memory before update.
                $newQuotationNumber = SalesQuotation::generateQuotationNumber($quot->quotation_date, $quot->branch_id);
                
                DB::table('sales_quotations')->where('quotation_id', $quot->quotation_id)->update([
                    'quotation_number' => $newQuotationNumber
                ]);

                // Create accountability log if the number actually changed (or even if it's the same, for audit)
                if ($oldNumber !== $newQuotationNumber) {
                    \App\Models\SalesQuotationLog::create([
                        'quotation_id' => $quot->quotation_id,
                        'actor_type'   => 'admin',
                        'actor_id'     => Auth::id(),
                        'action'       => 'reorganize',
                        'notes'        => "Nomor penawaran direorganisasi secara otomatis dari $oldNumber menjadi $newQuotationNumber untuk merapikan urutan dokumen.",
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }

            DB::commit();
            return back()->with('success', 'Penomoran urut (Gap Organizer) berhasil dijalankan untuk ' . $quotations->count() . ' penawaran harga.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat mengatur ulang nomor: ' . $e->getMessage());
        }
    }
}
