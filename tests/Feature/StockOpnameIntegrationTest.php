<?php

use App\Models\User;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockOpname;
use App\Models\GeneralLedger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    $this->product = Product::first();
    
    // Create baseline stock
    $this->stockRecord = ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => $this->superadmin->branch_id ?? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null)],
        ['stock_quantity' => 100, 'purchase_price' => 5000, 'selling_price' => 10000, 'average_cost' => 5000]
    );
});

it('tests the procedural flow of Stock Opname (Adjustment Up and Down)', function () {
    // 1. Create Stock Opname
    $opnameData = [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Test Stock Opname Integration',
        'products' => [
            [
                'product_id' => $this->product->product_id,
                'physical_qty' => 120 // +20 qty (Adjustment up)
            ]
        ]
    ];

    $response = $this->post(route('admin.stock-opnames.store'), $opnameData);
    if (isset($response->exception)) {
        dd('FATAL ERROR:', $response->exception->getMessage(), $response->exception->getTraceAsString());
    }
    if ($response->getSession()->has('error')) {
        dd('CONTROLLER ERROR:', $response->getSession()->get('error'));
    }
    $response->assertSessionHasNoErrors();
    
    $opname = StockOpname::where('notes', 'Test Stock Opname Integration')->first();
    expect($opname)->not->toBeNull();
    expect($opname->status)->toBe('completed');
    expect($opname->total_adjustment_value)->toBe(100000.0); // 20 * 5000

    $this->stockRecord->refresh();
    expect($this->stockRecord->stock_quantity)->toBe(120.0);

    $glCount = GeneralLedger::where('reference_type', StockOpname::class)
        ->where('reference_id', $opname->opname_id)
        ->count();
    expect($glCount)->toBe(2); // Inventory Debit, Adjustment Credit

    // 2. Destroy / Cancel Stock Opname
    $response = $this->delete(route('admin.stock-opnames.destroy', $opname), [
        'cancel_reason' => 'Batal opname bos'
    ]);
    if (isset($response->exception)) {
        dd('FATAL ERROR DESTROY:', $response->exception->getMessage(), $response->exception->getTraceAsString());
    }
    if ($response->getSession()->has('error')) {
        dd('CONTROLLER ERROR DESTROY:', $response->getSession()->get('error'));
    }
    $response->assertSessionHasNoErrors();

    $opname->refresh();
    expect($opname->status)->toBe('cancelled');

    $this->stockRecord->refresh();
    expect($this->stockRecord->stock_quantity)->toBe(100.0); // Back to baseline

    // Reversal journal check
    $reversalCount = GeneralLedger::where('reference_type', StockOpname::class)
        ->where('reference_id', $opname->opname_id)
        ->where('description', 'like', '%Reversal%')
        ->count();
    expect($reversalCount)->toBe(2);
});
