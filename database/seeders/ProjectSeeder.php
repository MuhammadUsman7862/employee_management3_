<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $employees = Employee::all();

        if ($employees->isEmpty()) {
            return;
        }

        $roles = ['Developer', 'Tester', 'Designer', 'Team Lead', 'Analyst', 'Project Manager'];

        collect(['Website Redesign', 'Mobile App', 'Payroll System', 'Data Migration', 'HR Portal', 'Cloud Move'])
            ->each(function (string $name) use ($employees, $roles) {
                $project = Project::firstOrCreate(
                    ['name' => $name],
                    [
                        'description' => "$name project",
                        'start_date'  => now()->subMonths(rand(1, 6))->toDateString(),
                        'status'      => 'active',
                    ]
                );

                $employees->random(min(6, $employees->count()))->each(function (Employee $employee) use ($project, $roles) {
                    $project->employees()->syncWithoutDetaching([
                        $employee->id => [
                            'project_role'  => $roles[array_rand($roles)],
                            'assigned_date' => now()->subDays(rand(1, 90))->toDateString(),
                            'status'        => 'active',
                        ],
                    ]);
                });
            });
    }
}
