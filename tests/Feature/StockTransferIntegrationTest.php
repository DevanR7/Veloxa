<?php

use App\Models\User;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockTransfer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    $this->originBranch = Branch::where('is_hq', true)->first();
    $this->destBranch = Branch::where('is_hq', false)->first() ?? Branch::create([
        'name' => 'Cabang Test',
        'code' => 'TEST',
        'is_hq' => false,
        'address' => 'Jl. Test No. 1'
    ]);

    $this->product = Product::first();
    
    // Ensure origin branch has enough stock
    ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => $this->originBranch->id],
        ['stock_quantity' => 500, 'purchase_price' => 5000, 'selling_price' => 10000, 'average_cost' => 5000]
    );

    // Destination branch might have 0 initially
    ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => $this->destBranch->id],
        ['stock_quantity' => 10, 'purchase_price' => 5000, 'selling_price' => 10000, 'average_cost' => 5000]
    );
});

it('tests the procedural flow of Stock Transfer (Draft -> Cancel)', function () {
    // 1. Create Draft Transfer
    $transferData = [
        'transfer_date' => now()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'notes' => 'Test Stock Transfer Integration',
        'items' => [
            [
                'product_id' => $this->product->product_id,
                'quantity' => 50
            ]
        ]
    ];

    $response = $this->post(route('admin.stock-transfers.store'), $transferData);
    $response->assertSessionHasNoErrors();
    
    $transfer = StockTransfer::where('notes', 'Test Stock Transfer Integration')->first();
    expect($transfer)->not->toBeNull();
    expect($transfer->status)->toBe('draft');
    
    // At draft, stock should NOT be reduced yet.
    $originStock = ProductStock::where('product_id', $this->product->product_id)->where('branch_id', $this->originBranch->id)->first();
    expect($originStock->stock_quantity)->toBe(500.0);

    // 2. Cancel Draft Transfer
    $response = $this->delete(route('admin.stock-transfers.cancel', $transfer->transfer_id), [
        'cancel_reason' => 'Salah input bos'
    ]);
    $response->assertSessionHasNoErrors();

    $transfer->refresh();
    expect($transfer->status)->toBe('cancelled');
});
