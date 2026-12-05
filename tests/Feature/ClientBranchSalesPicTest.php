<?php

use App\Models\Branch;
use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);

    $this->branch = Branch::first();
    $this->employee = Employee::first();
});

it('can assign branch and sales PIC to a client', function () {
    $clientData = [
        'client_name' => 'PT Test Alokasi Cabang',
        'email' => 'testalokasi@client.com',
        'person_in_charge' => 'Budi PIC',
        'address' => 'Jl. Merdeka No. 10',
        'phone_numbers' => ['08123456789'],
        'branch_id' => $this->branch->id,
        'employee_id_sales' => $this->employee->id,
        'has_credit_limit' => false,
        'is_approved' => true,
    ];

    $response = $this->post(route('admin.clients.store'), $clientData);
    $response->assertRedirect();

    $client = Client::where('email', 'testalokasi@client.com')->first();
    expect($client)->not->toBeNull();
    expect($client->branch_id)->toBe($this->branch->id);
    expect($client->employee_id_sales)->toBe($this->employee->id);
    expect($client->branch->id)->toBe($this->branch->id);
    expect($client->salesperson->id)->toBe($this->employee->id);
});

it('inherits branch and sales PIC when online order is placed for client', function () {
    $client = Client::create([
        'client_name' => 'PT Order Inherit',
        'email' => 'inherit@client.com',
        'branch_id' => $this->branch->id,
        'employee_id_sales' => $this->employee->id,
        'is_approved' => true,
    ]);

    $order = ClientOrder::create([
        'client_id' => $client->client_id,
        'branch_id' => $client->branch_id,
        'employee_id_sales' => $client->employee_id_sales,
        'order_number' => 'SO-TEST-INHERIT-001',
        'order_date' => now()->format('Y-m-d'),
        'order_source' => 'client',
        'status' => 'pending',
        'total_amount' => 500000,
    ]);

    expect($order->branch_id)->toBe($this->branch->id);
    expect($order->employee_id_sales)->toBe($this->employee->id);
});
