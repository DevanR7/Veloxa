<?php

use App\Models\User;
use App\Models\Branch;
use App\Models\Unit;
use App\Models\Supplier;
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

    $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
    $supplier = Supplier::first() ?? Supplier::create([
        'supplier_name' => 'Supplier Utama',
        'supplier_code' => 'SUP-001'
    ]);

    $this->product = Product::first() ?? Product::create([
        'product_code' => 'PRD-TEST-001',
        'product_name' => 'Produk Test Opname',
        'unit_id' => $unit->unit_id,
        'supplier_id' => $supplier->supplier_id,
        'purchase_price' => 5000,
        'selling_price' => 10000,
        'is_active' => true
    ]);
    
    $branchId = $this->superadmin->branch_id ?? (Branch::where('is_hq', true)->first()->id ?? null);

    // Create baseline stock
    $this->stockRecord = ProductStock::updateOrCreate(
        ['product_id' => $this->product->product_id, 'branch_id' => $branchId],
        ['stock_quantity' => 100, 'purchase_price' => 5000, 'selling_price' => 10000, 'average_cost' => 5000]
    );
});

it('tests the procedural flow of Stock Opname with Late Numbering and Gap Filling', function () {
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
    // SOP Late Numbering Check: Number must be placeholder DRAFT-SOP-
    expect($opname->opname_number)->toStartWith('DRAFT-SOP-');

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
    // SOP Late Numbering Check: Official Number must now be locked & generated (SOP/...)
    expect($opname->opname_number)->toStartWith('SOP/');
    expect($opname->opname_number)->not->toStartWith('DRAFT-');
    $firstOfficialNumber = $opname->opname_number;
    
    // Stock should NOT be changed yet!
    $this->stockRecord->refresh();
    expect((float)$this->stockRecord->stock_quantity)->toBe(100.0);

    // 3. Manager Approve
    $response = $this->post(route('admin.stock-opnames.approve', $opname->opname_id));
    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('admin.stock-opnames.show', $opname->opname_id));

    $opname->refresh();
    expect($opname->status)->toBe('completed');
    expect($opname->opname_number)->toBe($firstOfficialNumber);
    expect((float)$opname->total_adjustment_value)->toBe(100000.0); // 20 * 5000

    $this->stockRecord->refresh();
    expect((float)$this->stockRecord->stock_quantity)->toBe(120.0); // Now updated!

    $glCount = GeneralLedger::where('reference_type', StockOpname::class)
        ->where('reference_id', $opname->opname_id)
        ->count();
    expect($glCount)->toBe(2);

    // 4. Destroy / Cancel Stock Opname
    $response = $this->delete(route('admin.stock-opnames.destroy', $opname), [
        'cancel_reason' => 'Batal opname test'
    ]);
    $response->assertSessionHasNoErrors();

    $opname->refresh();
    expect($opname->status)->toBe('cancelled');
    expect($opname->opname_number)->toContain('-VOID-');

    $this->stockRecord->refresh();
    expect((float)$this->stockRecord->stock_quantity)->toBe(100.0);

    // 5. Gap Filling Check: Create new Opname and submit approval -> it must reclaim sequence 0001
    $response2 = $this->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'New Opname to test Gap Filling',
    ]);
    $response2->assertSessionHasNoErrors();
    $opname2 = StockOpname::where('notes', 'New Opname to test Gap Filling')->first();
    expect($opname2->opname_number)->toStartWith('DRAFT-SOP-');

    $item2 = StockOpnameItem::where('opname_id', $opname2->opname_id)->first();
    $this->put(route('admin.stock-opnames.update', $opname2->opname_id), [
        'action' => 'submit_approval',
        'items' => [
            [
                'opname_item_id' => $item2->opname_item_id,
                'physical_qty' => 100
            ]
        ]
    ]);
    $opname2->refresh();
    // It should fill the gap and get the original official number ($firstOfficialNumber)
    expect($opname2->opname_number)->toBe($firstOfficialNumber);
});

it('tests direct complete action on stock opname generate official number', function () {
    $response = $this->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Test Direct Complete',
    ]);
    $response->assertSessionHasNoErrors();
    $opname = StockOpname::where('notes', 'Test Direct Complete')->first();
    expect($opname->opname_number)->toStartWith('DRAFT-SOP-');

    $item = StockOpnameItem::where('opname_id', $opname->opname_id)->first();
    $response = $this->put(route('admin.stock-opnames.update', $opname->opname_id), [
        'action' => 'complete',
        'items' => [
            [
                'opname_item_id' => $item->opname_item_id,
                'physical_qty' => 105
            ]
        ]
    ]);
    $response->assertSessionHasNoErrors();

    $opname->refresh();
    expect($opname->status)->toBe('completed');
    expect($opname->opname_number)->toStartWith('SOP/');
    expect($opname->opname_number)->not->toStartWith('DRAFT-');
});

it('tests revert to draft and reorganize gap sequence endpoint', function () {
    // Create and submit
    $this->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Test Revert and Reorganize',
    ]);
    $opname = StockOpname::where('notes', 'Test Revert and Reorganize')->first();
    $item = StockOpnameItem::where('opname_id', $opname->opname_id)->first();

    $this->put(route('admin.stock-opnames.update', $opname->opname_id), [
        'action' => 'submit_approval',
        'items' => [['opname_item_id' => $item->opname_item_id, 'physical_qty' => 110]]
    ]);
    $opname->refresh();
    expect($opname->status)->toBe('pending_approval');
    expect($opname->opname_number)->toStartWith('SOP/');

    // Revert to draft
    $response = $this->post(route('admin.stock-opnames.revert', $opname->opname_id));
    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('admin.stock-opnames.show', $opname->opname_id));
    $opname->refresh();
    expect($opname->status)->toBe('draft');
    expect($opname->opname_number)->toStartWith('DRAFT-SOP-');

    // Approve two opnames
    $this->put(route('admin.stock-opnames.update', $opname->opname_id), [
        'action' => 'submit_approval',
        'items' => [['opname_item_id' => $item->opname_item_id, 'physical_qty' => 110]]
    ]);
    $this->post(route('admin.stock-opnames.approve', $opname->opname_id));

    // Create 2nd opname
    $this->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Second Opname for Reorganize',
    ]);
    $opname2 = StockOpname::where('notes', 'Second Opname for Reorganize')->first();
    $item2 = StockOpnameItem::where('opname_id', $opname2->opname_id)->first();
    $this->put(route('admin.stock-opnames.update', $opname2->opname_id), [
        'action' => 'submit_approval',
        'items' => [['opname_item_id' => $item2->opname_item_id, 'physical_qty' => 100]]
    ]);
    $this->post(route('admin.stock-opnames.approve', $opname2->opname_id));

    // Test Reorganize Endpoint
    $response = $this->post(route('admin.stock-opnames.reorganize'));
    $response->assertSessionHasNoErrors();
    $response->assertRedirect();
    
    $opname->refresh();
    $opname2->refresh();
    expect($opname->opname_number)->toContain('/0001');
    expect($opname2->opname_number)->toContain('/0002');
});

it('tests granular permissions on stock opname', function () {
    $branch = Branch::first() ?? Branch::create(['name' => 'Cabang Test', 'code' => 'TEST', 'is_hq' => false]);

    // Create a staff user with only view and create permissions
    $staff = User::factory()->create(['branch_id' => $branch->id]);
    $staff->givePermissionTo(['view-stock-opnames', 'create-stock-opnames', 'edit-stock-opnames', 'submit-stock-opnames']);

    $this->actingAs($staff);

    // Staff can create draft
    $response = $this->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Staff Draft',
    ]);
    $response->assertSessionHasNoErrors();
    $opname = StockOpname::where('notes', 'Staff Draft')->first();
    $item = StockOpnameItem::where('opname_id', $opname->opname_id)->first();

    // Staff can submit for approval
    $this->put(route('admin.stock-opnames.update', $opname->opname_id), [
        'action' => 'submit_approval',
        'items' => [['opname_item_id' => $item->opname_item_id, 'physical_qty' => 100]]
    ]);
    $opname->refresh();
    expect($opname->status)->toBe('pending_approval');

    // Staff cannot approve (Forbidden 403)
    $response = $this->post(route('admin.stock-opnames.approve', $opname->opname_id));
    $response->assertForbidden();

    // Staff cannot reorganize (Forbidden 403)
    $response = $this->post(route('admin.stock-opnames.reorganize'));
    $response->assertForbidden();

    // Grant approve permission to a manager user
    $manager = User::factory()->create(['branch_id' => $branch->id]);
    $manager->givePermissionTo(['view-stock-opnames', 'approve-stock-opnames', 'reject-stock-opnames', 'cancel-stock-opnames', 'reorganize-stock-opnames']);

    $this->actingAs($manager);

    // Manager can approve
    $response = $this->post(route('admin.stock-opnames.approve', $opname->opname_id));
    $response->assertSessionHasNoErrors();
    $opname->refresh();
    expect($opname->status)->toBe('completed');

    // Manager can reorganize
    $response = $this->post(route('admin.stock-opnames.reorganize'));
    $response->assertSessionHasNoErrors();
});

it('tests rejecting pending opname redirects to show page and updates status to draft with reason', function () {
    $branch = Branch::first() ?? Branch::create(['name' => 'Cabang Test', 'code' => 'TEST', 'is_hq' => false]);
    $user = User::factory()->create(['branch_id' => $branch->id]);
    $user->givePermissionTo(['view-stock-opnames', 'create-stock-opnames', 'edit-stock-opnames', 'submit-stock-opnames', 'reject-stock-opnames']);
    $this->actingAs($user);

    // Create & Submit
    $this->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->format('Y-m-d'),
        'notes' => 'Draft for Rejection Test',
    ]);
    $opname = StockOpname::where('notes', 'Draft for Rejection Test')->first();
    $item = StockOpnameItem::where('opname_id', $opname->opname_id)->first();
    
    $this->put(route('admin.stock-opnames.update', $opname->opname_id), [
        'action' => 'submit_approval',
        'items' => [['opname_item_id' => $item->opname_item_id, 'physical_qty' => 100]]
    ]);
    $opname->refresh();
    expect($opname->status)->toBe('pending_approval');

    // Reject with reason
    $response = $this->post(route('admin.stock-opnames.reject', $opname->opname_id), [
        'reject_reason' => 'Perlu hitung ulang rak A2'
    ]);
    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('admin.stock-opnames.show', $opname->opname_id));

    $opname->refresh();
    expect($opname->status)->toBe('draft');
    expect($opname->notes)->toContain('[CATATAN PENOLAKAN]: Perlu hitung ulang rak A2');
});

it('tests printing physical count worksheet generates valid tcpdf response', function () {
    $branch = Branch::first() ?? Branch::create(['name' => 'Cabang Test', 'code' => 'TEST', 'is_hq' => false]);
    $admin = User::first() ?? User::factory()->create(['branch_id' => $branch->id]);
    $this->actingAs($admin);

    $response = $this->get(route('admin.stock-opnames.worksheet', [
        'branch_id' => $branch->id
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('tests printing physical count worksheet with batch pagination', function () {
    $branch = Branch::first() ?? Branch::create(['name' => 'Cabang Test', 'code' => 'TEST', 'is_hq' => false]);
    $admin = User::first() ?? User::factory()->create(['branch_id' => $branch->id]);
    $this->actingAs($admin);

    $response = $this->get(route('admin.stock-opnames.worksheet', [
        'branch_id' => $branch->id,
        'limit' => 500,
        'offset' => 0
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('tests downloading physical count worksheet as attachment', function () {
    $branch = Branch::first() ?? Branch::create(['name' => 'Cabang Test', 'code' => 'TEST', 'is_hq' => false]);
    $admin = User::first() ?? User::factory()->create(['branch_id' => $branch->id]);
    $this->actingAs($admin);

    $response = $this->get(route('admin.stock-opnames.worksheet', [
        'branch_id' => $branch->id,
        'action' => 'D'
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toContain('attachment');
    expect($response->getContent())->toStartWith('%PDF');
});
