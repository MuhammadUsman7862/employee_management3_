<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateAsAdmin();
    }

    public function test_index_lists_and_searches_departments(): void
    {
        Department::factory()->create(['name' => 'Legal']);
        Department::factory()->create(['name' => 'Sales']);

        $this->get('/departments')->assertOk()->assertSee('Legal')->assertSee('Sales');
        $this->get('/departments?search=leg')->assertOk()->assertSee('Legal')->assertDontSee('Sales');
    }

    public function test_department_can_be_created(): void
    {
        $this->post('/departments', ['name' => 'Research', 'description' => 'R and D'])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', ['name' => 'Research']);
    }

    public function test_name_is_required_and_unique(): void
    {
        Department::factory()->create(['name' => 'Research']);

        $this->post('/departments', ['name' => ''])->assertSessionHasErrors('name');
        $this->post('/departments', ['name' => 'Research'])->assertSessionHasErrors('name');
    }

    public function test_department_can_be_updated(): void
    {
        $department = Department::factory()->create(['name' => 'Old']);

        $this->put(route('departments.update', $department), ['name' => 'New'])
            ->assertRedirect(route('departments.index'));

        $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'New']);
    }

    public function test_empty_department_can_be_deleted(): void
    {
        $department = Department::factory()->create();

        $this->delete(route('departments.destroy', $department))->assertRedirect(route('departments.index'));

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
    }

    public function test_department_with_employees_cannot_be_deleted(): void
    {
        $employee = Employee::factory()->create();

        $this->delete(route('departments.destroy', $employee->department_id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $employee->department_id]);
    }

    public function test_department_with_only_trashed_employees_cannot_be_deleted(): void
    {
        $employee = Employee::factory()->create();
        $employee->delete();

        $this->delete(route('departments.destroy', $employee->department_id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $employee->department_id]);
    }
}
