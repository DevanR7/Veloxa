<?php

namespace App\Observers;

use App\Models\ProductReview;
use App\Models\Product;

class ProductReviewObserver
{
    /**
     * Update the product rating averages whenever a review changes.
     */
    protected function updateProductRating(ProductReview $productReview)
    {
        $product = $productReview->product;
        
        if ($product) {
            // Only count visible reviews for the rating
            $visibleReviews = $product->reviews()->where('is_visible', true);
            
            $ratingCount = $visibleReviews->count();
            $ratingAvg = $ratingCount > 0 ? $visibleReviews->avg('rating') : 0;
            
            $product->update([
                'rating_count' => $ratingCount,
                'rating_avg' => round($ratingAvg, 2),
            ]);
        }
    }

    /**
     * Handle the ProductReview "created" event.
     */
    public function created(ProductReview $productReview): void
    {
        $this->updateProductRating($productReview);
    }

    /**
     * Handle the ProductReview "updated" event.
     */
    public function updated(ProductReview $productReview): void
    {
        // Jika is_visible atau rating berubah, update rata-rata
        if ($productReview->wasChanged('rating') || $productReview->wasChanged('is_visible')) {
            $this->updateProductRating($productReview);
        }
    }

    /**
     * Handle the ProductReview "deleted" event.
     */
    public function deleted(ProductReview $productReview): void
    {
        $this->updateProductRating($productReview);
    }

    /**
     * Handle the ProductReview "restored" event.
     */
    public function restored(ProductReview $productReview): void
    {
        $this->updateProductRating($productReview);
    }

    /**
     * Handle the ProductReview "force deleted" event.
     */
    public function forceDeleted(ProductReview $productReview): void
    {
        $this->updateProductRating($productReview);
    }
}
