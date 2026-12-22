<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->role === null) {
                $user->forceFill(['role' => User::ROLE_EMPLOYEE])->save();
            }
        });
    }

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('test-password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->forceFill(['role' => User::ROLE_ADMIN])->save();
        });
    }

    public function forEmployee(Employee $employee): static
    {
        return $this->afterCreating(function (User $user) use ($employee): void {
            $user->forceFill(['employee_id' => $employee->id])->save();
        });
    }
}
