<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $departments = collect(['Engineering', 'Human Resources', 'Finance', 'Marketing', 'Operations'])
            ->map(fn ($name) => Department::create(['name' => $name, 'description' => "$name department"]));

        $designations = collect([
            ['Intern', 1], ['Junior Engineer', 2], ['Senior Engineer', 3],
            ['Team Lead', 4], ['Manager', 5], ['Accountant', 2],
        ])->map(fn ($d) => Designation::create(['title' => $d[0], 'level' => $d[1]]));

        Employee::factory(25)
            ->state(fn () => [
                'department_id'  => $departments->random()->id,
                'designation_id' => $designations->random()->id,
                'employment_status' => Employee::EMPLOYMENT_STATUSES[array_rand(Employee::EMPLOYMENT_STATUSES)],
                'hire_date'      => now()->subDays(rand(10, 1500))->toDateString(),
            ])
            ->create();

        // A few soft-deleted employees so you can practise restoring.
        Employee::inRandomOrder()->take(3)->get()->each->delete();

        $this->call(ProjectSeeder::class);
    }
}
