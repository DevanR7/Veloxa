<?php

namespace App\Policies;

use App\Models\User;
use App\Models\StockOpname;

class StockOpnamePolicy
{
    public function viewAny(User $user): bool 
    { 
        return $user->can('view-stock-opnames'); 
    }

    public function view(User $user, StockOpname $model): bool 
    { 
        return $user->can('view-stock-opnames'); 
    }

    public function create(User $user): bool 
    { 
        return $user->can('create-stock-opnames'); 
    }

    public function update(User $user, StockOpname $model): bool 
    { 
        return $user->can('edit-stock-opnames') || $user->can('create-stock-opnames'); 
    }

    public function submit(User $user, StockOpname $model): bool 
    { 
        return $user->can('submit-stock-opnames') || $user->can('create-stock-opnames'); 
    }

    public function approve(User $user, StockOpname $model): bool 
    { 
        return $user->can('approve-stock-opnames'); 
    }

    public function reject(User $user, StockOpname $model): bool 
    { 
        return $user->can('reject-stock-opnames') || $user->can('approve-stock-opnames'); 
    }

    public function revert(User $user, StockOpname $model): bool 
    { 
        return $user->can('revert-stock-opnames') || $user->can('create-stock-opnames') || $user->can('approve-stock-opnames'); 
    }

    public function cancel(User $user, StockOpname $model): bool 
    { 
        return $user->can('cancel-stock-opnames') || $user->can('delete-stock-opnames'); 
    }

    public function delete(User $user, StockOpname $model): bool 
    { 
        return $user->can('delete-stock-opnames'); 
    }

    public function reorganize(User $user, ?StockOpname $model = null): bool 
    { 
        return $user->can('reorganize-stock-opnames'); 
    }
}
