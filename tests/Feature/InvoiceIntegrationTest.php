<?php

use App\Models\Invoice;
use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use App\Models\Tax;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Seed the database to get all Master Data
    $this->seed(DatabaseSeeder::class);

    // Authenticate as Super Admin
    $this->admin = User::first(); 
    $this->actingAs($this->admin);

    $this->client = Client::first();
    $this->client->update(['has_credit_limit' => false]);
    $this->product = Product::first() ?? Product::create([
        'product_code' => 'PRD-TEST-INV-001',
        'product_name' => 'Test Product Invoice',
        'slug' => 'test-product-invoice',
        'supplier_id' => \App\Models\Supplier::first()->supplier_id,
        'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'PCS'])->unit_id,
        'category_id' => \App\Models\Category::firstOrCreate(['slug' => 'test-cat'], ['name' => 'Test Cat', 'is_active' => true])->category_id,
        'is_active' => true,
    ]);
    $this->tax = Tax::first();

    // Give enough stock to the product
    \App\Models\ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => \App\Models\Branch::first()->id],
        ['stock_quantity' => 1000, 'average_cost' => 10000]
    );
});

it('tests the procedural flow of an Invoice', function () {
    // 1. Create Invoice
    $invoiceData = [
        'client_id' => $this->client->client_id,
        'order_date' => now()->format('Y-m-d'),
        'due_date' => now()->addDays(7)->format('Y-m-d'),
        'products' => [
            [
                'product_id' => $this->product->product_id,
                'quantity' => 10,
                'custom_price' => 15000,
                'discounts' => []
            ]
        ],
        'tax_id' => $this->tax->id ?? null,
    ];

    $response = $this->post(route('admin.invoices.store'), $invoiceData);
    $response->assertSessionHasNoErrors();
    
    $invoice = Invoice::latest('invoice_id')->first();
    expect($invoice)->not->toBeNull();
    expect($invoice->status)->toBe('draft');

    // 2. Edit Invoice
    $invoiceData['products'][0]['quantity'] = 20;
    $response = $this->put(route('admin.invoices.update', $invoice), $invoiceData);
    $response->assertSessionHasNoErrors();
    
    $invoice->refresh();
    expect($invoice->subtotal)->toBe(300000.0);

    // 3. Confirm Invoice (Posting)
    $response = $this->post(route('admin.invoices.confirm', $invoice));
    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');
    $invoice->refresh();
    expect($invoice->status)->toBe('unpaid');

    // 4. Payment
    $paymentData = [
        'client_id' => $invoice->client_id,
        'payment_date' => now()->format('Y-m-d'),
        'payment_method_id' => \App\Models\PaymentMethod::where('type', 'direct')->first()->payment_method_id,
        'company_bank_account_id' => \App\Models\CompanyBankAccount::first()->company_bank_account_id,
        'total_amount' => $invoice->total_amount,
        'invoice_ids' => [$invoice->invoice_id]
    ];
    $response = $this->post(route('admin.bulk-invoice-payments.store'), $paymentData);
    $response->assertSessionHasNoErrors();
    $invoice->refresh();
    expect($invoice->status)->toBe('paid');

    // 5. Adjustment (Manual Addition / Tambahan Tagihan)
    $adjustData = [
        'invoice_id' => $invoice->invoice_id,
        'adjustment_date' => now()->format('Y-m-d'),
        'type' => 'debit_note', // Debit note on AR means addition
        'currency_code' => $invoice->currency_code ?? 'IDR',
        'exchange_rate' => $invoice->exchange_rate ?? 1.0,
        'amount' => 50000,
        'reason' => 'Test Adjustment'
    ];
    $response = $this->post(route('admin.invoice-adjustments.store.manual'), $adjustData);
    $response->assertSessionHasNoErrors();
    
    $invoice->refresh();
    // A fully paid invoice gets a debit note (addition), its status becomes partially_paid
    expect($invoice->status)->toBe('partially_paid');
});

it('tests non-linear flow (Confirm -> Pay -> Adjust -> Cancel Adjust)', function () {
    // 1. Create Invoice
    $invoiceData = [
        'client_id' => $this->client->client_id,
        'order_date' => now()->format('Y-m-d'),
        'due_date' => now()->addDays(7)->format('Y-m-d'),
        'products' => [['product_id' => $this->product->product_id, 'quantity' => 10, 'custom_price' => 15000]]
    ];
    $this->post(route('admin.invoices.store'), $invoiceData)->assertSessionHasNoErrors();
    $invoice = Invoice::latest('invoice_id')->first();
    
    // 2. Confirm
    $response = $this->post(route('admin.invoices.confirm', $invoice));
    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');
    $invoice->refresh();

    // 3. Pay
    $paymentData = [
        'client_id' => $invoice->client_id,
        'payment_date' => now()->format('Y-m-d'),
        'payment_method_id' => \App\Models\PaymentMethod::where('type', 'direct')->first()->payment_method_id,
        'company_bank_account_id' => \App\Models\CompanyBankAccount::first()->company_bank_account_id,
        'total_amount' => $invoice->total_amount,
        'invoice_ids' => [$invoice->invoice_id]
    ];
    $this->post(route('admin.bulk-invoice-payments.store'), $paymentData)->assertSessionHasNoErrors();
    $invoice->refresh();
    expect($invoice->status)->toBe('paid');

    // 4. Adjust (Addition)
    $adjustData = [
        'invoice_id' => $invoice->invoice_id,
        'adjustment_date' => now()->format('Y-m-d'),
        'type' => 'debit_note',
        'currency_code' => $invoice->currency_code ?? 'IDR',
        'exchange_rate' => $invoice->exchange_rate ?? 1.0,
        'amount' => 50000,
        'reason' => 'Wrong adjustment'
    ];
    $this->post(route('admin.invoice-adjustments.store.manual'), $adjustData)->assertSessionHasNoErrors();
    
    $invoice->refresh();
    expect($invoice->real_remaining_balance)->toBe(50000.0);
    expect($invoice->status)->toBe('partially_paid');

    // 5. Cancel Adjustment
    $adjustment = $invoice->adjustments()->first();
    $this->delete(route('admin.invoice-adjustments.destroy', $adjustment))->assertSessionHasNoErrors();
    
    $invoice->refresh();
    expect($invoice->real_remaining_balance)->toBe(0.0);
    expect($invoice->status)->toBe('paid');
});

it('tests cancel scenarios requested by user', function () {
    // 1. Create Invoice -> Draft -> Batal (Skenario 3)
    $invoiceData1 = [
        'client_id' => $this->client->client_id,
        'order_date' => now()->format('Y-m-d'),
        'due_date' => now()->addDays(7)->format('Y-m-d'),
        'products' => [['product_id' => $this->product->product_id, 'quantity' => 1, 'custom_price' => 1000]]
    ];
    $this->post(route('admin.invoices.store'), $invoiceData1)->assertSessionHasNoErrors();
    $inv1 = Invoice::latest('invoice_id')->first();
    expect($inv1->status)->toBe('draft');
    
    $this->delete(route('admin.invoices.destroy', $inv1), ['cancel_reason' => 'Batal saat draft'])->assertSessionHasNoErrors();
    $inv1->refresh();
    expect($inv1->status)->toBe('cancelled');

    // 2. Create Invoice -> Draft -> Ajukan Persetujuan -> Batal (Skenario 4)
    $this->post(route('admin.invoices.store'), $invoiceData1)->assertSessionHasNoErrors();
    $inv2 = Invoice::latest('invoice_id')->first();
    $this->post(route('admin.invoices.request-approval', $inv2))->assertSessionHasNoErrors();
    $inv2->refresh();
    expect($inv2->status)->toBe('pending_approval');
    
    $this->delete(route('admin.invoices.destroy', $inv2), ['cancel_reason' => 'Batal saat pending'])->assertSessionHasNoErrors();
    $inv2->refresh();
    expect($inv2->status)->toBe('cancelled');

    // 3. Create Invoice -> Draft -> Ajukan Persetujuan -> Posting -> Batal (Skenario 2)
    $this->post(route('admin.invoices.store'), $invoiceData1)->assertSessionHasNoErrors();
    $inv3 = Invoice::latest('invoice_id')->first();
    $this->post(route('admin.invoices.request-approval', $inv3))->assertSessionHasNoErrors();
    $this->post(route('admin.invoices.confirm', $inv3))->assertSessionHasNoErrors();
    $inv3->refresh();
    expect($inv3->status)->toBe('unpaid');
    
    $this->delete(route('admin.invoices.destroy', $inv3), ['cancel_reason' => 'Batal setelah posting'])->assertSessionHasNoErrors();
    $inv3->refresh();
    expect($inv3->status)->toBe('cancelled');

    // 4. Create Invoice -> Posting -> Bayar Lunas -> Batal (Skenario 5 - Should Fail)
    $this->post(route('admin.invoices.store'), $invoiceData1)->assertSessionHasNoErrors();
    $inv4 = Invoice::latest('invoice_id')->first();
    $this->post(route('admin.invoices.confirm', $inv4))->assertSessionHasNoErrors();
    
    $paymentData = [
        'client_id' => $inv4->client_id,
        'payment_date' => now()->format('Y-m-d'),
        'payment_method_id' => \App\Models\PaymentMethod::where('type', 'direct')->first()->payment_method_id,
        'company_bank_account_id' => \App\Models\CompanyBankAccount::first()->company_bank_account_id,
        'total_amount' => $inv4->total_amount,
        'invoice_ids' => [$inv4->invoice_id]
    ];
    $this->post(route('admin.bulk-invoice-payments.store'), $paymentData)->assertSessionHasNoErrors();
    $inv4->refresh();
    expect($inv4->status)->toBe('paid');
    
    // Attempt to cancel
    $response = $this->delete(route('admin.invoices.destroy', $inv4), ['cancel_reason' => 'Mencoba membatalkan invoice lunas']);
    // Session should have error
    $response->assertSessionHas('error', 'Gagal: Invoice ini memiliki pembayaran yang tercatat. Silakan hapus/batalkan pembayaran terkait terlebih dahulu.');
    $inv4->refresh();
    expect($inv4->status)->toBe('paid'); // status should not change
});
