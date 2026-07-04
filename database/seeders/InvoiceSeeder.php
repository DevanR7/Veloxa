<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Client;
use App\Models\Product;
use App\Models\User;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use Carbon\Carbon;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            
            // 1. Setup Data Pendukung
            $client1 = Client::first(); 
            $client2 = Client::orderBy('client_id', 'desc')->first();
            $salesUser = User::role('sales')->first() ?? User::first();
            $salesEmployeeId = \App\Models\Employee::where('user_id', $salesUser->user_id)->value('id') ?? 1;
            $adminUser = User::role('admin')->first() ?? User::first();
            
            if (!$client1 || !$client2) return;

            // Produk sample
            $prod1 = Product::where('product_code', 'BL-PT-001')->first(); // Bor Baterai
            $prod2 = Product::where('product_code', 'MT-001')->first(); // Palu

            if (!$prod1 || !$prod2) return;

            $paymentMethod = PaymentMethod::where('name', 'Manual Transfer')->first();
            $bankAccount = CompanyBankAccount::where('bank_name', 'BCA')->first();

            // -----------------------------------------------------------------
            // KASUS 1: INVOICE PAID 
            // -----------------------------------------------------------------
            $qty1 = 5;
            $stock1 = DB::table('product_stocks')->where('product_id', $prod1->product_id)->first();
            $price1 = $stock1 ? $stock1->selling_price : 0;
            $subtotal1 = $qty1 * $price1;

            $inv1 = Invoice::create([
                'client_id' => $client1->client_id,
                'salesperson_employee_id' => $salesEmployeeId,
                'invoice_number' => Invoice::generateInvoiceNumber(Carbon::now(), $salesEmployeeId),
                'order_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(14),
                'subtotal' => $subtotal1,
                'total_amount' => $subtotal1,
                'status' => 'paid',
                'amount_paid' => $subtotal1,
                'notes' => 'Lunas Seeder 1'
            ]);

            InvoiceItem::create([
                'invoice_id' => $inv1->invoice_id,
                'product_id' => $prod1->product_id,
                'quantity' => $qty1,
                'price_per_unit' => $price1,
                'hpp' => $prod1->average_cost,
                'subtotal' => $subtotal1
            ]);

            DB::table('product_stocks')->where('product_id', $prod1->product_id)->decrement('stock_quantity', $qty1);

            $inv1->payments()->create([
                'payment_date' => Carbon::now(),
                'amount' => $subtotal1,
                'payment_method_id' => $paymentMethod->payment_method_id ?? 1,
                'company_bank_account_id' => $bankAccount->company_bank_account_id ?? 1,
                'received_by_user_id' => $adminUser->user_id,
                'status' => 'completed',
                'notes' => 'Pelunasan Seeder',
                'reference_number' => 'REF-' . rand(1000, 9999)
            ]);


            // -----------------------------------------------------------------
            // KASUS 2: INVOICE PAID
            // -----------------------------------------------------------------
            $qty2 = 10;
            $stock2 = DB::table('product_stocks')->where('product_id', $prod2->product_id)->first();
            $price2 = $stock2 ? $stock2->selling_price : 0;
            $subtotal2 = $qty2 * $price2;
            
            $inv2 = Invoice::create([
                'client_id' => $client2->client_id,
                'salesperson_employee_id' => $salesEmployeeId,
                'invoice_number' => Invoice::generateInvoiceNumber(Carbon::now()->subDays(5), $salesEmployeeId),
                'order_date' => Carbon::now()->subDays(5),
                'due_date' => Carbon::now()->addDays(25),
                'subtotal' => $subtotal2,
                'total_amount' => $subtotal2,
                'status' => 'paid',
                'amount_paid' => $subtotal2,
                'notes' => 'Lunas Seeder 2'
            ]);

            InvoiceItem::create([
                'invoice_id' => $inv2->invoice_id,
                'product_id' => $prod2->product_id,
                'quantity' => $qty2,
                'price_per_unit' => $price2,
                'hpp' => $prod2->average_cost,
                'subtotal' => $subtotal2
            ]);

            DB::table('product_stocks')->where('product_id', $prod2->product_id)->decrement('stock_quantity', $qty2);

            $inv2->payments()->create([
                'payment_date' => Carbon::now()->subDays(5),
                'amount' => $subtotal2,
                'payment_method_id' => $paymentMethod->payment_method_id ?? 1,
                'company_bank_account_id' => $bankAccount->company_bank_account_id ?? 1,
                'received_by_user_id' => $adminUser->user_id,
                'status' => 'completed',
                'notes' => 'Pelunasan Seeder',
                'reference_number' => 'REF-' . rand(1000, 9999)
            ]);


            // -----------------------------------------------------------------
            // KASUS 3: INVOICE PAID
            // -----------------------------------------------------------------
            $qty3 = 2;
            $subtotal3 = $qty3 * $price1;
            
            $inv3 = Invoice::create([
                'client_id' => $client1->client_id,
                'salesperson_employee_id' => $salesEmployeeId,
                'invoice_number' => Invoice::generateInvoiceNumber(Carbon::now()->subDays(10), $salesEmployeeId),
                'order_date' => Carbon::now()->subDays(10),
                'due_date' => Carbon::now()->subDays(1), 
                'subtotal' => $subtotal3,
                'total_amount' => $subtotal3,
                'status' => 'paid',
                'amount_paid' => $subtotal3,
                'notes' => 'Lunas Seeder 3'
            ]);

            InvoiceItem::create([
                'invoice_id' => $inv3->invoice_id,
                'product_id' => $prod1->product_id,
                'quantity' => $qty3,
                'price_per_unit' => $price1,
                'hpp' => $prod1->average_cost,
                'subtotal' => $subtotal3
            ]);

            DB::table('product_stocks')->where('product_id', $prod1->product_id)->decrement('stock_quantity', $qty3);

            $inv3->payments()->create([
                'payment_date' => Carbon::now()->subDays(2),
                'amount' => $subtotal3,
                'payment_method_id' => $paymentMethod->payment_method_id ?? 1,
                'company_bank_account_id' => $bankAccount->company_bank_account_id ?? 1,
                'received_by_user_id' => $adminUser->user_id,
                'status' => 'completed',
                'notes' => 'Pelunasan Seeder',
                'reference_number' => 'REF-' . rand(1000, 9999)
            ]);
        });
    }
}
