<?php

namespace Database\Factories;

use App\Models\Designation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Designation> */
class DesignationFactory extends Factory
{
    protected $model = Designation::class;

    public function definition(): array
    {
        return [
            'title'       => fake()->unique()->jobTitle() . ' ' . fake()->unique()->numberBetween(1, 9999),
            'level'       => fake()->numberBetween(1, 5),
            'description' => fake()->sentence(),
        ];
    }
}
