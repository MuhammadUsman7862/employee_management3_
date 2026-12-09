<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmployeeDocument> */
class EmployeeDocumentFactory extends Factory
{
    protected $model = EmployeeDocument::class;

    public function definition(): array
    {
        return [
            'employee_id'   => Employee::factory(),
            'title'         => fake()->words(2, true),
            'original_name' => 'file.pdf',
            'file_path'     => 'employee-documents/test/file.pdf',
            'file_type'     => 'pdf',
            'file_size'     => 2048,
        ];
    }
}
