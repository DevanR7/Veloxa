<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JobTitle;

class JobTitleSeeder extends Seeder
{
    public function run(): void
    {
        $titles = [
            ['name' => 'Director', 'code' => 'DIR', 'level' => 5, 'min_salary' => 30000000, 'max_salary' => 100000000, 'is_active' => true],
            ['name' => 'General Manager', 'code' => 'GM', 'level' => 4, 'min_salary' => 20000000, 'max_salary' => 40000000, 'is_active' => true],
            ['name' => 'Manager', 'code' => 'MGR', 'level' => 4, 'min_salary' => 15000000, 'max_salary' => 25000000, 'is_active' => true],
            ['name' => 'Supervisor', 'code' => 'SPV', 'level' => 3, 'min_salary' => 8000000, 'max_salary' => 15000000, 'is_active' => true],
            ['name' => 'Senior Staff', 'code' => 'SNR', 'level' => 2, 'min_salary' => 6000000, 'max_salary' => 10000000, 'is_active' => true],
            ['name' => 'Staff', 'code' => 'STF', 'level' => 1, 'min_salary' => 4000000, 'max_salary' => 7000000, 'is_active' => true],
            ['name' => 'Operator', 'code' => 'OPR', 'level' => 1, 'min_salary' => 3000000, 'max_salary' => 5000000, 'is_active' => true],
            ['name' => 'Administrator', 'code' => 'ADM', 'level' => 1, 'min_salary' => 4000000, 'max_salary' => 7000000, 'is_active' => true],
        ];

        foreach ($titles as $title) {
            JobTitle::create($title);
        }
    }
}
