<?php

namespace App\Policies;

use App\Models\InvoiceReturn;
use App\Models\User;

class InvoiceReturnPolicy
{
    public function viewAny(User $user): bool { return $user->can('view-invoice-returns'); }
    public function view(User $user, InvoiceReturn $invoiceReturn): bool { return $user->can('view-invoice-returns'); }
    public function create(User $user): bool { return $user->can('create-invoice-returns'); }
    public function update(User $user, InvoiceReturn $invoiceReturn): bool { return $user->can('update-invoice-returns'); }
    public function delete(User $user, InvoiceReturn $invoiceReturn): bool { return $user->can('delete-invoice-returns'); }
    
    public function requestApproval(User $user, InvoiceReturn $invoiceReturn): bool { return $user->can('request-approval-invoice-returns'); }
    public function approve(User $user, InvoiceReturn $invoiceReturn): bool { return $user->can('approve-invoice-returns'); }
    public function deny(User $user, InvoiceReturn $invoiceReturn): bool { return $user->can('deny-invoice-returns'); }
}
