<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateUserAccount extends Command
{
    protected $signature = 'ems:create-user
        {--employee-id= : Link the account to an existing active employee}
        {--admin : Create an administrator account}';

    protected $description = 'Create an employee portal or administrator login';

    public function handle(): int
    {
        $employeeId = $this->option('employee-id');
        $isAdmin = (bool) $this->option('admin');

        if ($isAdmin && $employeeId) {
            $this->error('Administrator accounts cannot be linked to an employee record.');

            return self::FAILURE;
        }

        if (! $isAdmin && ! $employeeId) {
            $this->error('Provide --employee-id for an employee account, or use --admin.');

            return self::FAILURE;
        }

        $employee = $employeeId ? Employee::query()->find((int) $employeeId) : null;

        if ($employeeId && (! $employee || ! $employee->is_active)) {
            $this->error('The employee does not exist or is inactive.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Name'));
        $email = Str::lower(trim((string) $this->ask('Email')));
        $password = (string) $this->secret('Password (minimum 12 characters)');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if ($password !== $passwordConfirmation) {
            $this->error('The password confirmation does not match.');

            return self::FAILURE;
        }

        if ($employee && Str::lower($employee->email) !== $email) {
            $this->error('The account email must match the employee record email.');

            return self::FAILURE;
        }

        if ($employee && User::query()->where('employee_id', $employee->id)->exists()) {
            $this->error('This employee already has a portal account.');

            return self::FAILURE;
        }

        $user = new User;
        $user->employee_id = $employee?->id;
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->role = $isAdmin ? User::ROLE_ADMIN : User::ROLE_EMPLOYEE;
        $user->save();

        $this->info('User account created successfully.');

        return self::SUCCESS;
    }
}
