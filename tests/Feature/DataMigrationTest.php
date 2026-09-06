<?php

use App\Models\User;
use App\Models\Product;
use App\Models\Client;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TemplateProductExport;
use App\Exports\TemplateClientExport;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::first();
    $this->actingAs($this->user);
});

it('renders the data migration page', function () {
    $response = $this->get(route('admin.migration.index'));
    $response->assertStatus(200);
});

it('downloads product and client templates', function () {
    Excel::fake();

    $this->get(route('admin.migration.template', 'products'))->assertStatus(200);
    Excel::assertDownloaded('template_products.xlsx', function(TemplateProductExport $export) {
        return true;
    });

    $this->get(route('admin.migration.template', 'clients'))->assertStatus(200);
    Excel::assertDownloaded('template_clients.xlsx', function(TemplateClientExport $export) {
        return true;
    });
});

it('processes chunked product import via cache buffering', function () {
    $tempId = 'mig_test_product_123';
    
    // Simulate buffered rows in cache
    Cache::put("migration_{$tempId}", [
        'type' => 'products',
        'rows' => [
            [
                'product_code' => 'PRD-TEST-001',
                'product_name' => 'Produk Tes Migrasi 1',
                'purchase_price' => 10000,
                'selling_price' => 15000,
                'stock_quantity' => 50,
                'unit_id' => 'PCS',
                'category_id' => 'Elektronik',
                'brand_id' => 'Veloxa',
                'is_active' => 'yes',
            ],
            [
                'product_code' => 'PRD-TEST-002',
                'product_name' => 'Produk Tes Migrasi 2',
                'purchase_price' => 20000,
                'selling_price' => 30000,
                'stock_quantity' => 25,
                'unit_id' => 'BOX',
                'category_id' => 'Aksesoris',
                'brand_id' => 'Veloxa',
                'is_active' => 'yes',
            ]
        ],
        'filename' => 'test_products.xlsx',
        'created_at' => now()->toIso8601String(),
    ], 3600);

    $response = $this->post(route('admin.migration.process-chunk'), [
        'temp_id' => $tempId,
        'chunk_index' => 0,
        'chunk_size' => 50,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 'success',
        'is_finished' => true,
        'stats' => [
            'inserted' => 2,
            'updated' => 0,
            'failed' => 0,
        ]
    ]);

    expect(Product::where('product_code', 'PRD-TEST-001')->exists())->toBeTrue();
    expect(Product::where('product_code', 'PRD-TEST-002')->exists())->toBeTrue();
});

it('processes chunked client import via cache buffering', function () {
    $tempId = 'mig_test_client_456';
    
    // Simulate buffered rows in cache
    Cache::put("migration_{$tempId}", [
        'type' => 'clients',
        'rows' => [
            [
                'client_name' => 'PT Client Test Migrasi',
                'email' => 'contact@clientmigrasi.com',
                'phone_number' => '081234567890',
                'address' => 'Jl. Merdeka No. 45',
                'person_in_charge' => 'Budi Santoso',
            ]
        ],
        'filename' => 'test_clients.xlsx',
        'created_at' => now()->toIso8601String(),
    ], 3600);

    $response = $this->post(route('admin.migration.process-chunk'), [
        'temp_id' => $tempId,
        'chunk_index' => 0,
        'chunk_size' => 50,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 'success',
        'is_finished' => true,
        'stats' => [
            'inserted' => 1,
            'updated' => 0,
            'failed' => 0,
        ]
    ]);

    expect(Client::where('client_name', 'PT Client Test Migrasi')->exists())->toBeTrue();
});

it('cancels active buffered import', function () {
    $tempId = 'mig_test_cancel_789';
    Cache::put("migration_{$tempId}", ['data' => 'dummy'], 3600);

    $response = $this->post(route('admin.migration.cancel'), ['temp_id' => $tempId]);
    $response->assertStatus(200);

    expect(Cache::has("migration_{$tempId}"))->toBeFalse();
});
