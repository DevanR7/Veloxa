<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Models\Client;
use Illuminate\Contracts\Auth\Authenticatable;

class InvoicePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        if ($user instanceof User) {
            return $user->can('view-invoices');
        }
        if ($user instanceof Client) {
            return true; 
        }

        return false;
    }

    public function view(Authenticatable $user, Invoice $invoice): bool
    {
        if ($user instanceof User) {
            if ($user->hasRole(['sales', 'sales_executive', 'branch_sales'])) {
                return $invoice->salesperson_employee_id === $user->employee?->id;
            }
            return $user->can('view-invoices');
        }

        if ($user instanceof Client) {
            return $invoice->client_id === $user->client_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('create-invoices');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('edit-invoices');
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->can('delete-invoices');
    }
    
    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->can('cancel-invoices');
    }
}
