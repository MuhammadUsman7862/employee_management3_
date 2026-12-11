<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name'        => 'Project ' . fake()->unique()->words(2, true) . ' ' . fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->sentence(),
            'start_date'  => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'end_date'    => null,
            'status'      => 'active',
        ];
    }
}
