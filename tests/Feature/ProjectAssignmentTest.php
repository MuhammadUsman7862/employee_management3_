<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateAsAdmin();
    }

    private function assignmentData(array $override = []): array
    {
        return array_merge([
            'project_role' => 'Developer',
            'assigned_date' => '2026-04-01',
            'status' => 'active',
        ], $override);
    }

    /* ---------------- Project CRUD ---------------- */

    public function test_project_can_be_created_updated_and_deleted(): void
    {
        $this->post('/projects', ['name' => 'Atlas', 'status' => 'planned'])->assertRedirect();
        $project = Project::where('name', 'Atlas')->firstOrFail();

        $this->put(route('projects.update', $project), ['name' => 'Atlas 2', 'status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Atlas 2', 'status' => 'active']);

        $this->delete(route('projects.destroy', $project))->assertRedirect(route('projects.index'));
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_project_validation(): void
    {
        Project::factory()->create(['name' => 'Taken']);

        $this->post('/projects', ['name' => '', 'status' => 'planned'])->assertSessionHasErrors('name');
        $this->post('/projects', ['name' => 'Taken', 'status' => 'planned'])->assertSessionHasErrors('name');
        $this->post('/projects', ['name' => 'New', 'status' => 'nonsense'])->assertSessionHasErrors('status');
        $this->post('/projects', ['name' => 'New', 'status' => 'active', 'start_date' => '2026-05-01', 'end_date' => '2026-04-01'])
            ->assertSessionHasErrors('end_date');
    }

    public function test_project_page_lists_assigned_employees(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create(['first_name' => 'Kamran']);
        $project->employees()->attach($employee->id, $this->assignmentData(['project_role' => 'Architect']));

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Kamran')
            ->assertSee('Architect');
    }

    /* ---------------- Assignments ---------------- */

    public function test_employee_can_be_assigned_to_a_project(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();

        $this->post(route('projects.assignments.store', $project), $this->assignmentData(['employee_id' => $employee->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('employee_project', [
            'employee_id' => $employee->id,
            'project_id' => $project->id,
            'project_role' => 'Developer',
            'status' => 'active',
        ]);
    }

    public function test_project_can_be_assigned_from_the_employee_page(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();

        $this->post(route('employees.assignments.store', $employee), $this->assignmentData(['project_id' => $project->id, 'project_role' => 'Tester']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('employee_project', ['employee_id' => $employee->id, 'project_id' => $project->id, 'project_role' => 'Tester']);
    }

    public function test_same_employee_cannot_be_assigned_twice(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();
        $payload = $this->assignmentData(['employee_id' => $employee->id]);

        $this->post(route('projects.assignments.store', $project), $payload);
        $this->post(route('projects.assignments.store', $project), $payload)->assertSessionHas('error');

        $this->assertDatabaseCount('employee_project', 1);
    }

    public function test_assignment_validation(): void
    {
        $project = Project::factory()->create();

        $this->post(route('projects.assignments.store', $project), [])
            ->assertSessionHasErrors(['employee_id', 'project_role', 'assigned_date', 'status']);
    }

    public function test_trashed_employee_cannot_be_assigned(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();
        $employee->delete();

        $this->post(route('projects.assignments.store', $project), $this->assignmentData(['employee_id' => $employee->id]))
            ->assertSessionHasErrors('employee_id');
    }

    public function test_assignment_status_can_be_updated(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();
        $project->employees()->attach($employee->id, $this->assignmentData());

        $this->patch(route('projects.assignments.update', [$project, $employee]), ['status' => 'completed'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('employee_project', [
            'employee_id' => $employee->id,
            'project_id' => $project->id,
            'status' => 'completed',
            'project_role' => 'Developer',
        ]);
    }

    public function test_assignment_can_be_removed_without_deleting_employee_or_project(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();
        $project->employees()->attach($employee->id, $this->assignmentData());

        $this->delete(route('projects.assignments.destroy', [$project, $employee]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('employee_project', ['employee_id' => $employee->id, 'project_id' => $project->id]);
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_deleting_a_project_removes_its_assignments(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();
        $project->employees()->attach($employee->id, $this->assignmentData());

        $project->delete();

        $this->assertDatabaseCount('employee_project', 0);
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    public function test_soft_deleted_employee_is_hidden_from_project_team(): void
    {
        $project = Project::factory()->create();
        $employee = Employee::factory()->create();
        $project->employees()->attach($employee->id, $this->assignmentData());

        $employee->delete();

        $this->assertCount(0, $project->fresh()->employees);
    }
}
