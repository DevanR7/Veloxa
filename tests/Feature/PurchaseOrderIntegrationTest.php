<?php

use App\Models\PurchaseOrder;
use App\Models\Supplier;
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
    $this->admin = User::first(); // Assuming first user is superadmin
    $this->actingAs($this->admin);

    $this->supplier = Supplier::first();
    $this->product = Product::first() ?? Product::create([
        'product_code' => 'PRD-TEST-PO-001',
        'product_name' => 'Test Product PO',
        'slug' => 'test-product-po',
        'supplier_id' => $this->supplier->supplier_id,
        'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'PCS'])->unit_id,
        'category_id' => \App\Models\Category::firstOrCreate(['slug' => 'test-cat'], ['name' => 'Test Cat', 'is_active' => true])->category_id,
        'is_active' => true,
    ]);
    $this->tax = Tax::first();
});

it('tests the procedural flow of a Purchase Order', function () {
    // 1. Create Purchase Order
    $poData = [
        'supplier_id' => $this->supplier->supplier_id,
        'order_date' => now()->format('Y-m-d'),
        'due_date' => now()->addDays(7)->format('Y-m-d'),
        'products' => [
            [
                'product_id' => $this->product->product_id,
                'quantity' => 10,
                'price_per_unit' => 10000,
                'discounts' => []
            ]
        ],
        'tax_id' => $this->tax->id ?? null,
    ];

    $response = $this->post(route('admin.purchase-orders.store'), $poData);
    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $po = PurchaseOrder::latest('po_id')->first();
    expect($po)->not->toBeNull();
    expect($po->status)->toBe('draft');

    // 2. Edit Purchase Order
    $poData['products'][0]['quantity'] = 20;
    $response = $this->put(route('admin.purchase-orders.update', $po), $poData);
    $response->assertSessionHasNoErrors();
    
    $po->refresh();
    expect($po->subtotal)->toBe(200000.0);

    // 3. Mark as Ordered
    $response = $this->patch(route('admin.purchase-orders.mark-ordered', $po));
    $response->assertSessionHasNoErrors();
    $po->refresh();
    expect($po->status)->toBe('ordered');

    // 4. Receive Purchase Order
    $response = $this->post(route('admin.purchase-orders.receive', $po));
    $response->assertSessionHasNoErrors();
    $po->refresh();
    expect($po->status)->toBe('completed');
    expect($po->payment_status)->toBe('unpaid');

    // 5. Payment
    $paymentData = [
        'supplier_id' => $po->supplier_id,
        'payment_date' => now()->format('Y-m-d'),
        'payment_method_id' => \App\Models\PaymentMethod::where('type', 'direct')->first()->payment_method_id,
        'company_bank_account_id' => \App\Models\CompanyBankAccount::first()->company_bank_account_id,
        'total_amount' => $po->grand_total,
        'po_ids' => [$po->po_id]
    ];
    $response = $this->post(route('admin.bulk-purchase-payments.store'), $paymentData);
    $response->assertSessionHasNoErrors();
    $po->refresh();
    expect($po->payment_status)->toBe('paid');

    // 6. Adjustment
    $adjustData = [
        'purchase_order_id' => $po->po_id,
        'adjustment_date' => now()->format('Y-m-d'),
        'type' => 'debit_note', // this is addition/tambahan hutang
        'currency_code' => $po->currency_code ?? 'IDR',
        'exchange_rate' => $po->exchange_rate ?? 1.0,
        'amount' => 50000,
        'reason' => 'Test Adjustment'
    ];
    $response = $this->post(route('admin.purchase-order-adjustments.store.manual'), $adjustData);
    $response->assertSessionHasNoErrors();
    $po->refresh();
    expect($po->payment_status)->toBe('partially_paid');
});

it('tests non-linear flow (Receive -> Pay -> Adjust -> Cancel Adjust)', function () {
    // 1. Create Purchase Order
    $poData = [
        'supplier_id' => $this->supplier->supplier_id,
        'order_date' => now()->format('Y-m-d'),
        'products' => [['product_id' => $this->product->product_id, 'quantity' => 10, 'price_per_unit' => 10000]]
    ];
    $this->post(route('admin.purchase-orders.store'), $poData);
    $po = PurchaseOrder::latest('po_id')->first();
    
    // Mark ordered and receive
    $this->patch(route('admin.purchase-orders.mark-ordered', $po));
    $this->post(route('admin.purchase-orders.receive', $po));
    $po->refresh();

    // Pay PO
    $paymentData = [
        'supplier_id' => $po->supplier_id,
        'payment_date' => now()->format('Y-m-d'),
        'payment_method_id' => \App\Models\PaymentMethod::where('type', 'direct')->first()->payment_method_id,
        'company_bank_account_id' => \App\Models\CompanyBankAccount::first()->company_bank_account_id,
        'total_amount' => $po->grand_total,
        'po_ids' => [$po->po_id]
    ];
    $this->post(route('admin.bulk-purchase-payments.store'), $paymentData)->assertSessionHasNoErrors();
    $po->refresh();
    expect($po->payment_status)->toBe('paid');

    // Adjust PO (Addition)
    $adjustData = [
        'purchase_order_id' => $po->po_id,
        'adjustment_date' => now()->format('Y-m-d'),
        'type' => 'debit_note',
        'currency_code' => $po->currency_code ?? 'IDR',
        'exchange_rate' => $po->exchange_rate ?? 1.0,
        'amount' => 50000,
        'reason' => 'Wrong adjustment'
    ];
    $this->post(route('admin.purchase-order-adjustments.store.manual'), $adjustData)->assertSessionHasNoErrors();
    $po->refresh();
    expect($po->real_remaining_balance)->toBe(50000.0);
    expect($po->payment_status)->toBe('partially_paid');

    // Cancel Adjustment
    $adjustment = $po->adjustments()->first();
    $response = $this->delete(route('admin.purchase-order-adjustments.destroy', $adjustment));
    $response->assertSessionHasNoErrors();
    
    $po->refresh();
    expect($po->grand_total)->toBe(100000.0);
    expect($po->payment_status)->toBe('paid');
});
