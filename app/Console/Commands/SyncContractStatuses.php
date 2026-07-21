<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Employee;
use App\Models\EmployeeContract;
use Carbon\Carbon;

class SyncContractStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-contract-statuses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinksronisasi status karyawan berdasarkan ketersediaan kontrak aktif.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai sinkronisasi status kontrak karyawan...');
        $today = Carbon::now();
        
        // Hanya sinkronisasi karyawan yang tidak dihapus (soft deletes)
        $employees = Employee::with('user')->get();
        $updatedCount = 0;

        foreach ($employees as $employee) {
            $activeContract = EmployeeContract::where('employee_id', $employee->id)
                ->where('status', 'active')
                ->where('start_date', '<=', $today)
                ->where(function($query) use ($today) {
                    $query->where('end_date', '>=', $today)
                          ->orWhereNull('end_date');
                })
                ->orderBy('start_date', 'desc')
                ->first();

            $changed = false;

            if ($activeContract) {
                // Map contract type to employment status
                $contractTypeMap = [
                    'pkwt'       => 'contract',
                    'pkwtt'      => 'permanent',
                    'internship' => 'intern',
                    'freelance'  => 'freelance',
                    'daily'      => 'daily',
                ];
                
                $employmentStatus = $contractTypeMap[$activeContract->contract_type] ?? 'contract';

                // Check for probation
                if ($activeContract->contract_type === 'pkwtt' 
                    && $activeContract->probation_end_date 
                    && Carbon::parse($activeContract->probation_end_date)->isFuture()) {
                    $employmentStatus = 'probation';
                }

                if ($employee->status !== 'active' ||
                    $employee->employment_status !== $employmentStatus ||
                    $employee->department_id !== $activeContract->department_id ||
                    $employee->job_title_id !== $activeContract->job_title_id) {
                    
                    $employee->update([
                        'status' => 'active',
                        'employment_status' => $employmentStatus,
                        'department_id' => $activeContract->department_id,
                        'job_title_id' => $activeContract->job_title_id,
                    ]);
                    $changed = true;
                }
                
                if ($employee->user && $employee->user->is_locked) {
                    $employee->user->update(['is_locked' => false]);
                    $changed = true;
                }
            } else {
                if ($employee->status === 'active') {
                    $employee->update(['status' => 'terminated']);
                    $changed = true;
                }
                
                if ($employee->user && !$employee->user->is_locked) {
                    // Bypass administrator and executive_admin
                    if (!$employee->user->hasAnyRole(['administrator', 'executive_admin'])) {
                        $employee->user->update(['is_locked' => true]);
                        $changed = true;
                    }
                }
            }
            
            if ($changed) {
                $updatedCount++;
            }
        }
        
        $this->info("Sinkronisasi selesai. Sebanyak {$updatedCount} data karyawan diperbarui.");
    }
}
