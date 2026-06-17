<?php

namespace App\Policies;

use App\Models\ClientOrder; 
use App\Models\User;

class ClientOrderPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->can('view-client-orders');
    }

    public function view(User $user, ClientOrder $order): bool
    {
        return $user->can('view-client-orders') || $user->user_id === $order->user_id_sales;
    }

    public function create(User $user): bool
    {
        return $user->can('create-client-orders');
    }

    public function update(User $user, ClientOrder $order): bool
    {
        if ($order->status === 'invoiced') {
            return false;
        }

        return $user->can('edit-client-orders') || $user->user_id === $order->user_id_sales;
    }

    public function delete(User $user, ClientOrder $order): bool
    {
        if ($order->status === 'invoiced') {
            return false;
        }
        
        return $user->can('delete-client-orders');
    }
}
