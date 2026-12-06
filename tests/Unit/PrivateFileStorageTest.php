<?php

use App\Models\User;
use App\Support\PrivateStorage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

it('sets default filesystem disk to local instead of public', function () {
    $filesystems = require base_path('config/filesystems.php');

    expect($filesystems['default'])->toBe('local');
});

it('rejects unauthenticated access and path traversal on private-files route', function () {
    Storage::fake('local');
    Storage::disk('local')->put('contracts/secret-contract.pdf', '%PDF-1.4 secret');

    // Guest must be rejected (403)
    $this->get('/private-files/contracts/secret-contract.pdf')->assertStatus(403);

    // Path traversal or non-private directory must be rejected
    $this->get('/private-files/contracts/../../.env')->assertStatus(403);
    $this->get('/private-files/avatars/avatar.png')->assertStatus(403);
});

it('serves private files from local disk with security headers to authorized admin and blocks unauthorized admin', function () {
    Storage::fake('local');
    Storage::fake('public');
    Storage::disk('local')->put('contracts/test-contract.pdf', '%PDF-1.4 test');
    Storage::disk('local')->put('chat_attachments/xss.svg', '<svg onload="alert(1)"></svg>');
    Storage::disk('public')->put('expenses/legacy-receipt.jpg', 'fake-jpg-bytes');

    $authorizedAdmin = new class extends User {
        public function hasRole($roles, ?string $guard = null): bool
        {
            return true;
        }
    };
    $authorizedAdmin->user_id = 9991;
    $authorizedAdmin->full_name = 'Authorized Admin';
    $authorizedAdmin->email = 'auth-admin@test.local';

    $unauthorizedAdmin = new class extends User {
        public function hasRole($roles, ?string $guard = null): bool
        {
            return false;
        }

        public function hasPermissionTo($permission, $guardName = null): bool
        {
            return false;
        }
    };
    $unauthorizedAdmin->user_id = 9992;
    $unauthorizedAdmin->full_name = 'No Perm Admin';
    $unauthorizedAdmin->email = 'noperm-admin@test.local';

    // Unauthorized admin gets 403 on contracts
    $this->actingAs($unauthorizedAdmin, 'web')
        ->get('/private-files/contracts/test-contract.pdf')
        ->assertStatus(403);

    // Authorized admin gets 200 with nosniff and private cache headers
    $pdfResponse = $this->actingAs($authorizedAdmin, 'web')
        ->get('/private-files/contracts/test-contract.pdf');

    $pdfResponse->assertStatus(200)
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($pdfResponse->headers->get('Cache-Control'))->toContain('private');

    // Dual-disk fallback serves legacy file from public disk until migrated
    $this->actingAs($authorizedAdmin, 'web')
        ->get('/private-files/expenses/legacy-receipt.jpg')
        ->assertStatus(200);

    // Non-inline-safe MIME (SVG/HTML) must force attachment disposition to prevent stored XSS
    $svgResponse = $this->actingAs($authorizedAdmin, 'web')
        ->get('/private-files/chat_attachments/xss.svg');

    $svgResponse->assertStatus(200);
    expect($svgResponse->headers->get('Content-Disposition'))->toContain('attachment');
});

it('migrates legacy sensitive files from public disk to local disk via storage:migrate-private command', function () {
    Storage::fake('local');
    Storage::fake('public');

    Storage::disk('public')->put('contracts/old-contract.pdf', 'contract-body');
    Storage::disk('public')->put('payment_proofs/old-proof.jpg', 'proof-body');
    Storage::disk('public')->put('products/public-product.jpg', 'product-body');

    // Dry-run must not move anything
    $this->artisan('storage:migrate-private', ['--dry-run' => true])->assertSuccessful();
    expect(Storage::disk('public')->exists('contracts/old-contract.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('contracts/old-contract.pdf'))->toBeFalse();

    // Real run moves only private directories and leaves public product assets untouched
    $this->artisan('storage:migrate-private')->assertSuccessful();
    expect(Storage::disk('local')->exists('contracts/old-contract.pdf'))->toBeTrue()
        ->and(Storage::disk('public')->exists('contracts/old-contract.pdf'))->toBeFalse()
        ->and(Storage::disk('local')->exists('payment_proofs/old-proof.jpg'))->toBeTrue()
        ->and(Storage::disk('public')->exists('payment_proofs/old-proof.jpg'))->toBeFalse()
        ->and(Storage::disk('public')->exists('products/public-product.jpg'))->toBeTrue();
});

it('stores all 6 sensitive upload categories on local disk across controllers', function () {
    $filesToCheck = [
        'app/Http/Controllers/Admin/HR/ReimbursementController.php',
        'app/Http/Controllers/Admin/EmployeeContractController.php',
        'app/Http/Controllers/Admin/EmployeeController.php',
        'app/Http/Controllers/Admin/ExpenseController.php',
        'app/Http/Controllers/Admin/InvoicePaymentController.php',
        'app/Http/Controllers/Admin/BulkInvoicePaymentController.php',
        'app/Http/Controllers/Admin/BulkPurchasePaymentController.php',
        'app/Http/Controllers/Admin/ChatController.php',
        'app/Http/Controllers/Client/ChatController.php',
        'app/Http/Controllers/Client/InvoiceController.php',
    ];

    $privateFolders = PrivateStorage::PRIVATE_DIRECTORIES;

    foreach ($filesToCheck as $relativePath) {
        $source = file_get_contents(base_path($relativePath));
        foreach ($privateFolders as $folder) {
            expect($source)->not->toContain("store('{$folder}', 'public')")
                ->and($source)->not->toContain("storeAs('{$folder}', \$filename, 'public')");
        }
    }
});
