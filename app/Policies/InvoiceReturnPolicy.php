<?php

namespace App\Policies;

use App\Models\InvoiceReturn;
use App\Models\User;

class InvoiceReturnPolicy
{
    public function viewAny(User $user): bool { return $user->can('view-invoice-returns'); }
    public function view(User $user, InvoiceReturn $InvoiceReturn): bool { return $user->can('view-invoice-returns'); }
    public function create(User $user): bool { return $user->can('create-invoice-returns'); }
    public function delete(User $user, InvoiceReturn $InvoiceReturn): bool { return $user->can('delete-invoice-returns'); }
}
