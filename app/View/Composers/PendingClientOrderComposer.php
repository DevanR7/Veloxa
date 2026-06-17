<?php

namespace App\View\Composers;

use App\Models\ClientOrder; 

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth; 

class PendingClientOrderComposer
{
    public function compose(View $view): void
    {
        $pendingClientOrderCount = 0; 

        if (Auth::check()) {
            $pendingClientOrderCount = ClientOrder::where('order_source', 'sales') 
                                           ->where('status', 'pending')   
                                           ->count();
        }

        $view->with('pendingClientOrderCount', $pendingClientOrderCount);
    }
}
