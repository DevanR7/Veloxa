<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderChangeRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orders = \App\Models\Order::where('status', '!=', 'pending_review')->take(5)->get();
        
        if ($orders->isEmpty()) {
            $client = \App\Models\Client::first() ?? \App\Models\Client::factory()->create();
            $products = \App\Models\Product::where('is_active', true)->take(2)->get();
            $branch = \App\Models\Branch::first();
            
            for ($i = 1; $i <= 5; $i++) {
                $uniqueId = rand(10000, 99999);
                $orderNumber = "CO/HQ/" . now()->format('Y/m') . "/APPROVED-" . $uniqueId . "-" . $i;
                $order = \App\Models\Order::create([
                    'client_id' => $client->client_id,
                    'branch_id' => $branch ? $branch->branch_id : null,
                    'order_number' => $orderNumber,
                    'order_date' => now()->subDays(rand(11, 20)),
                    'total_amount' => 0,
                    'status' => 'approved',
                    'order_source' => 'client',
                    'notes' => 'Seeded approved order for change request ' . $i,
                ]);

                $total = 0;
                foreach ($products as $product) {
                    $qty = rand(1, 5);
                    $price = $product->price ?? 15000;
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

            $orders = \App\Models\Order::where('status', '!=', 'pending_review')->take(5)->get();
        }

        foreach ($orders as $index => $order) {
            $requestType = $index % 2 == 0 ? 'modify' : 'cancel';
            
            $changeRequest = \App\Models\OrderChangeRequest::create([
                'order_id' => $order->order_id,
                'client_id' => $order->client_id,
                'request_type' => $requestType,
                'status' => 'pending',
                'client_notes' => "Dummy client note for $requestType request",
                'admin_notes' => null,
                'processed_by_user_id' => null,
                'processed_at' => null,
            ]);

            if ($requestType === 'modify') {
                $orderItem = $order->items()->first();
                if ($orderItem) {
                    \App\Models\OrderChangeRequestItem::create([
                        'order_change_request_id' => $changeRequest->request_id,
                        'product_id' => $orderItem->product_id,
                        'original_quantity' => $orderItem->quantity,
                        'requested_quantity' => $orderItem->quantity + 2,
                        'action' => 'update_qty',
                        'price_per_unit' => $orderItem->price_per_unit,
                        'subtotal' => ($orderItem->quantity + 2) * $orderItem->price_per_unit,
                    ]);
                }
            }
        }
    }
}
