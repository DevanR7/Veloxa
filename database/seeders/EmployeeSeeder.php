<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Support\Str;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();

        foreach ($users as $index => $user) {
            // Check if user already has an employee record
            if (!Employee::where('user_id', $user->user_id)->exists()) {
                
                // Pisahkan first_name dan last_name dari full_name
                $nameParts = explode(' ', $user->full_name);
                $firstName = $nameParts[0];
                $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : null;

                $departmentId = \App\Models\Department::inRandomOrder()->first()->id ?? null;
                $jobTitleId = \App\Models\JobTitle::inRandomOrder()->first()->id ?? null;

                $employee = Employee::create([
                    'user_id' => $user->user_id,
                    'employee_code' => 'EMP-' . str_pad($user->user_id, 4, '0', STR_PAD_LEFT),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $user->email,
                    'phone' => $user->phone_number ?? '0812' . rand(10000000, 99999999),
                    'gender' => rand(0, 1) ? 'L' : 'P',
                    'hire_date' => $user->created_at ? $user->created_at->format('Y-m-d') : now()->format('Y-m-d'),
                    'branch_id' => $user->branch_id,
                    'department_id' => $departmentId,
                    'job_title_id' => $jobTitleId,
                    'status' => 'active',
                    'employment_status' => 'permanent'
                ]);

                \App\Models\EmployeeContract::create([
                    'employee_id' => $employee->id,
                    'contract_number' => 'CTR-' . now()->format('Ymd') . '-' . str_pad($employee->id, 3, '0', STR_PAD_LEFT),
                    'contract_type' => 'pkwtt',
                    'start_date' => now()->subMonths(6),
                    'end_date' => null,
                    'status' => 'active',
                ]);
            }
        }
    }
}
