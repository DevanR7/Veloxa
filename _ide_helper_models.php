<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property string|null $title
 * @property string $content
 * @property string $type
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Client> $clients
 * @property-read int|null $clients_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereContent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Announcement withoutTrashed()
 */
	class Announcement extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string|null $user_type
 * @property int|null $user_id
 * @property string $action
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $description
 * @property array<array-key, mixed>|null $properties
 * @property string|null $ip_address
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $subject
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereAction($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereIpAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereProperties($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereSubjectId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereSubjectType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AuditLog whereUserType($value)
 */
	class AuditLog extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $reconciliation_id
 * @property int $chart_of_account_id
 * @property int|null $company_bank_account_id
 * @property \Illuminate\Support\Carbon $statement_date
 * @property float $statement_balance
 * @property float $closing_balance
 * @property float $difference
 * @property string $status
 * @property int|null $user_id
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ChartOfAccount $account
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\CompanyBankAccount|null $companyBankAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\GeneralLedger> $journalEntries
 * @property-read int|null $journal_entries_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereChartOfAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereClosingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereCompanyBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereDifference($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereReconciliationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereStatementBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereStatementDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BankReconciliation whereUserId($value)
 */
	class BankReconciliation extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property bool $is_hq
 * @property int|null $inventory_source_branch_id
 * @property string|null $address
 * @property string|null $phone
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read Branch|null $inventorySource
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $users
 * @property-read int|null $users_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereInventorySourceBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereIsHq($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Branch withoutTrashed()
 */
	class Branch extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $brand_id
 * @property string $name
 * @property string|null $logo_path
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereBrandId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereLogoPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Brand withoutTrashed()
 */
	class Brand extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $bulk_invoice_payment_id
 * @property int|null $branch_id
 * @property int $client_id
 * @property int|null $processed_by_user_id
 * @property \Illuminate\Support\Carbon $payment_date
 * @property float $total_amount
 * @property int|null $payment_method_id
 * @property int|null $company_bank_account_id
 * @property string $status
 * @property string|null $notes
 * @property array<array-key, mixed>|null $details
 * @property string|null $reference_number
 * @property string|null $proof_of_payment_path
 * @property string|null $payment_number
 * @property int|null $approved_by_user_id
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property int|null $rejected_by_user_id
 * @property \Illuminate\Support\Carbon|null $rejected_at
 * @property string|null $rejection_reason
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\User|null $approvedByUser
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\Client|null $client
 * @property-read \App\Models\CompanyBankAccount|null $companyBankAccount
 * @property-read \App\Models\PaymentMethod|null $paymentMethod
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\User|null $processedByUser
 * @property-read \App\Models\User|null $rejectedByUser
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereApprovedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereApprovedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereBulkInvoicePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereCompanyBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereDetails($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment wherePaymentMethodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment wherePaymentNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereProcessedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereProofOfPaymentPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereRejectedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereRejectedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereRejectionReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkInvoicePayment whereUpdatedAt($value)
 */
	class BulkInvoicePayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $bulk_purchase_payment_id
 * @property int|null $branch_id
 * @property int $supplier_id
 * @property int $processed_by_user_id
 * @property \Illuminate\Support\Carbon $payment_date
 * @property float $total_amount
 * @property int|null $payment_method_id
 * @property int|null $company_bank_account_id
 * @property string $status
 * @property string|null $notes
 * @property string|null $reference_number
 * @property string|null $proof_of_payment_path
 * @property string|null $payment_number
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\CompanyBankAccount|null $companyBankAccount
 * @property-read \App\Models\PaymentMethod|null $paymentMethod
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderPayment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\User|null $processor
 * @property-read \App\Models\Supplier|null $supplier
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereBulkPurchasePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereCompanyBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment wherePaymentMethodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment wherePaymentNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereProcessedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereProofOfPaymentPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BulkPurchasePayment whereUpdatedAt($value)
 */
	class BulkPurchasePayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $icon
 * @property int $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
 * @property-read int|null $products_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereIcon($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereSlug($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category withoutTrashed()
 */
	class Category extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $account_id
 * @property string $account_number
 * @property string $account_name
 * @property string $account_type
 * @property string $normal_balance
 * @property int|null $parent_account_id
 * @property bool $is_active
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ChartOfAccount> $children
 * @property-read int|null $children_count
 * @property-read ChartOfAccount|null $parent
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereAccountName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereAccountNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereAccountType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereNormalBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereParentAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ChartOfAccount whereUpdatedAt($value)
 */
	class ChartOfAccount extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $client_id
 * @property string|null $google_id
 * @property string $client_name
 * @property string|null $email
 * @property string|null $avatar_path
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $password
 * @property bool $is_approved
 * @property int $is_locked
 * @property string|null $remember_token
 * @property string|null $person_in_charge
 * @property string|null $address
 * @property array<array-key, mixed>|null $phone_numbers
 * @property bool $has_credit_limit
 * @property float $credit_limit
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Announcement> $announcements
 * @property-read int|null $announcements_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ClientOrder> $clientOrders
 * @property-read int|null $client_orders_count
 * @property-read mixed $avatar_url
 * @property-read float $balance
 * @property-read float $pending_balance
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Invoice> $invoices
 * @property-read int|null $invoices_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ClientLedger> $ledgers
 * @property-read int|null $ledgers_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ClientOrder> $orders
 * @property-read int|null $orders_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereAvatarPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereClientName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereCreditLimit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereGoogleId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereHasCreditLimit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereIsApproved($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereIsLocked($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client wherePersonInCharge($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client wherePhoneNumbers($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Client withoutTrashed()
 */
	class Client extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $ledger_id
 * @property int $client_id
 * @property int|null $invoice_id
 * @property string $reference_type
 * @property int $reference_id
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property string $type
 * @property float $amount
 * @property string $status
 * @property string $description
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Client|null $client
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $reference
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereLedgerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientLedger whereUserId($value)
 */
	class ClientLedger extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $order_id
 * @property int|null $branch_id
 * @property string $order_number
 * @property int $client_id
 * @property int|null $user_id_sales
 * @property int|null $invoice_id
 * @property \Illuminate\Support\Carbon $order_date
 * @property float $total_amount
 * @property string $status
 * @property string $order_source
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrderChangeRequest> $changeRequests
 * @property-read int|null $change_requests_count
 * @property-read \App\Models\Client|null $client
 * @property-read \App\Models\Invoice|null $invoice
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ClientOrderItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\User|null $sales
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereOrderDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereOrderNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereOrderSource($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder whereUserIdSales($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrder withoutTrashed()
 */
	class ClientOrder extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $order_id
 * @property int $product_id
 * @property numeric $quantity
 * @property numeric $price_per_unit
 * @property numeric $subtotal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ClientOrder|null $order
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem wherePricePerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ClientOrderItem whereUpdatedAt($value)
 */
	class ClientOrderItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $company_bank_account_id
 * @property int|null $branch_id
 * @property string $bank_name
 * @property string $account_name
 * @property string|null $account_number
 * @property int|null $chart_of_account_id
 * @property bool $is_active
 * @property bool $show_in_invoice
 * @property bool $show_in_purchase_order
 * @property bool $show_in_pdf
 * @property bool $show_in_client_portal
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ChartOfAccount|null $account
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $invoicePayments
 * @property-read int|null $invoice_payments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderPayment> $purchasePayments
 * @property-read int|null $purchase_payments_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereAccountName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereAccountNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereBankName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereChartOfAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereCompanyBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereShowInClientPortal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereShowInInvoice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereShowInPdf($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereShowInPurchaseOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyBankAccount withoutTrashed()
 */
	class CompanyBankAccount extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $image_path
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery whereImagePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CompanyGallery whereUpdatedAt($value)
 */
	class CompanyGallery extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $depreciation_id
 * @property int $fixed_asset_id
 * @property \Illuminate\Support\Carbon $depreciation_date
 * @property float $amount
 * @property string $journal_group_id
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\FixedAsset $fixedAsset
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereDepreciationDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereDepreciationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereFixedAssetId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereJournalGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Depreciation whereUpdatedAt($value)
 */
	class Depreciation extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $transaction_id
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property string $type
 * @property string $description
 * @property float $amount
 * @property int|null $user_id
 * @property int|null $equity_account_id
 * @property int|null $cash_bank_account_id
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\ChartOfAccount|null $cashBankAccount
 * @property-read \App\Models\ChartOfAccount|null $equityAccount
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereCashBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereEquityAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EquityTransaction whereUserId($value)
 */
	class EquityTransaction extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $expense_id
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon $expense_date
 * @property string|null $category
 * @property string $description
 * @property float $amount
 * @property int|null $user_id
 * @property int|null $chart_of_account_id
 * @property int|null $cash_bank_account_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\ChartOfAccount|null $cashBankAccount
 * @property-read \App\Models\ChartOfAccount|null $expenseAccount
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCashBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereChartOfAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereExpenseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereExpenseId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Expense whereUserId($value)
 */
	class Expense extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $asset_id
 * @property string $asset_name
 * @property string|null $description
 * @property \Illuminate\Support\Carbon $purchase_date
 * @property float $purchase_cost
 * @property bool $is_migrated Penanda aset hasil migrasi dari sistem lama
 * @property float $accumulated_depreciation_at_migration Total akumulasi penyusutan di sistem lama
 * @property int|null $user_id
 * @property int|null $fixed_asset_account_id
 * @property int|null $cash_bank_account_id
 * @property int|null $accumulated_depreciation_account_id
 * @property int|null $depreciation_expense_account_id
 * @property string|null $depreciation_method
 * @property int|null $useful_life_months
 * @property float $salvage_value
 * @property float|null $current_book_value
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ChartOfAccount|null $accumulatedDepreciationAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\ChartOfAccount|null $assetAccount
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\ChartOfAccount|null $cashBankAccount
 * @property-read \App\Models\ChartOfAccount|null $depreciationExpenseAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Depreciation> $depreciations
 * @property-read int|null $depreciations_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereAccumulatedDepreciationAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereAccumulatedDepreciationAtMigration($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereAssetId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereAssetName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereCashBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereCurrentBookValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereDepreciationExpenseAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereDepreciationMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereFixedAssetAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereIsMigrated($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset wherePurchaseCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset wherePurchaseDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereSalvageValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereUsefulLifeMonths($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FixedAsset whereUserId($value)
 */
	class FixedAsset extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $ledger_id
 * @property int|null $branch_id
 * @property string $journal_group_id
 * @property int $chart_of_account_id
 * @property \Illuminate\Support\Carbon $entry_date
 * @property float $debit
 * @property float $credit
 * @property string $description
 * @property string $reference_type
 * @property int $reference_id
 * @property int|null $user_id
 * @property int|null $bank_reconciliation_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ChartOfAccount $account
 * @property-read \App\Models\BankReconciliation|null $bankReconciliation
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $reference
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereBankReconciliationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereChartOfAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereCredit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereDebit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereEntryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereJournalGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereLedgerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GeneralLedger whereUserId($value)
 */
	class GeneralLedger extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $transfer_id
 * @property string $transfer_number
 * @property int $from_bank_account_id
 * @property int $to_bank_account_id
 * @property float $amount
 * @property \Illuminate\Support\Carbon $transfer_date
 * @property string|null $reference_number
 * @property string|null $notes
 * @property int|null $user_id
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\CompanyBankAccount|null $fromAccount
 * @property-read \App\Models\CompanyBankAccount|null $toAccount
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereFromBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereToBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereTransferDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereTransferId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereTransferNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InternalTransfer whereUserId($value)
 */
	class InternalTransfer extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $invoice_id
 * @property int|null $branch_id
 * @property string $invoice_number
 * @property int $client_id
 * @property int|null $tax_id
 * @property int|null $user_id_sales
 * @property \Illuminate\Support\Carbon $order_date
 * @property \Illuminate\Support\Carbon $due_date
 * @property float $subtotal
 * @property float $discount_percentage
 * @property float $discount_amount
 * @property bool $apply_disc_fee
 * @property float|null $disc_fee_percent
 * @property float|null $disc_fee_amount
 * @property bool $apply_rounding_discount
 * @property float|null $rounding_discount_amount
 * @property bool $use_custom_dpp_factor
 * @property float|null $custom_dpp_factor
 * @property float|null $taxable_amount
 * @property float|null $dpp
 * @property float|null $ppn
 * @property float $total_amount
 * @property float $amount_paid
 * @property numeric $total_refunded
 * @property string $status
 * @property string $delivery_status
 * @property string|null $pending_snap_token
 * @property string|null $pending_snap_order_id
 * @property \Illuminate\Support\Carbon|null $pending_snap_expires_at
 * @property string|null $notes
 * @property string|null $payment_link
 * @property string|null $payment_link_expires_at
 * @property int|null $total_coly
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceAdditionalCost> $additionalCosts
 * @property-read int|null $additional_costs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceAdjustment> $adjustments
 * @property-read int|null $adjustments_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\Client|null $client
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceReturn> $deductingReturns
 * @property-read int|null $deducting_returns_count
 * @property-read float $available_overpayment
 * @property-read float $real_remaining_balance
 * @property-read float $remaining_balance
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceItem> $items
 * @property-read int|null $items_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Payment> $payments
 * @property-read int|null $payments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceReturn> $returns
 * @property-read int|null $returns_count
 * @property-read \App\Models\User|null $sales
 * @property-read \App\Models\Tax|null $tax
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereApplyDiscFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereApplyRoundingDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereCustomDppFactor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDeliveryStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDiscFeeAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDiscFeePercent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDiscountAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDiscountPercentage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDpp($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereDueDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereOrderDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice wherePaymentLink($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice wherePaymentLinkExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice wherePendingSnapExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice wherePendingSnapOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice wherePendingSnapToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice wherePpn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereRoundingDiscountAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereTaxId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereTaxableAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereTotalColy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereTotalRefunded($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereUseCustomDppFactor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invoice whereUserIdSales($value)
 */
	class Invoice extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $invoice_id
 * @property string $description
 * @property float $amount
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdditionalCost whereUpdatedAt($value)
 */
	class InvoiceAdditionalCost extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $adjustment_id
 * @property int $invoice_id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $adjustment_date
 * @property string $type
 * @property float $amount
 * @property bool $is_calculation_adjustment
 * @property string $reason
 * @property array<array-key, mixed>|null $details
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Invoice $invoice
 * @property-read \App\Models\ClientLedger|null $ledgerEntry
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereAdjustmentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereAdjustmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereDetails($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereIsCalculationAdjustment($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceAdjustment withoutTrashed()
 */
	class InvoiceAdjustment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $invoice_id
 * @property int $product_id
 * @property float $quantity
 * @property float $quantity_returned
 * @property float $price_per_unit
 * @property float $hpp
 * @property array<array-key, mixed>|null $discounts
 * @property float $subtotal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Invoice $invoice
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereDiscounts($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereHpp($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem wherePricePerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereQuantityReturned($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceItem whereUpdatedAt($value)
 */
	class InvoiceItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $return_id
 * @property string $return_number
 * @property int|null $branch_id
 * @property int $client_id
 * @property int $invoice_id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $return_date
 * @property string $return_handling_type
 * @property string|null $notes
 * @property float $total_amount
 * @property float $total_hpp_amount
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\Client|null $client
 * @property-read \App\Models\Invoice $invoice
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceReturnItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereReturnDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereReturnHandlingType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereReturnId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereReturnNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereTotalHppAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturn whereUserId($value)
 */
	class InvoiceReturn extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $return_id
 * @property int $product_id
 * @property numeric $quantity
 * @property numeric $price_per_unit
 * @property numeric $subtotal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\InvoiceReturn $invoiceReturn
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem wherePricePerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereReturnId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvoiceReturnItem whereUpdatedAt($value)
 */
	class InvoiceReturnItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $loan_id
 * @property string $lender_name
 * @property int|null $branch_id
 * @property string|null $reference_number
 * @property string|null $description
 * @property \Illuminate\Support\Carbon $loan_date
 * @property float $principal_amount
 * @property float $remaining_balance
 * @property string $status
 * @property int|null $user_id
 * @property int|null $loan_account_id
 * @property int|null $cash_bank_account_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\ChartOfAccount|null $cashBankAccount
 * @property-read \App\Models\ChartOfAccount|null $loanAccount
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\LoanPayment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereCashBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereLenderName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereLoanAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereLoanDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereLoanId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan wherePrincipalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereRemainingBalance($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Loan whereUserId($value)
 */
	class Loan extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $payment_id
 * @property int $loan_id
 * @property \Illuminate\Support\Carbon $payment_date
 * @property float $principal_paid
 * @property float $interest_paid
 * @property float $total_paid
 * @property string|null $notes
 * @property int|null $user_id
 * @property int|null $interest_expense_account_id
 * @property int|null $cash_bank_account_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\ChartOfAccount|null $cashBankAccount
 * @property-read \App\Models\ChartOfAccount|null $interestExpenseAccount
 * @property-read \App\Models\Loan $loan
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereCashBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereInterestExpenseAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereInterestPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereLoanId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment wherePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment wherePrincipalPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereTotalPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LoanPayment whereUserId($value)
 */
	class LoanPayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $journal_id
 * @property string $journal_number
 * @property \Illuminate\Support\Carbon $entry_date
 * @property string $description
 * @property float $total_debit
 * @property float $total_credit
 * @property int|null $user_id
 * @property int|null $branch_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ManualJournalEntry> $entries
 * @property-read int|null $entries_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereEntryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereJournalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereJournalNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereTotalCredit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereTotalDebit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournal whereUserId($value)
 */
	class ManualJournal extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $entry_id
 * @property int $journal_id
 * @property int $chart_of_account_id
 * @property float $debit
 * @property float $credit
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\ChartOfAccount $account
 * @property-read \App\Models\ManualJournal $manualJournal
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereChartOfAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereCredit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereDebit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereEntryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereJournalId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ManualJournalEntry whereUpdatedAt($value)
 */
	class ManualJournalEntry extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $request_id
 * @property int $order_id
 * @property int $client_id
 * @property string $request_type
 * @property string $status
 * @property string|null $client_notes
 * @property string|null $admin_notes
 * @property int|null $processed_by_user_id
 * @property \Illuminate\Support\Carbon|null $processed_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Client|null $client
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\OrderChangeRequestItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\ClientOrder|null $order
 * @property-read \App\Models\User|null $processor
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereAdminNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereClientNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereProcessedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereProcessedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereRequestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereRequestType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequest whereUpdatedAt($value)
 */
	class OrderChangeRequest extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $order_change_request_id
 * @property int $product_id
 * @property float|null $original_quantity
 * @property float $requested_quantity
 * @property string $action
 * @property float $price_per_unit
 * @property float $subtotal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\OrderChangeRequest $changeRequest
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereAction($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereOrderChangeRequestId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereOriginalQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem wherePricePerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereRequestedQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|OrderChangeRequestItem whereUpdatedAt($value)
 */
	class OrderChangeRequestItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $payment_id
 * @property int|null $branch_id
 * @property int $invoice_id
 * @property int|null $bulk_invoice_payment_id
 * @property int|null $received_by_user_id
 * @property \Illuminate\Support\Carbon $payment_date
 * @property float $amount
 * @property int|null $payment_method_id
 * @property int|null $company_bank_account_id
 * @property string|null $reference_number
 * @property string|null $proof_of_payment_path
 * @property string|null $transaction_id
 * @property string $status
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\BulkInvoicePayment|null $bulkPayment
 * @property-read \App\Models\CompanyBankAccount|null $companyBankAccount
 * @property-read \App\Models\Invoice $invoice
 * @property-read \App\Models\PaymentMethod|null $paymentMethod
 * @property-read \App\Models\User|null $receivedBy
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereBulkInvoicePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereCompanyBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment wherePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment wherePaymentMethodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereProofOfPaymentPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereReceivedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereTransactionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Payment whereUpdatedAt($value)
 */
	class Payment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $callback_id
 * @property int|null $invoice_id
 * @property string $vendor_transaction_id
 * @property string $status
 * @property float $amount
 * @property string|null $payment_type
 * @property array<array-key, mixed>|null $raw_response
 * @property \Illuminate\Support\Carbon $processed_at
 * @property-read \App\Models\Invoice|null $invoice
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereCallbackId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereInvoiceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback wherePaymentType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereProcessedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereRawResponse($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentGatewayCallback whereVendorTransactionId($value)
 */
	class PaymentGatewayCallback extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $payment_method_id
 * @property string $name
 * @property string $type
 * @property string|null $gateway_provider
 * @property string $client_input_config
 * @property string $client_status_default
 * @property string $internal_input_config
 * @property string $internal_status_default
 * @property bool $is_active
 * @property bool $is_available_for_client
 * @property bool $is_available_for_admin
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read string $current_input_config
 * @property-read string $current_status
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereClientInputConfig($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereClientStatusDefault($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereGatewayProvider($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereInternalInputConfig($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereInternalStatusDefault($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereIsAvailableForAdmin($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereIsAvailableForClient($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod wherePaymentMethodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PaymentMethod withoutTrashed()
 */
	class PaymentMethod extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $product_id
 * @property int $supplier_id
 * @property string $product_code
 * @property string $product_name
 * @property int|null $category_id
 * @property int|null $brand_id
 * @property string|null $description
 * @property string|null $image_path
 * @property int $is_active
 * @property int|null $unit_id
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Brand|null $brand
 * @property-read \App\Models\Category|null $category
 * @property-read mixed $average_cost
 * @property-read mixed $purchase_price
 * @property-read mixed $selling_price
 * @property-read mixed $stock_quantity
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\InvoiceItem> $invoiceItems
 * @property-read int|null $invoice_items_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StockOpnameItem> $stockOpnameItems
 * @property-read int|null $stock_opname_items_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductStock> $stocks
 * @property-read int|null $stocks_count
 * @property-read \App\Models\Supplier|null $supplier
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductSupplier> $supplierLinks
 * @property-read int|null $supplier_links_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Supplier> $suppliers
 * @property-read int|null $suppliers_count
 * @property-read \App\Models\Unit|null $unit
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereBrandId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereCategoryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereImagePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereProductCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereProductName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product withoutTrashed()
 */
	class Product extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $product_id
 * @property int $branch_id
 * @property float $stock_quantity
 * @property float|null $purchase_price
 * @property float|null $selling_price
 * @property float $average_cost
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereAverageCost($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock wherePurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereSellingPrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereStockQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductStock whereUpdatedAt($value)
 */
	class ProductStock extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $product_id
 * @property int $supplier_id
 * @property bool $is_primary Supplier utama/default untuk produk ini
 * @property bool $is_taxable Apakah PO dari supplier ini dikenakan PPN
 * @property bool $is_active
 * @property string|null $supplier_product_code Kode SKU produk ini versi supplier
 * @property string|null $supplier_product_name Nama produk versi supplier
 * @property float|null $purchase_price Harga beli standar dari supplier ini
 * @property float|null $minimum_order_qty Minimum Order Quantity
 * @property int|null $lead_time_days Estimasi hari pengiriman
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Product|null $product
 * @property-read \App\Models\Supplier|null $supplier
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereIsPrimary($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereIsTaxable($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereLeadTimeDays($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereMinimumOrderQty($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier wherePurchasePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereSupplierProductCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereSupplierProductName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProductSupplier whereUpdatedAt($value)
 */
	class ProductSupplier extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $po_id
 * @property int|null $branch_id
 * @property string $po_number
 * @property string|null $supplier_invoice_number
 * @property int $supplier_id
 * @property int|null $requester_user_id
 * @property int $user_id_admin
 * @property \Illuminate\Support\Carbon $order_date
 * @property \Illuminate\Support\Carbon|null $due_date
 * @property \Illuminate\Support\Carbon|null $expected_delivery_date
 * @property float $total_amount
 * @property float|null $subtotal
 * @property int|null $tax_id
 * @property bool $apply_disc_fee
 * @property float|null $disc_fee_percent
 * @property float|null $disc_fee_amount
 * @property bool $apply_rounding_discount
 * @property float|null $rounding_discount_amount
 * @property bool $use_custom_dpp_factor
 * @property float|null $custom_dpp_factor
 * @property float|null $taxable_amount
 * @property float|null $dpp
 * @property float|null $ppn
 * @property float|null $grand_total
 * @property float $amount_paid
 * @property float $total_refunded
 * @property float $total_returned
 * @property string $status
 * @property string $payment_status
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderAdditionalCost> $additionalCosts
 * @property-read int|null $additional_costs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderAdjustment> $adjustments
 * @property-read int|null $adjustments_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseReturn> $deductingReturns
 * @property-read int|null $deducting_returns_count
 * @property-read float $available_overpayment
 * @property-read float $real_remaining_balance
 * @property-read float $remaining_balance
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderItem> $items
 * @property-read int|null $items_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderPayment> $payments
 * @property-read int|null $payments_count
 * @property-read \App\Models\User|null $requester
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseReturn> $returns
 * @property-read int|null $returns_count
 * @property-read \App\Models\Supplier|null $supplier
 * @property-read \App\Models\Tax|null $tax
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereAmountPaid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereApplyDiscFee($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereApplyRoundingDiscount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereCustomDppFactor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereDiscFeeAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereDiscFeePercent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereDpp($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereDueDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereExpectedDeliveryDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereGrandTotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereOrderDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder wherePaymentStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder wherePoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder wherePoNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder wherePpn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereRequesterUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereRoundingDiscountAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereSupplierInvoiceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereTaxId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereTaxableAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereTotalRefunded($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereTotalReturned($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereUseCustomDppFactor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrder whereUserIdAdmin($value)
 */
	class PurchaseOrder extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $po_id
 * @property string $description
 * @property float $amount
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\PurchaseOrder $purchaseOrder
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost wherePoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdditionalCost whereUpdatedAt($value)
 */
	class PurchaseOrderAdditionalCost extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $adjustment_id
 * @property int $purchase_order_id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $adjustment_date
 * @property string $type
 * @property float $amount
 * @property bool $is_calculation_adjustment
 * @property string $reason
 * @property array<array-key, mixed>|null $details
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\PurchaseOrder $purchaseOrder
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereAdjustmentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereAdjustmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereDetails($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereIsCalculationAdjustment($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment wherePurchaseOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderAdjustment withoutTrashed()
 */
	class PurchaseOrderAdjustment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $po_id
 * @property int $product_id
 * @property float $quantity
 * @property numeric $quantity_returned
 * @property float $price_per_unit
 * @property float $subtotal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrderItemDiscount> $discounts
 * @property-read int|null $discounts_count
 * @property-read \App\Models\Product|null $product
 * @property-read \App\Models\PurchaseOrder $purchaseOrder
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem wherePoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem wherePricePerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereQuantityReturned($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItem whereUpdatedAt($value)
 */
	class PurchaseOrderItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $purchase_order_item_id
 * @property numeric $percentage
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount wherePercentage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount wherePurchaseOrderItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderItemDiscount whereUpdatedAt($value)
 */
	class PurchaseOrderItemDiscount extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $branch_id
 * @property int $po_id
 * @property int|null $bulk_purchase_payment_id
 * @property int|null $received_by_user_id
 * @property \Illuminate\Support\Carbon $payment_date
 * @property float $amount
 * @property int|null $payment_method_id
 * @property int|null $company_bank_account_id
 * @property string|null $reference_number
 * @property string|null $proof_of_payment_path
 * @property string $status
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \App\Models\BulkPurchasePayment|null $bulkPurchasePayment
 * @property-read \App\Models\CompanyBankAccount|null $companyBankAccount
 * @property-read \App\Models\PaymentMethod|null $paymentMethod
 * @property-read \App\Models\PurchaseOrder $purchaseOrder
 * @property-read \App\Models\User|null $receivedBy
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereBulkPurchasePaymentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereCompanyBankAccountId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment wherePaymentDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment wherePaymentMethodId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment wherePoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereProofOfPaymentPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereReceivedByUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereReferenceNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseOrderPayment whereUpdatedAt($value)
 */
	class PurchaseOrderPayment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $return_id
 * @property string $return_number
 * @property int|null $branch_id
 * @property int $supplier_id
 * @property int $purchase_order_id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon $return_date
 * @property string $return_handling_type
 * @property string|null $notes
 * @property numeric $total_amount
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseReturnItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\PurchaseOrder $purchaseOrder
 * @property-read \App\Models\Supplier|null $supplier
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn wherePurchaseOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereReturnDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereReturnHandlingType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereReturnId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereReturnNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereTotalAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturn whereUserId($value)
 */
	class PurchaseReturn extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $return_id
 * @property int $product_id
 * @property numeric $quantity
 * @property numeric $price_per_unit
 * @property numeric $subtotal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Product|null $product
 * @property-read \App\Models\PurchaseReturn $purchaseReturn
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem wherePricePerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereReturnId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereSubtotal($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PurchaseReturnItem whereUpdatedAt($value)
 */
	class PurchaseReturnItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property string $key
 * @property string|null $value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValue($value)
 */
	class Setting extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $opname_id
 * @property string $opname_number
 * @property \Illuminate\Support\Carbon $opname_date
 * @property string|null $notes
 * @property int $user_id
 * @property int|null $branch_id
 * @property string $status
 * @property float $total_adjustment_value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StockOpnameItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereOpnameDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereOpnameId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereOpnameNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereTotalAdjustmentValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpname whereUserId($value)
 */
	class StockOpname extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $opname_item_id
 * @property int $opname_id
 * @property int $product_id
 * @property float $system_qty
 * @property float $physical_qty
 * @property float $difference
 * @property float $cost_per_unit
 * @property float $adjustment_value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\StockOpname $opname
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereAdjustmentValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereCostPerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereDifference($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereOpnameId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereOpnameItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem wherePhysicalQty($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereSystemQty($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockOpnameItem whereUpdatedAt($value)
 */
	class StockOpnameItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $transfer_id
 * @property string $transfer_number
 * @property int|null $origin_branch_id
 * @property int|null $destination_branch_id
 * @property int $created_by
 * @property int|null $received_by
 * @property \Illuminate\Support\Carbon $transfer_date
 * @property \Illuminate\Support\Carbon|null $received_date
 * @property string $status
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\User|null $creator
 * @property-read \App\Models\Branch|null $destinationBranch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\StockTransferItem> $items
 * @property-read int|null $items_count
 * @property-read \App\Models\Branch|null $originBranch
 * @property-read \App\Models\User|null $receiver
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereDestinationBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereNotes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereOriginBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereReceivedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereReceivedDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereTransferDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereTransferId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereTransferNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransfer whereUpdatedAt($value)
 */
	class StockTransfer extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $item_id
 * @property int $transfer_id
 * @property int $product_id
 * @property float $quantity
 * @property float $cost_per_unit
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Product|null $product
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereCostPerUnit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereItemId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereQuantity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereTransferId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|StockTransferItem whereUpdatedAt($value)
 */
	class StockTransferItem extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $supplier_id
 * @property string $supplier_name
 * @property string|null $supplier_code
 * @property string|null $person_in_charge
 * @property array<array-key, mixed>|null $phone_numbers
 * @property string|null $address
 * @property string|null $npwp
 * @property string|null $bank_name
 * @property string|null $account_number
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\BulkPurchasePayment> $bulkPurchasePayments
 * @property-read int|null $bulk_purchase_payments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $catalogProducts
 * @property-read int|null $catalog_products_count
 * @property-read float $balance
 * @property-read float $pending_balance
 * @property-read mixed $wa_link
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SupplierLedger> $ledgers
 * @property-read int|null $ledgers_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
 * @property-read int|null $products_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrder> $purchaseOrders
 * @property-read int|null $purchase_orders_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereAccountNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereBankName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereNpwp($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier wherePersonInCharge($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier wherePhoneNumbers($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereSupplierCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereSupplierName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Supplier withoutTrashed()
 */
	class Supplier extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $ledger_id
 * @property int $supplier_id
 * @property int|null $purchase_order_id
 * @property string $reference_type
 * @property int $reference_id
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property string $type
 * @property float $amount
 * @property string $status
 * @property string $description
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $reference
 * @property-read \App\Models\Supplier|null $supplier
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereAmount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereLedgerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger wherePurchaseOrderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereReferenceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereReferenceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereSupplierId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereTransactionDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SupplierLedger whereUserId($value)
 */
	class SupplierLedger extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property float $rate
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Invoice> $invoices
 * @property-read int|null $invoices_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereRate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tax withoutTrashed()
 */
	class Tax extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $unit_id
 * @property string $name
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
 * @property-read int|null $products_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit whereUnitId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Unit withoutTrashed()
 */
	class Unit extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $user_id
 * @property int|null $branch_id
 * @property string|null $google_id
 * @property string $username
 * @property string $full_name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $password
 * @property bool $is_approved
 * @property bool $is_locked
 * @property string|null $avatar_path
 * @property string|null $sales_code
 * @property string|null $nik
 * @property string|null $address
 * @property string|null $phone_number
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AuditLog> $activities
 * @property-read int|null $activities_count
 * @property-read \App\Models\Branch|null $branch
 * @property-read mixed $avatar_url
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Invoice> $invoices
 * @property-read int|null $invoices_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\PurchaseOrder> $purchaseOrders
 * @property-read int|null $purchase_orders_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Permission\Models\Permission> $teams
 * @property-read int|null $teams_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User permission($permissions, bool $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User role($roles, ?string $guard = null, bool $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User team($teams, bool $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereAvatarPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereBranchId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereFullName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereGoogleId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereIsApproved($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereIsLocked($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereNik($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePhoneNumber($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereSalesCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUsername($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutPermission($permissions)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutRole($roles, ?string $guard = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutTeam($teams)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutTrashed()
 */
	class User extends \Eloquent implements \Illuminate\Contracts\Auth\MustVerifyEmail {}
}

