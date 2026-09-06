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
        'inventory_source_branch_id' => null,
        'address' => 'Jl. Test No. 1'
    ]);
    $this->destBranch->inventory_source_branch_id = null;
    $this->destBranch->save();

    $unit = \App\Models\Unit::first() ?? \App\Models\Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
    $supplier = \App\Models\Supplier::first() ?? \App\Models\Supplier::create([
        'supplier_name' => 'Supplier Test',
        'supplier_code' => 'SUP-TEST-01'
    ]);
    $this->product = Product::first() ?? Product::create([
        'product_code' => 'PRD-TEST-01',
        'product_name' => 'Produk Test Mutasi',
        'unit_id' => $unit->unit_id,
        'supplier_id' => $supplier->supplier_id,
        'is_active' => true
    ]);
    
    // Ensure origin branch has enough stock
    ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => $this->originBranch->id],
        ['stock_quantity' => 500, 'purchase_price' => 5000, 'selling_price' => 10000, 'average_cost' => 5000]
    );

    // Destination branch has 10 initially
    ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => $this->destBranch->id],
        ['stock_quantity' => 10, 'purchase_price' => 5000, 'selling_price' => 10000, 'average_cost' => 5000]
    );
});

it('creates a draft stock transfer with DRAFT prefix and late numbering upon submission', function () {
    // 1. Create Draft Transfer
    $transferData = [
        'transfer_date' => now()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'notes' => 'Draft SOP Numbering Test',
        'items' => [
            [
                'product_id' => $this->product->product_id,
                'quantity' => 50
            ]
        ]
    ];

    $response = $this->post(route('admin.stock-transfers.store'), $transferData);
    $response->assertSessionHasNoErrors();
    
    $transfer = StockTransfer::where('notes', 'Draft SOP Numbering Test')->first();
    expect($transfer)->not->toBeNull();
    expect($transfer->status)->toBe('draft');
    expect($transfer->transfer_number)->toStartWith('DRAFT-STF-');
    
    // Origin stock should NOT be reduced yet
    $originStock = ProductStock::where('product_id', $this->product->product_id)->where('branch_id', $this->originBranch->id)->first();
    expect((float) $originStock->stock_quantity)->toBe(500.0);

    // 2. Submit for approval
    $submitResponse = $this->post(route('admin.stock-transfers.submit', $transfer->transfer_id));
    $submitResponse->assertSessionHasNoErrors();

    $transfer->refresh();
    expect($transfer->status)->toBe('pending_approval');
    expect($transfer->transfer_number)->not->toStartWith('DRAFT-STF-');
    expect($transfer->transfer_number)->toStartWith('STF/');
});

it('allows reverting and rejecting a pending approval stock transfer back to draft', function () {
    $transfer = StockTransfer::create([
        'transfer_number' => StockTransfer::generateDraftNumber(),
        'transfer_date' => now()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'draft',
        'created_by' => $this->superadmin->user_id,
    ]);

    $transfer->items()->create([
        'product_id' => $this->product->product_id,
        'quantity' => 25,
        'cost_per_unit' => 5000,
    ]);

    // Submit for approval
    $this->post(route('admin.stock-transfers.submit', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('pending_approval');
    expect($transfer->transfer_number)->toStartWith('STF/');

    // Revert to draft (Must reset number back to DRAFT placeholder)
    $this->post(route('admin.stock-transfers.revertDraft', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('draft');
    expect($transfer->transfer_number)->toStartWith('DRAFT-STF-');

    // Re-submit (Must generate official number again)
    $this->post(route('admin.stock-transfers.submit', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('pending_approval');
    expect($transfer->transfer_number)->toStartWith('STF/');

    // Reject (Must reset number back to DRAFT placeholder)
    $this->post(route('admin.stock-transfers.reject', $transfer->transfer_id), [
        'reject_notes' => 'Stok gudang sedang diaudit'
    ]);
    $transfer->refresh();
    expect($transfer->status)->toBe('draft');
    expect($transfer->transfer_number)->toStartWith('DRAFT-STF-');
    expect($transfer->reject_notes)->toBe('Stok gudang sedang diaudit');
});

it('executes full approval, posting/sending, and receiving lifecycle', function () {
    // 1. Create Draft
    $transfer = StockTransfer::create([
        'transfer_number' => StockTransfer::generateDraftNumber(),
        'transfer_date' => now()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'draft',
        'created_by' => $this->superadmin->user_id,
    ]);

    $item = $transfer->items()->create([
        'product_id' => $this->product->product_id,
        'quantity' => 50,
        'cost_per_unit' => 0,
    ]);

    // 2. Submit
    $this->post(route('admin.stock-transfers.submit', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('pending_approval');

    // 3. Approve (with optional approval_notes)
    $this->post(route('admin.stock-transfers.approve', $transfer->transfer_id), [
        'approval_notes' => 'Disetujui untuk pemenuhan cabang'
    ]);
    $transfer->refresh();
    expect($transfer->status)->toBe('approved');
    expect($transfer->approved_by)->toBe($this->superadmin->user_id);
    expect($transfer->approved_at)->not->toBeNull();
    expect($transfer->approval_notes)->toBe('Disetujui untuk pemenuhan cabang');

    // 4. Send (Posting)
    $this->post(route('admin.stock-transfers.send', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('in_transit');

    // Check that origin stock decreased
    $originStock = ProductStock::where('product_id', $this->product->product_id)->where('branch_id', $this->originBranch->id)->first();
    expect((float) $originStock->stock_quantity)->toBe(450.0);

    // 5. Receive at destination
    $receiveData = [
        'items' => [
            [
                'item_id' => $item->item_id,
                'received_quantity' => 50,
                'rejected_quantity' => 0,
                'reject_reason' => null
            ]
        ]
    ];
    $this->post(route('admin.stock-transfers.receive', $transfer->transfer_id), $receiveData);
    $transfer->refresh();
    expect($transfer->status)->toBe('completed');
    expect($transfer->received_by)->toBe($this->superadmin->user_id);

    // Check that destination stock increased
    $destStock = ProductStock::where('product_id', $this->product->product_id)->where('branch_id', $this->destBranch->id)->first();
    expect((float) $destStock->stock_quantity)->toBe(60.0); // 10 initial + 50 received
});

it('handles partial receiving and stock return back to origin branch', function () {
    $transfer = StockTransfer::create([
        'transfer_number' => StockTransfer::generateDraftNumber(),
        'transfer_date' => now()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'draft',
        'created_by' => $this->superadmin->user_id,
    ]);

    $item = $transfer->items()->create([
        'product_id' => $this->product->product_id,
        'quantity' => 50,
        'cost_per_unit' => 0,
    ]);

    $this->post(route('admin.stock-transfers.submit', $transfer->transfer_id));
    $this->post(route('admin.stock-transfers.approve', $transfer->transfer_id));
    $this->post(route('admin.stock-transfers.send', $transfer->transfer_id));

    // Receive partially: 30 received, 20 rejected
    $receiveData = [
        'reject_notes' => '20 unit pecah saat pengiriman',
        'items' => [
            [
                'item_id' => $item->item_id,
                'received_quantity' => 30,
                'rejected_quantity' => 20,
                'reject_reason' => 'Barang pecah/rusak'
            ]
        ]
    ];
    $this->post(route('admin.stock-transfers.receive', $transfer->transfer_id), $receiveData);
    $transfer->refresh();
    expect($transfer->status)->toBe('partially_received');

    $destStock = ProductStock::where('product_id', $this->product->product_id)->where('branch_id', $this->destBranch->id)->first();
    expect((float) $destStock->stock_quantity)->toBe(40.0); // 10 initial + 30 received

    $originStock = ProductStock::where('product_id', $this->product->product_id)->where('branch_id', $this->originBranch->id)->first();
    expect((float) $originStock->stock_quantity)->toBe(450.0); // 500 - 50 sent

    // Process Return back to origin
    $this->post(route('admin.stock-transfers.processReturn', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->returns_processed)->toBeTrue();

    $originStock->refresh();
    expect((float) $originStock->stock_quantity)->toBe(470.0); // 450 + 20 returned
});

it('allows reverting an approved transfer back to draft and resetting its official number', function () {
    $transfer = StockTransfer::create([
        'transfer_number' => StockTransfer::generateDraftNumber(),
        'transfer_date' => now()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'draft',
        'created_by' => $this->superadmin->user_id,
    ]);

    $transfer->items()->create([
        'product_id' => $this->product->product_id,
        'quantity' => 15,
        'cost_per_unit' => 5000,
    ]);

    // 1. Submit
    $this->post(route('admin.stock-transfers.submit', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('pending_approval');
    expect($transfer->transfer_number)->toStartWith('STF/');

    // 2. Approve
    $this->post(route('admin.stock-transfers.approve', $transfer->transfer_id), [
        'approval_notes' => 'Catatan ACC sebelum ditarik'
    ]);
    $transfer->refresh();
    expect($transfer->status)->toBe('approved');
    expect($transfer->approved_by)->toBe($this->superadmin->user_id);
    expect($transfer->approval_notes)->toBe('Catatan ACC sebelum ditarik');

    // 3. Revert approved transfer back to draft
    $this->post(route('admin.stock-transfers.revertDraft', $transfer->transfer_id));
    $transfer->refresh();
    expect($transfer->status)->toBe('draft');
    expect($transfer->transfer_number)->toStartWith('DRAFT-STF-');
    expect($transfer->approved_by)->toBeNull();
    expect($transfer->approved_at)->toBeNull();
    expect($transfer->approval_notes)->toBeNull();
});

it('reorganizes stock transfer sequence seamlessly to eliminate numbering gaps', function () {
    $ym = now()->format('Y/m');
    $hqCode = $this->originBranch->code ?? 'HQ';

    // Create 3 transfers directly with numbers 0001, 0002, 0003
    $t1 = StockTransfer::create([
        'transfer_number' => "STF/{$hqCode}/{$ym}/0001",
        'transfer_date' => now()->startOfMonth()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'approved',
        'created_by' => $this->superadmin->user_id,
    ]);

    $t2 = StockTransfer::create([
        'transfer_number' => "STF/{$hqCode}/{$ym}/0002",
        'transfer_date' => now()->startOfMonth()->addDay()->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'approved',
        'created_by' => $this->superadmin->user_id,
    ]);

    $t3 = StockTransfer::create([
        'transfer_number' => "STF/{$hqCode}/{$ym}/0003",
        'transfer_date' => now()->startOfMonth()->addDays(2)->format('Y-m-d'),
        'origin_branch_id' => $this->originBranch->id,
        'destination_branch_id' => $this->destBranch->id,
        'status' => 'approved',
        'created_by' => $this->superadmin->user_id,
    ]);

    // Cancel / Void t1 (0001) - leaving gap
    $this->delete(route('admin.stock-transfers.cancel', $t1->transfer_id), [
        'cancel_reason' => 'Dibatalkan karena salah gudang'
    ]);

    $t1->refresh();
    expect($t1->status)->toBe('cancelled');
    expect($t1->transfer_number)->toContain('-VOID-');

    // Run Reorganize
    $response = $this->post(route('admin.stock-transfers.reorganize'));
    $response->assertSessionHasNoErrors();

    $t2->refresh();
    $t3->refresh();

    // t2 was 0002 -> now 0001
    expect($t2->transfer_number)->toBe("STF/{$hqCode}/{$ym}/0001");
    // t3 was 0003 -> now 0002
    expect($t3->transfer_number)->toBe("STF/{$hqCode}/{$ym}/0002");
});

