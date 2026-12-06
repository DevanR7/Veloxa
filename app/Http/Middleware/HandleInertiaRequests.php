<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Models\Setting;
use App\Models\Announcement;
use App\Models\Client;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'client.app';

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
            
            'locale' => fn () => app()->getLocale(),
            'translations' => fn () => $this->getTranslations(app()->getLocale()),
            'csrf_token' => fn () => csrf_token(),

            // 1. Konfigurasi Aplikasi Global (Lazy Evaluation & Caching)
            'appName' => config('app.name'),
            'systemVersion' => fn () => Cache::remember('system_version', 3600, function () {
                try {
                    return DB::table('settings')->where('key', 'system_version')->value('value') ?? '1.0.0';
                } catch (\Exception $e) {
                    return '1.0.0';
                }
            }),

            // 1b. Identitas Branding & Logo Perusahaan (Dual-Mode Smart Fallback)
            'companyBranding' => fn () => Cache::remember('company_branding', 3600, function () {
                try {
                    $settings = Setting::getAllSettings();
                    $hasCustomIcon = !empty($settings['company_logo_icon']) && Storage::disk('public')->exists($settings['company_logo_icon']);
                    $hasCustomFull = !empty($settings['company_logo_full']) && Storage::disk('public')->exists($settings['company_logo_full']);

                    return [
                        'name' => $settings['company_name'] ?? 'Trois Dinamika Sentosa',
                        'logo_icon' => $hasCustomIcon 
                            ? asset('storage/' . $settings['company_logo_icon']) 
                            : asset('images/TDS-favicon.png'),
                        'logo_full' => $hasCustomFull 
                            ? asset('storage/' . $settings['company_logo_full']) 
                            : asset('images/TDS-side-text.png'),
                        'has_custom_icon' => $hasCustomIcon,
                        'has_custom_full' => $hasCustomFull,
                    ];
                } catch (\Exception $e) {
                    return [
                        'name' => 'Trois Dinamika Sentosa',
                        'logo_icon' => asset('images/TDS-favicon.png'),
                        'logo_full' => asset('images/TDS-side-text.png'),
                        'has_custom_icon' => false,
                        'has_custom_full' => false,
                    ];
                }
            }),
            
            // 2. Status Bawaan Laravel (Reset Password dll)
            'status' => $request->session()->get('status'),
            
            // 3. Flash Messages
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => \App\Support\SafeErrorMessage::sanitizeText($request->session()->get('error')),
            ],
            
            // 4. Pengumuman Internal/Broadcast untuk Dashboard (Vue)
            'announcements' => fn () => $request->user() 
                ? Announcement::where('is_active', true)
                    ->where('target_audience', 'staff')
                    ->where(function ($q) use ($request) {
                        $q->where('type', 'broadcast')
                          ->orWhereHas('users', function ($uq) use ($request) {
                              $uq->where('users.user_id', $request->user()->user_id);
                          });
                    })
                    ->latest()
                    ->take(5)
                    ->get(['id', 'title', 'content', 'created_at'])
                : [],
            
            // 5. Informasi User & Spatie Permissions yang dipetakan secara presisi
            'auth' => [
                'user' => fn () => $request->user() ? (
                    $request->user() instanceof \App\Models\User ? [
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
                    ] : [
                        // ClientUser (bukan Client lagi)
                        'id'          => $request->user()->client_user_id,
                        'full_name'   => $request->user()->name,
                        'username'    => $request->user()->name,
                        'email'       => $request->user()->email,
                        'avatar_url'  => $request->user()->avatar_url,
                        'isGlobal'    => false,
                        'branch'      => null,
                        'roles'       => [],
                        'permissions' => [],
                        'employee_id' => null,
                    ]
                ) : null,
                // Perusahaan aktif (dari session)
                'activeClient' => fn () => session('active_client_id')
                    ? Client::find(session('active_client_id'))
                    : null,
                // Daftar perusahaan yang bisa diakses user
                'availableClients' => fn () => (auth()->guard('client')->user())
                    ? auth()->guard('client')->user()->clients()->get(['clients.client_id', 'client_name'])
                    : [],
            ],

            // 6. Badges / Beacons data untuk Sidebar (Lazy-loaded)
            'badges' => fn () => ($request->user() instanceof \App\Models\User)
                ? [
                    // Sales Order Internal badges
                    'badgePendingOrders' => $this->getPendingOrdersCount(),
                    'badgeSalesChangeRequests' => $this->getPendingSalesChangeRequests(),
                    'badgeTotalSalesOrderInternalGroup' => ($this->getPendingOrdersCount() + $this->getPendingSalesChangeRequests()),

                    // Client Order & Live Chat badges
                    'badgeClientReviews' => $this->getPendingClientReviews(),
                    'badgeClientChangeRequests' => $this->getPendingClientChangeRequests(),
                    'badgeChangeRequests' => ($this->getPendingSalesChangeRequests() + $this->getPendingClientChangeRequests()),
                    'badgeUnreadChats' => $this->getUnreadChatCount($request),
                    'badgeTotalClientOrderGroup' => ($this->getPendingClientReviews() + $this->getPendingClientChangeRequests() + $this->getUnreadChatCount($request)),
                    
                    // Invoice / Billing badges
                    'badgeOverdueInvoices' => $this->getOverdueInvoices($request),
                    'badgeDraftInvoices' => $this->getDraftInvoices($request),
                    'badgeTotalInvoiceGroup' => ($this->getOverdueInvoices($request) + $this->getDraftInvoices($request)),
                    
                    // Purchase / PO badges
                    'badgeDraftPOs' => $this->getDraftPOs($request),
                    'badgeTotalPurchasingGroup' => $this->getDraftPOs($request),
                    
                    // Clearance badges
                    'badgePendingClearance' => $this->getPendingClearance($request),
                    'badgeTotalPaymentGroup' => $this->getPendingClearance($request),
                    
                    // Inventory / Stock badges
                    'badgeDraftStockTransfers' => $this->getDraftStockTransfers($request),
                    'badgeDraftStockOpnames' => $this->getDraftStockOpnames($request),
                    'badgeTotalInventoryGroup' => ($this->getDraftStockTransfers($request) + $this->getDraftStockOpnames($request)),
                    
                    // HR / Employee contract badges
                    'badgeDraftEmployeeContracts' => $this->getDraftEmployeeContracts($request),
                    'badgeTotalHRGroup' => $this->getDraftEmployeeContracts($request),
                    
                    // Accounting badges
                    'badgeDraftExpenses' => $this->getDraftExpenses($request),
                    'badgeDraftFixedAssets' => $this->getDraftFixedAssets($request),
                    'badgeDraftLoans' => $this->getDraftLoans($request),
                    'badgeDraftInternalTransfers' => $this->getDraftInternalTransfers($request),
                    'badgeDraftBankReconciliations' => $this->getDraftBankReconciliations($request),
                    'badgeDraftRecurringJournals' => $this->getDraftRecurringJournals($request),
                    'badgeTotalAccountingGroup' => ($this->getDraftExpenses($request) 
                        + $this->getDraftFixedAssets($request) 
                        + $this->getDraftLoans($request) 
                        + $this->getDraftInternalTransfers($request) 
                        + $this->getDraftBankReconciliations($request)
                        + $this->getDraftRecurringJournals($request)),
                ]
                : (function () {
                    $clientId = session('active_client_id');
                    if (!$clientId) return [];
                    $client = \App\Models\Client::find($clientId);
                    if (!$client) return [];

                    $onlineOrdersCount = $this->getClientOnlineOrdersCount($client);
                    $salesOrdersCount  = $this->getClientSalesOrdersCount($client);
                    $unpaidInvoices    = $this->getClientUnpaidInvoices($client);
                    $overdueInvoices   = $this->getClientOverdueInvoices($client);
                    $pendingPayments   = $this->getClientPendingPaymentsCount($client);

                    return [
                        'badgeClientOnlineOrders'    => $onlineOrdersCount,
                        'badgeClientSalesOrders'     => $salesOrdersCount,
                        'badgeClientSalesQuotations' => $this->getClientSalesQuotationsCount($client),
                        'badgeUnpaidInvoices'        => $unpaidInvoices,
                        'badgeOverdueInvoicesClient' => $overdueInvoices,
                        'badgePendingPayments'       => $pendingPayments,

                        'badgeTotalClientOrderGroup' => $onlineOrdersCount,
                        'badgeTotalSalesOrderGroup'  => $salesOrdersCount,
                        'badgeTotalBillingGroup'     => ($unpaidInvoices + $pendingPayments),
                    ];
                })(),
        ];
    }

    private function getPendingOrdersCount()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) { 
                return \App\Models\ClientOrder::where('order_source', 'sales')->whereIn('status', ['draft', 'pending'])->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getPendingClientReviews()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) { 
                return \App\Models\ClientOrder::where('order_source', 'client')->where('status', 'pending_review')->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getPendingSalesChangeRequests()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('order_change_requests')) { 
                return \App\Models\OrderChangeRequest::whereHas('order', function($q) {
                    $q->where('order_source', 'sales');
                })->where('status', 'pending')->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getPendingClientChangeRequests()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('order_change_requests')) { 
                return \App\Models\OrderChangeRequest::whereHas('order', function($q) {
                    $q->where('order_source', 'client');
                })->where('status', 'pending')->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getPendingChangeRequests()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('order_change_requests')) { 
                return \App\Models\OrderChangeRequest::where('status', 'pending')->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getOverdueInvoices(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('invoices')) { 
                return \App\Models\Invoice::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->whereNotIn('status', ['draft', 'paid', 'cancelled'])
                    ->whereDate('due_date', '<', now())
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftInvoices(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('invoices')) { 
                return \App\Models\Invoice::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->whereIn('status', ['draft', 'pending_approval'])
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftPOs(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('purchase_orders')) { 
                return \App\Models\PurchaseOrder::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getPendingClearance(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('payments') && \Illuminate\Support\Facades\Schema::hasTable('purchase_order_payments')) { 
                if ($user->can('view-payment-clearance')) {
                    $pendingInvoicePayments = \App\Models\Payment::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->whereIn('status', ['pending_clearance', 'pending_verification'])
                        ->count();
                    $pendingPurch = \App\Models\PurchaseOrderPayment::when($branchId, fn($q) => $q->whereHas('purchaseOrder', fn($q2) => $q2->where('branch_id', $branchId)))
                        ->whereIn('status', ['pending_clearance', 'pending_verification'])
                        ->count();
                    return $pendingInvoicePayments + $pendingPurch;
                }
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftStockTransfers(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('stock_transfers')) { 
                return \App\Models\StockTransfer::when($branchId, fn($q) => $q->where('origin_branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftStockOpnames(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('stock_opnames')) { 
                return \App\Models\StockOpname::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftEmployeeContracts(Request $request)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('employee_contracts')) { 
                return \App\Models\EmployeeContract::whereIn('status', ['draft', 'pending'])->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftExpenses(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('expenses')) { 
                return \App\Models\Expense::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftFixedAssets(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('fixed_assets')) { 
                return \App\Models\FixedAsset::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftLoans(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('loans')) { 
                return \App\Models\Loan::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->whereIn('status', ['draft', 'pending'])
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftInternalTransfers(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('internal_transfers')) { 
                return \App\Models\InternalTransfer::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->whereIn('status', ['draft', 'pending'])
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftBankReconciliations(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('bank_reconciliations')) { 
                return \App\Models\BankReconciliation::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getDraftRecurringJournals(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        $branchId = $user->isGlobal() ? null : $user->branch_id;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('recurring_journals')) { 
                return \App\Models\RecurringJournal::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', 'draft')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getClientOnlineOrdersCount($client)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) { 
                $unfinishedOrders = \App\Models\ClientOrder::where('client_id', $client->client_id)
                    ->where('order_source', 'client')
                    ->whereNotIn('status', ['completed', 'cancelled', 'rejected'])
                    ->count();

                $pendingChangeRequests = \Illuminate\Support\Facades\Schema::hasTable('order_change_requests')
                    ? \App\Models\OrderChangeRequest::where('client_id', $client->client_id)
                        ->where('status', 'pending')
                        ->whereHas('order', fn($q) => $q->where('order_source', 'client'))
                        ->count()
                    : 0;

                return $unfinishedOrders + $pendingChangeRequests;
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getClientSalesQuotationsCount($client)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('sales_quotations')) { 
                return \App\Models\SalesQuotation::where('client_id', $client->client_id)
                    ->where('status', 'negotiation')
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getClientSalesOrdersCount($client)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('orders')) { 
                $unfinishedOrders = \App\Models\ClientOrder::where('client_id', $client->client_id)
                    ->where('order_source', 'sales')
                    ->whereNotIn('status', ['draft', 'completed', 'cancelled', 'rejected'])
                    ->count();

                $pendingChangeRequests = \Illuminate\Support\Facades\Schema::hasTable('order_change_requests')
                    ? \App\Models\OrderChangeRequest::where('client_id', $client->client_id)
                        ->where('status', 'pending')
                        ->whereHas('order', fn($q) => $q->where('order_source', 'sales'))
                        ->count()
                    : 0;

                return $unfinishedOrders + $pendingChangeRequests;
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getClientPendingPaymentsCount($client)
    {
        try {
            $singlePaymentsCount = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('payments')) { 
                $singlePaymentsCount = \App\Models\Payment::whereHas('invoice', fn($q) => $q->where('client_id', $client->client_id))
                    ->whereIn('status', ['pending_verification', 'pending_clearance'])
                    ->count();
            }

            $bulkPaymentsCount = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('bulk_invoice_payments')) { 
                $bulkPaymentsCount = \App\Models\BulkInvoicePayment::where('client_id', $client->client_id)
                    ->whereIn('status', ['pending_verification', 'pending'])
                    ->count();
            }

            return $singlePaymentsCount + $bulkPaymentsCount;
        } catch (\Exception $e) { }
        return 0;
    }

    private function getClientUnpaidInvoices($client)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('invoices')) { 
                return \App\Models\Invoice::where('client_id', $client->client_id)
                    ->whereIn('status', ['unpaid', 'partially_paid'])
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getClientOverdueInvoices($client)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('invoices')) { 
                return \App\Models\Invoice::where('client_id', $client->client_id)
                    ->whereIn('status', ['unpaid', 'partially_paid'])
                    ->whereDate('due_date', '<', now())
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getUnreadChatCount(Request $request)
    {
        $user = $request->user();
        if (!$user) return 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('chat_messages') && \Illuminate\Support\Facades\Schema::hasTable('chat_threads')) { 
                return \App\Models\ChatMessage::where('sender_id', '!=', $user->user_id)
                    ->where('is_read', false)
                    ->whereHas('thread', function ($q) use ($user) {
                        $q->where('type', 'client')
                          ->orWhere(function ($sub) use ($user) {
                              $sub->where('type', 'internal')
                                  ->where(function ($sub2) use ($user) {
                                      $sub2->where('assigned_admin_id', $user->user_id)
                                           ->orWhere('target_admin_id', $user->user_id);
                                  });
                          });
                    })
                    ->count();
            }
        } catch (\Exception $e) { }
        return 0;
    }

    private function getTranslations(string $locale): array
    {
        $path = lang_path("{$locale}.json");
        if (file_exists($path)) {
            $content = file_get_contents($path);
            return json_decode($content, true) ?? [];
        }
        return [];
    }
}
