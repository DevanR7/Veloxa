<?php

namespace App\Policies;

use App\Models\ClientOrder; 
use App\Models\User;

class ClientOrderPolicy
{

    public function viewAny(User $user): bool
    {
        return $user->can('view-sales-orders');
    }

    public function view(User $user, ClientOrder $order): bool
    {
        return $user->can('view-sales-orders') || ($user->employee && $user->employee->id === $order->employee_id_sales);
    }

    public function create(User $user): bool
    {
        return $user->can('create-sales-orders');
    }

    public function update(User $user, ClientOrder $order): bool
    {
        if ($order->status === 'invoiced') {
            return false;
        }

        return $user->can('edit-sales-orders') || ($user->employee && $user->employee->id === $order->employee_id_sales);
    }

    public function delete(User $user, ClientOrder $order): bool
    {
        if ($order->status === 'invoiced') {
            return false;
        }
        
        return $user->can('delete-sales-orders');
    }
}
