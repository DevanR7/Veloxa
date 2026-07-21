<?php

use App\Models\User;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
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

it('tests the procedural flow of Stock Opname (3-step: Draft -> Submit Approval -> Approve -> Complete)', function () {
    // 1. Create Stock Opname Draft
    $opnameData = [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Test Stock Opname Integration 3-Step',
        'category_id' => null,
        'brand_id' => null
    ];

    $response = $this->post(route('admin.stock-opnames.store'), $opnameData);
    $response->assertSessionHasNoErrors();
    
    $opname = StockOpname::where('notes', 'Test Stock Opname Integration 3-Step')->first();
    expect($opname)->not->toBeNull();
    expect($opname->status)->toBe('draft');

    $item = StockOpnameItem::where('opname_id', $opname->opname_id)->where('product_id', $this->product->product_id)->first();
    expect($item)->not->toBeNull();
    expect((float)$item->system_qty)->toBe(100.0);

    // 2. Submit for Approval (Staf Gudang)
    $submitData = [
        'action' => 'submit_approval',
        'items' => [
            [
                'opname_item_id' => $item->opname_item_id,
                'physical_qty' => 120 // +20 qty (Adjustment up)
            ]
        ]
    ];

    $response = $this->put(route('admin.stock-opnames.update', $opname->opname_id), $submitData);
    $response->assertSessionHasNoErrors();

    $opname->refresh();
    expect($opname->status)->toBe('pending_approval');
    
    // Stock should NOT be changed yet!
    $this->stockRecord->refresh();
    expect((float)$this->stockRecord->stock_quantity)->toBe(100.0);

    // 3. Manager Approve
    $response = $this->post(route('admin.stock-opnames.approve', $opname->opname_id));
    $response->assertSessionHasNoErrors();

    $opname->refresh();
    expect($opname->status)->toBe('completed');
    expect((float)$opname->total_adjustment_value)->toBe(100000.0); // 20 * 5000

    $this->stockRecord->refresh();
    expect((float)$this->stockRecord->stock_quantity)->toBe(120.0); // Now updated!

    $glCount = GeneralLedger::where('reference_type', StockOpname::class)
        ->where('reference_id', $opname->opname_id)
        ->count();
    expect($glCount)->toBe(2);

    // 4. Destroy / Cancel Stock Opname
    $response = $this->delete(route('admin.stock-opnames.destroy', $opname), [
        'cancel_reason' => 'Batal opname bos'
    ]);
    $response->assertSessionHasNoErrors();

    $opname->refresh();
    expect($opname->status)->toBe('cancelled');

    $this->stockRecord->refresh();
    expect((float)$this->stockRecord->stock_quantity)->toBe(100.0);
});
