<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

/** Gives EXISTING employees different statuses and joining dates, so the filters have something to show. */
class EmployeeStatusSeeder extends Seeder
{
    public function run(): void
    {
        Employee::all()->each(function (Employee $employee) {
            $employee->update([
                'employment_status' => Employee::EMPLOYMENT_STATUSES[array_rand(Employee::EMPLOYMENT_STATUSES)],
                'hire_date'         => now()->subDays(rand(10, 1500))->toDateString(),
            ]);
        });
    }
}
