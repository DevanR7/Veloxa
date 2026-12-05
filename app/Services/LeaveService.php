<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Models\Employee;
use App\Models\Approval;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class LeaveService
{
    /**
     * Submit a new leave request
     */
    public function submit(LeaveRequest $request)
    {
        if ($request->status !== 'draft') {
            throw new Exception("Hanya draft yang bisa di-submit.");
        }

        DB::transaction(function () use ($request) {
            $leaveType = $request->leaveType ?? LeaveType::find($request->leave_type_id);

            // Check balances only if accrual type is not 'none' (not unlimited)
            if ($leaveType && $leaveType->accrual_type !== 'none') {
                $balance = LeaveBalance::where('employee_id', $request->employee_id)
                    ->where('leave_type_id', $request->leave_type_id)
                    ->where('year', Carbon::parse($request->start_date)->year)
                    ->first();

                if (!$balance) {
                    throw new Exception("Saldo cuti belum teralokasi untuk pegawai ini pada tahun terkait.");
                }

                if ($balance->remaining_balance < $request->total_days) {
                    throw new Exception("Saldo cuti tidak mencukupi. Sisa kuota: {$balance->remaining_balance} hari, Diajukan: {$request->total_days} hari.");
                }

                // Reserve the balance
                $balance->reserved_balance += $request->total_days;
                $balance->save();
            }

            $request->status = 'submitted';
            $request->save();

            // Setup workflow (MVP: Manager -> HR)
            $manager = User::whereHas('roles', fn($q) => $q->where('name', 'manager'))->first() 
                    ?? User::whereHas('roles', fn($q) => $q->where('name', 'like', '%admin%'))->first()
                    ?? User::first();
            
            $request->approvals()->delete();

            if ($manager) {
                $request->approvals()->create([
                    'level' => 1,
                    'approver_id' => $manager->user_id,
                    'status' => 'pending'
                ]);
                $request->status = 'pending_approval';
            } else {
                // Auto approve if no approvers (or depending on policy)
                $request->status = 'pending_approval';
            }
            $request->save();
        });
    }

    /**
     * Approve leave request
     */
    public function approve(LeaveRequest $request, int $userId, string $notes = null)
    {
        if ($request->status !== 'pending_approval') {
            throw new Exception("Pengajuan cuti tidak dalam status menunggu persetujuan.");
        }

        DB::transaction(function () use ($request, $userId, $notes) {
            $currentApproval = $request->approvals()
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if (!$currentApproval) {
                throw new Exception("Tidak ada langkah persetujuan yang tertunda.");
            }

            $currentApproval->update([
                'status' => 'approved',
                'notes' => $notes,
                'action_at' => Carbon::now()
            ]);

            // Check if all approved
            $remaining = $request->approvals()->where('status', 'pending')->count();
            
            if ($remaining === 0) {
                $request->status = 'approved';
                $request->save();

                // Move reserved balance to used balance
                $leaveType = $request->leaveType ?? LeaveType::find($request->leave_type_id);
                if ($leaveType && $leaveType->accrual_type !== 'none') {
                    $balance = LeaveBalance::where('employee_id', $request->employee_id)
                        ->where('leave_type_id', $request->leave_type_id)
                        ->where('year', Carbon::parse($request->start_date)->year)
                        ->first();

                    if ($balance) {
                        $balance->reserved_balance = max(0, $balance->reserved_balance - $request->total_days);
                        $balance->total_used += $request->total_days;
                        $balance->save();
                    }
                }
            }
        });
    }

    /**
     * Reject leave request
     */
    public function reject(LeaveRequest $request, int $userId, string $reason)
    {
        DB::transaction(function () use ($request, $userId, $reason) {
            $currentApproval = $request->approvals()
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if ($currentApproval) {
                $currentApproval->update([
                    'status' => 'rejected',
                    'notes' => $reason,
                    'action_at' => Carbon::now()
                ]);
            }

            $request->status = 'rejected';
            $request->rejection_reason = $reason;
            $request->save();

            // Restore reserved balance
            $leaveType = $request->leaveType ?? LeaveType::find($request->leave_type_id);
            if ($leaveType && $leaveType->accrual_type !== 'none') {
                $balance = LeaveBalance::where('employee_id', $request->employee_id)
                    ->where('leave_type_id', $request->leave_type_id)
                    ->where('year', Carbon::parse($request->start_date)->year)
                    ->first();

                if ($balance) {
                    $balance->reserved_balance = max(0, $balance->reserved_balance - $request->total_days);
                    $balance->save();
                }
            }
        });
    }

    /**
     * Cancel leave request (dapat dilakukan pada status draft, submitted, pending_approval, atau approved)
     */
    public function cancel(LeaveRequest $request, int $userId, ?string $reason = null)
    {
        if (in_array($request->status, ['rejected', 'cancelled'])) {
            throw new Exception("Pengajuan cuti yang sudah ditolak atau dibatalkan tidak dapat dibatalkan kembali.");
        }

        DB::transaction(function () use ($request, $userId, $reason) {
            $prevStatus = $request->status;
            
            // Batalkan persetujuan yang masih pending
            $request->approvals()->where('status', 'pending')->update([
                'status' => 'rejected',
                'notes' => 'Pengajuan cuti dibatalkan oleh pemohon/admin.',
                'action_at' => Carbon::now()
            ]);

            $request->status = 'cancelled';
            $request->rejection_reason = $reason ? "Dibatalkan: {$reason}" : 'Dibatalkan oleh pengguna.';
            $request->save();

            // Kembalikan saldo cuti jika terkait
            $leaveType = $request->leaveType ?? LeaveType::find($request->leave_type_id);
            if ($leaveType && $leaveType->accrual_type !== 'none') {
                $balance = LeaveBalance::where('employee_id', $request->employee_id)
                    ->where('leave_type_id', $request->leave_type_id)
                    ->where('year', Carbon::parse($request->start_date)->year)
                    ->first();

                if ($balance) {
                    if (in_array($prevStatus, ['submitted', 'pending_approval'])) {
                        // Kembalikan reserved balance
                        $balance->reserved_balance = max(0, $balance->reserved_balance - $request->total_days);
                        $balance->save();
                    } elseif ($prevStatus === 'approved') {
                        // Kembalikan saldo yang sudah dipakai
                        $balance->total_used = max(0, $balance->total_used - $request->total_days);
                        $balance->save();
                    }
                }
            }
        });
    }

    /**
     * Generate Accruals (Can be called by a monthly Cron)
     */
    public function generateMonthlyAccruals()
    {
        $currentYear = Carbon::now()->year;
        $leaveTypes = LeaveType::where('is_active', true)->where('accrual_type', 'monthly_accrual')->get();
        $employees = Employee::where('status', 'active')->get();

        foreach ($employees as $employee) {
            // Check eligibility (e.g. past probation). Simplified for MVP.
            if (!$employee->hasActiveContract()) {
                continue;
            }

            foreach ($leaveTypes as $type) {
                $balance = LeaveBalance::firstOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $type->leave_type_id,
                        'year' => $currentYear
                    ],
                    [
                        'total_accrued' => 0,
                        'total_used' => 0,
                        'reserved_balance' => 0
                    ]
                );

                // Add monthly accrual
                $balance->total_accrued += $type->accrual_rate;
                
                // Cap at max_balance if set
                if ($type->max_balance && $balance->total_accrued > $type->max_balance) {
                    $balance->total_accrued = $type->max_balance;
                }

                $balance->save();
            }
        }
    }

    /**
     * Calculate total unpaid leave days in a specific month for an employee
     */
    public function getUnpaidLeaveDays(int $employeeId, string $periodYYYYMM): float
    {
        $year = substr($periodYYYYMM, 0, 4);
        $month = substr($periodYYYYMM, 5, 2);

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        $unpaidRequests = LeaveRequest::where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereHas('leaveType', function($q) {
                $q->where('is_paid', false);
            })
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate]);
            })
            ->get();

        $totalDays = 0;
        foreach ($unpaidRequests as $req) {
            // Simplified logic: Assume all days fall in this month if it spans.
            // A more complex logic would calculate the intersection of days.
            // For MVP, we just take total_days if start_date is in the month.
            if (Carbon::parse($req->start_date)->format('Y-m') === $periodYYYYMM) {
                $totalDays += $req->total_days;
            }
        }

        return $totalDays;
    }
}
