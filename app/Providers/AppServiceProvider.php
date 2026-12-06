<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Doctrine\DBAL\Types\Type;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use App\Models\AuditLog;

// Import Models
use App\Models\Setting;
use App\Models\ClientOrder; 
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Invoice;
use App\Models\InvoiceReturn;
use App\Models\PurchaseReturn;
use App\Models\Announcement;
use App\Models\OrderChangeRequest;
use App\Models\Payment;
use App\Models\PurchaseOrderPayment;

// Import Observers
use App\Observers\ProductReviewObserver;

// Import Policies
use App\Policies\OrderPolicy;   
use App\Policies\PurchaseOrderPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\ProductPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\InvoiceReturnPolicy;
use App\Policies\PurchaseReturnPolicy;
use App\Policies\AnnouncementPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Observers
        ProductReview::observe(ProductReviewObserver::class);

        // Konfigurasi Trusted Proxies secara aman dari config('app.trusted_proxies')
        if ($trustedProxies = config('app.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at(
                $trustedProxies === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', (string) $trustedProxies))))
            );
        }

        // =====================================================================
        // [PERBAIKAN HTTPS & NGROK] Memaksa penggunaan HTTPS saat diakses via HTTPS / Proxy / Ngrok
        // =====================================================================
        if (
            request()->isSecure() ||
            request()->header('x-forwarded-proto') === 'https' ||
            request()->header('x-forwarded-ssl') === 'on' ||
            request()->server('HTTPS') === 'on' ||
            str_contains(request()->getHost(), 'ngrok') ||
            str_starts_with(config('app.url'), 'https://')
        ) {
            URL::forceScheme('https');
        }

        // =====================================================================
        // 1. KONFIGURASI TAMPILAN & DATABASE
        // =====================================================================

        Paginator::useTailwind();

        // Membajak pembuatan URL Verifikasi agar mengarah ke portal Admin
        VerifyEmail::createUrlUsing(function ($notifiable) {
            return URL::temporarySignedRoute(
                'admin.verification.verify',
                Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );
        });

        // Fix ENUM Doctrine
        try {
            if (class_exists(Type::class) && !Type::hasType('enum')) {
                Type::addType('enum', 'Doctrine\DBAL\Types\StringType');
                DB::connection()
                    ->getDoctrineSchemaManager()
                    ->getDatabasePlatform()
                    ->registerDoctrineTypeMapping('enum', 'string');
            }
        } catch (\Exception $e) {
            // Silent error handling
        }

        // =====================================================================
        // --- VIEW COMPOSERS (UNTUK BADGE SIDEBAR & GLOBAL DATA) ---
        // =====================================================================
        
        // 1. SIDEBAR ADMIN
        View::composer('admin.layouts.partials.sidebar-links', function ($view) {
            $user = auth()->guard('web')->user();
            if (!$user) return;

            $branchId = $user->isGlobal() ? null : $user->branch_id;

            $pendingOrdersCount = 0;
            try {
                if (Schema::hasTable('orders')) { 
                    $pendingOrdersCount = ClientOrder::whereIn('status', ['draft', 'pending'])->count();
                }
            } catch (\Exception $e) { }

            $pendingClientReviews = 0;
            try {
                if (Schema::hasTable('orders')) { 
                    $pendingClientReviews = ClientOrder::where('order_source', 'client')->where('status', 'pending_review')->count();
                }
            } catch (\Exception $e) { }

            $pendingSalesChangeRequests = 0;
            $pendingClientChangeRequests = 0;
            try {
                if (Schema::hasTable('order_change_requests')) { 
                    $pendingSalesChangeRequests = OrderChangeRequest::whereHas('order', fn($q) => $q->where('order_source', 'sales'))->where('status', 'pending')->count();
                    $pendingClientChangeRequests = OrderChangeRequest::whereHas('order', fn($q) => $q->where('order_source', 'client'))->where('status', 'pending')->count();
                }
            } catch (\Exception $e) { }

            $pendingChangeRequests = $pendingSalesChangeRequests + $pendingClientChangeRequests;

            $overdueInvoices = 0;
            try {
                if (Schema::hasTable('invoices')) { 
                    $overdueInvoices = Invoice::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->whereNotIn('status', ['draft', 'paid', 'cancelled'])
                        ->whereDate('due_date', '<', now())
                        ->count();
                }
            } catch (\Exception $e) { }

            $draftPOs = 0;
            try {
                if (Schema::hasTable('purchase_orders')) { 
                    $draftPOs = PurchaseOrder::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->where('status', 'draft')
                        ->count();
                }
            } catch (\Exception $e) { }

            $pendingClearance = 0;
            try {
                if (Schema::hasTable('payments') && Schema::hasTable('purchase_order_payments')) { 
                    if ($user->can('view-payment-clearance')) {
                        $pendingInvoicePayments = Payment::when($branchId, fn($q) => $q->where('branch_id', $branchId))
                            ->whereIn('status', ['pending_clearance', 'pending_verification'])
                            ->count();
                        $pendingPurch = PurchaseOrderPayment::when($branchId, fn($q) => $q->whereHas('purchaseOrder', fn($q2) => $q2->where('branch_id', $branchId)))
                            ->whereIn('status', ['pending_clearance', 'pending_verification'])
                            ->count();
                        $pendingClearance = $pendingInvoicePayments + $pendingPurch;
                    }
                }
            } catch (\Exception $e) { }

            // Kirim variabel ke View Admin
            $view->with([
                'badgePendingOrders' => $pendingOrdersCount,
                'badgeSalesChangeRequests' => $pendingSalesChangeRequests,
                'badgeTotalSalesOrderInternalGroup' => ($pendingOrdersCount + $pendingSalesChangeRequests),

                'badgeClientReviews' => $pendingClientReviews,
                'badgeClientChangeRequests' => $pendingClientChangeRequests,
                'badgeChangeRequests' => $pendingChangeRequests,
                'badgeTotalClientOrderGroup' => ($pendingClientReviews + $pendingClientChangeRequests),
                
                'badgeOverdueInvoices' => $overdueInvoices,
                'badgeTotalInvoiceGroup' => $overdueInvoices,

                'badgeDraftPOs' => $draftPOs,
                'badgeTotalPurchasingGroup' => $draftPOs,

                'badgePendingClearance' => $pendingClearance,
                'badgeTotalPaymentGroup' => $pendingClearance,
            ]);
        });

        // 2. SIDEBAR CLIENT
        View::composer('client.layouts.partials.sidebar-links', function ($view) {
            $client = auth()->guard('client')->user();
            if (!$client) return;

            $pendingOrders = 0;
            try {
                if (Schema::hasTable('orders')) { 
                    $pendingOrders = ClientOrder::where('client_id', $client->client_id)
                        ->whereIn('status', ['pending', 'pending_review'])
                        ->count();
                }
            } catch (\Exception $e) { }

            $unpaidInvoices = 0;
            $overdueInvoices = 0;
            try {
                if (Schema::hasTable('invoices')) { 
                    $invoicesQuery = Invoice::where('client_id', $client->client_id)
                        ->whereIn('status', ['unpaid', 'partially_paid']);
                    
                    $unpaidInvoices = (clone $invoicesQuery)->count();
                    $overdueInvoices = (clone $invoicesQuery)->whereDate('due_date', '<', now())->count();
                }
            } catch (\Exception $e) { }

            // Kirim variabel ke View Client
            $view->with([
                'badgePendingClientOrders' => $pendingOrders,
                'badgeUnpaidInvoices' => $unpaidInvoices,
                'badgeOverdueInvoicesClient' => $overdueInvoices,
                'badgeTotalBillingGroup' => $unpaidInvoices, // Grup Tagihan muncul badge jika ada tagihan aktif
            ]);
        });

        // Layout Client (Menampilkan Pengumuman)
        if (class_exists(\App\View\Composers\AnnouncementComposer::class)) {
            View::composer(
                'client.layouts.app', 
                \App\View\Composers\AnnouncementComposer::class
            );
        }

        // Share System Version Global (Tersedia untuk Admin & Client)
        if (!$this->app->runningInConsole()) {
            try {
                if (Schema::hasTable('settings')) {
                    $versionSetting = DB::table('settings')->where('key', 'system_version')->first();
                    $systemVersion = $versionSetting->value ?? '1.0.0';
                    View::share('systemVersion', $systemVersion);
                } else {
                    View::share('systemVersion', '1.0.0');
                }
            } catch (\Exception $e) {
                View::share('systemVersion', '1.0.0');
            }
        }

        // =====================================================================
        // 2. KONFIGURASI AUTH & POLICIES
        // =====================================================================

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('admin.password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)
                ->subject('Permintaan Reset Password - Portal Internal ' . config('app.name'))
                ->greeting('Halo, ' . ($notifiable->full_name ?? 'Tim Trois Dinamika') . '!')
                ->line('Anda menerima email ini karena sistem kami menerima permintaan pengaturan ulang (reset) password untuk akun staf Anda.')
                ->action('Reset Password Sekarang', $url)
                ->line('Tautan reset password ini hanya berlaku dan akan kedaluwarsa dalam 60 menit.')
                ->line('Jika Anda tidak merasa meminta reset password, abaikan email ini. Tidak ada tindakan lebih lanjut yang diperlukan dan keamanan akun Anda tetap terjaga.')
                ->salutation('Salam Hangat, Divisi IT Trois Dinamika');
        });

        // Register Policies
        Gate::policy(\App\Models\ClientOrder::class, \App\Policies\ClientOrderPolicy::class);
        Gate::policy(\App\Models\PurchaseOrder::class, \App\Policies\PurchaseOrderPolicy::class);
        Gate::policy(\App\Models\Supplier::class, \App\Policies\SupplierPolicy::class);
        Gate::policy(\App\Models\Product::class, \App\Policies\ProductPolicy::class);
        Gate::policy(\App\Models\Invoice::class, \App\Policies\InvoicePolicy::class);
        Gate::policy(\App\Models\InvoiceReturn::class, \App\Policies\InvoiceReturnPolicy::class);
        Gate::policy(\App\Models\PurchaseReturn::class, \App\Policies\PurchaseReturnPolicy::class);
        Gate::policy(\App\Models\Announcement::class, \App\Policies\AnnouncementPolicy::class);
        Gate::policy(\App\Models\Expense::class, \App\Policies\ExpensePolicy::class);
        Gate::policy(\App\Models\EquityTransaction::class, \App\Policies\EquityTransactionPolicy::class);
        Gate::policy(\App\Models\Loan::class, \App\Policies\LoanPolicy::class);
        Gate::policy(\App\Models\FixedAsset::class, \App\Policies\FixedAssetPolicy::class);
        Gate::policy(\App\Models\ManualJournal::class, \App\Policies\ManualJournalPolicy::class);
        Gate::policy(\App\Models\BankReconciliation::class, \App\Policies\BankReconciliationPolicy::class);
        Gate::policy(\App\Models\InternalTransfer::class, \App\Policies\InternalTransferPolicy::class);
        Gate::policy(\App\Models\StockTransfer::class, \App\Policies\StockTransferPolicy::class);
        Gate::policy(\App\Models\StockOpname::class, \App\Policies\StockOpnamePolicy::class);
        Gate::policy(\App\Models\ChartOfAccount::class, \App\Policies\ChartOfAccountPolicy::class);
        Gate::policy(\App\Models\Budget::class, \App\Policies\BudgetPolicy::class);
        Gate::policy(\App\Models\CostCenter::class, \App\Policies\CostCenterPolicy::class);
        Gate::policy(\App\Models\RecurringJournal::class, \App\Policies\RecurringJournalPolicy::class);
        Gate::policy(\App\Models\Lead::class, \App\Policies\LeadPolicy::class);
        Gate::policy(\App\Models\Project::class, \App\Policies\ProjectPolicy::class);
        Gate::policy(\App\Models\ProjectMaterialUsage::class, \App\Policies\ProjectMaterialUsagePolicy::class);
        // Gate::policy(\App\Models\Currency::class, \App\Policies\CurrencyPolicy::class);

        // Superadmin Bypass 
        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole(['administrator', 'executive_admin'])) {
                return true; 
            }
        });

        // =====================================================================
        // 3. AUDIT LOG UNTUK LOGIN & LOGOUT
        // =====================================================================
        Event::listen(function (Login $event) {
            // Tentukan guard apa yang sedang login
            $guard = auth()->guard('client')->check() ? 'client' : 'admin';
            
            AuditLog::create([
                'user_type'    => $guard,
                'user_id'      => $event->user->getKey(),
                'action'       => 'login',
                'subject_type' => get_class($event->user),
                'subject_id'   => $event->user->getKey(),
                'ip_address'   => request()->ip(),
                'description'  => 'Pengguna berhasil melakukan login ke dalam sistem.',
                'properties'   => ['user_agent' => request()->userAgent()]
            ]);
        });

        Event::listen(function (Logout $event) {
            if ($event->user) {
                // Tentukan guard berdasarkan class user yang logout
                $guard = (get_class($event->user) === \App\Models\Client::class) ? 'client' : 'admin';

                AuditLog::create([
                    'user_type'    => $guard,
                    'user_id'      => $event->user->getKey(),
                    'action'       => 'logout',
                    'subject_type' => get_class($event->user),
                    'subject_id'   => $event->user->getKey(),
                    'ip_address'   => request()->ip(),
                    'description'  => 'Pengguna keluar (logout) dari sistem.',
                    'properties'   => ['user_agent' => request()->userAgent()]
                ]);
            }
        });
    }
}
