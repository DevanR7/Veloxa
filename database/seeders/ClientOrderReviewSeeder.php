<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ClientOrderReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $client = \App\Models\Client::first();
        if (!$client) {
            $client = \App\Models\Client::factory()->create();
        }

        $products = \App\Models\Product::where('is_active', true)->take(3)->get();
        if ($products->isEmpty()) {
            $products = \App\Models\Product::factory()->count(3)->create(['is_active' => true]);
        }

        $branch = \App\Models\Branch::first();
        $branchId = $branch ? $branch->branch_id : null;

        for ($i = 1; $i <= 5; $i++) {
            $uniqueId = rand(10000, 99999);
            $orderNumber = "CO/HQ/" . now()->format('Y/m') . "/SEED-" . $uniqueId . "-" . $i;
            $order = \App\Models\Order::create([
                'client_id' => $client->client_id,
                'branch_id' => $branchId,
                'order_number' => $orderNumber,
                'order_date' => now()->subDays(rand(1, 10)),
                'total_amount' => 0,
                'status' => 'pending_review',
                'order_source' => 'client',
                'notes' => 'Seeded client order for review ' . $i,
            ]);

            $total = 0;
            foreach ($products as $product) {
                $qty = rand(1, 10);
                
                $productStock = \Illuminate\Support\Facades\DB::table('product_stocks')->where('product_id', $product->product_id ?? $product->id)->first();
                $price = $productStock ? $productStock->selling_price : rand(10000, 50000);
                
                $subtotal = $qty * $price;
                $total += $subtotal;

                \App\Models\OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $product->product_id,
                    'quantity' => $qty,
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            $order->update(['total_amount' => $total]);
        }
    }
}
