<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Mail\ContractExpirationNotification;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class CheckContractExpirations extends Command
{
    protected $signature = 'contracts:check-expirations';
    protected $description = 'Check for employee contracts expiring in 30, 14, or 7 days and send notifications.';

    public function handle()
    {
        $this->info('Checking for expiring contracts...');

        // Check for 30 days, 14 days, and 7 days
        $intervals = [30, 14, 7];
        
        // Find admins/HR to notify
        $notifiableUsers = User::role(['administrator', 'executive_admin'])->get();

        if ($notifiableUsers->isEmpty()) {
            $this->warn('No administrators found to notify.');
            return;
        }

        foreach ($intervals as $days) {
            $targetDate = Carbon::now()->addDays($days)->format('Y-m-d');
            
            $expiringContracts = EmployeeContract::with('employee')
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereDate('end_date', $targetDate)
                ->get();

            foreach ($expiringContracts as $contract) {
                $this->info("Found contract {$contract->contract_number} expiring in {$days} days.");
                
                foreach ($notifiableUsers as $user) {
                    if ($user->email) {
                        Mail::to($user->email)->send(new ContractExpirationNotification($contract, $days));
                    }
                }
            }
        }

        $this->info('Contract expiration check completed.');
    }
}
