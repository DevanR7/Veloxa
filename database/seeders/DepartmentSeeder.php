<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        // Level 0 (Root)
        $bod = Department::create(['name' => 'Board of Directors', 'code' => 'BOD', 'level' => 0, 'is_active' => true]);

        // Level 1 (Divisions)
        $opsDiv = Department::create(['parent_department_id' => $bod->id, 'name' => 'Operations Division', 'code' => 'DIV-OPS', 'level' => 1, 'is_active' => true]);
        $finDiv = Department::create(['parent_department_id' => $bod->id, 'name' => 'Finance & Admin Division', 'code' => 'DIV-FIN', 'level' => 1, 'is_active' => true]);
        $comDiv = Department::create(['parent_department_id' => $bod->id, 'name' => 'Commercial Division', 'code' => 'DIV-COM', 'level' => 1, 'is_active' => true]);

        // Level 2 (Departments)
        // Ops
        Department::create(['parent_department_id' => $opsDiv->id, 'name' => 'Production', 'code' => 'PRD', 'level' => 2, 'is_active' => true]);
        Department::create(['parent_department_id' => $opsDiv->id, 'name' => 'Information Technology', 'code' => 'IT', 'level' => 2, 'is_active' => true]);
        Department::create(['parent_department_id' => $opsDiv->id, 'name' => 'Quality Control', 'code' => 'QC', 'level' => 2, 'is_active' => true]);
        
        // Fin & Admin
        Department::create(['parent_department_id' => $finDiv->id, 'name' => 'Finance & Accounting', 'code' => 'FIN', 'level' => 2, 'is_active' => true]);
        Department::create(['parent_department_id' => $finDiv->id, 'name' => 'Human Resources', 'code' => 'HR', 'level' => 2, 'is_active' => true]);
        Department::create(['parent_department_id' => $finDiv->id, 'name' => 'General Affairs', 'code' => 'GA', 'level' => 2, 'is_active' => true]);

        // Commercial
        Department::create(['parent_department_id' => $comDiv->id, 'name' => 'Sales & Marketing', 'code' => 'SLS', 'level' => 2, 'is_active' => true]);
        Department::create(['parent_department_id' => $comDiv->id, 'name' => 'Customer Support', 'code' => 'CS', 'level' => 2, 'is_active' => true]);
    }
}
