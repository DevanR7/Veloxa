<?php

use App\Models\Invoice;
use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use App\Models\Tax;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Seed the database to get all Master Data
    $this->seed(DatabaseSeeder::class);

    // Authenticate as Super Admin
    $this->admin = User::first(); 
    $this->actingAs($this->admin);

    $this->client = Client::first();
    $this->client->update(['has_credit_limit' => false]);
    $this->product = Product::first();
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
