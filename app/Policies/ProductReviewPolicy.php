<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ProductReview;

class ProductReviewPolicy
{
    public function viewAny(User $user): bool { return $user->can('view-product-reviews'); }
    public function view(User $user, ProductReview $productReview): bool { return $user->can('view-product-reviews'); }
    public function create(User $user): bool { return $user->can('create-product-reviews'); }
    public function update(User $user, ProductReview $productReview): bool { return $user->can('edit-product-reviews'); }
    public function delete(User $user, ProductReview $productReview): bool { return $user->can('delete-product-reviews'); }
}
