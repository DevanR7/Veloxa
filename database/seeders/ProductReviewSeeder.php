<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = \App\Models\Product::all();

        if ($products->isEmpty()) {
            $this->command->info('No products found to seed reviews.');
            return;
        }

        $this->command->info('Seeding product reviews...');

        foreach ($products as $product) {
            // Give 70% of products some reviews
            if (rand(1, 100) <= 70) {
                $reviewCount = rand(1, 15); // Each gets between 1 and 15 reviews
                \App\Models\ProductReview::factory()->count($reviewCount)->create([
                    'product_id' => $product->product_id,
                ]);
            }
        }
        
        $this->command->info('Product reviews seeded successfully.');
    }
}
