<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'first_name'     => fake()->firstName(),
            'last_name'      => fake()->lastName(),
            'email'          => fake()->unique()->safeEmail(),
            'phone'          => fake()->numerify('03#########'),
            'date_of_birth'  => fake()->dateTimeBetween('-50 years', '-22 years')->format('Y-m-d'),
            'hire_date'      => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'salary'         => fake()->randomFloat(2, 30000, 300000),
            'is_active'      => true,
            'employment_status' => 'active',
            'address'        => fake()->address(),
            'department_id'  => Department::factory(),
            'designation_id' => Designation::factory(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
