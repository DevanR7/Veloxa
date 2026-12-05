<?php

namespace App\Policies;

use App\Models\User;
use App\Models\StockTransfer;

class StockTransferPolicy
{
    public function viewAny(User $user): bool { return $user->can('view-stock-transfers'); }
    public function view(User $user, StockTransfer $model): bool { return $user->can('view-stock-transfers'); }
    public function create(User $user): bool { return $user->can('create-stock-transfers'); }
    public function update(User $user, StockTransfer $model): bool { return $user->can('edit-stock-transfers'); }
    public function delete(User $user, StockTransfer $model): bool { return $user->can('delete-stock-transfers'); }
    
    public function submit(User $user, StockTransfer $model): bool { return $user->can('submit-stock-transfers'); }
    public function approve(User $user, StockTransfer $model): bool { return $user->can('approve-stock-transfers'); }
    public function reject(User $user, StockTransfer $model): bool { return $user->can('reject-stock-transfers'); }
    public function revert(User $user, StockTransfer $model): bool { return $user->can('revert-stock-transfers'); }
    public function cancel(User $user, StockTransfer $model): bool { return $user->can('cancel-stock-transfers'); }
    public function process(User $user, StockTransfer $model): bool { return $user->can('process-stock-transfers'); }
    public function reorganize(User $user, ?StockTransfer $model = null): bool { return $user->can('reorganize-stock-transfers'); }
}
