<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Project;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_relationship_types(): void
    {
        $this->assertInstanceOf(HasMany::class, (new Department)->employees());
        $this->assertInstanceOf(BelongsTo::class, (new Employee)->department());
        $this->assertInstanceOf(BelongsTo::class, (new Employee)->designation());
        $this->assertInstanceOf(HasMany::class, (new Employee)->documents());
        $this->assertInstanceOf(BelongsToMany::class, (new Employee)->projects());
        $this->assertInstanceOf(BelongsToMany::class, (new Project)->employees());
    }

    public function test_department_has_many_employees_and_employee_belongs_to_it(): void
    {
        $department = Department::factory()->create();
        $designation = Designation::factory()->create();
        Employee::factory()->count(3)->create([
            'department_id' => $department->id,
            'designation_id' => $designation->id,
        ]);

        $this->assertCount(3, $department->employees);

        $employee = $department->employees->first();
        $this->assertTrue($employee->department->is($department));
        $this->assertTrue($employee->designation->is($designation));
    }

    public function test_employee_has_many_documents(): void
    {
        $employee = Employee::factory()->create();
        EmployeeDocument::factory()->count(2)->create(['employee_id' => $employee->id]);

        $this->assertCount(2, $employee->documents);
    }

    public function test_many_to_many_with_pivot_fields(): void
    {
        $employee = Employee::factory()->create();
        $project = Project::factory()->create();

        $employee->projects()->attach($project->id, [
            'project_role' => 'Developer',
            'assigned_date' => '2026-03-01',
            'status' => 'active',
        ]);

        $pivot = $employee->fresh()->projects->first()->pivot;

        $this->assertSame('Developer', $pivot->project_role);
        $this->assertSame('active', $pivot->status);
        $this->assertInstanceOf(Carbon::class, $pivot->assigned_date);
        $this->assertSame('2026-03-01', $pivot->assigned_date->format('Y-m-d'));

        // Both directions work.
        $this->assertTrue($project->employees->first()->is($employee));
    }

    public function test_department_page_shows_all_its_employees(): void
    {
        $this->authenticateAsAdmin();

        $department = Department::factory()->create(['name' => 'Research Lab']);
        Employee::factory()->create(['first_name' => 'Hira', 'department_id' => $department->id]);
        Employee::factory()->create(['first_name' => 'Omar', 'department_id' => $department->id]);
        Employee::factory()->create(['first_name' => 'Outsider']);

        $this->get(route('departments.show', $department))
            ->assertOk()
            ->assertSee('Research Lab')
            ->assertSee('Hira')
            ->assertSee('Omar')
            ->assertDontSee('Outsider');
    }

    public function test_employee_details_page_shows_related_information(): void
    {
        $this->authenticateAsAdmin();

        $department = Department::factory()->create(['name' => 'Platform']);
        $designation = Designation::factory()->create(['title' => 'Staff Engineer']);
        $employee = Employee::factory()->create([
            'department_id' => $department->id,
            'designation_id' => $designation->id,
        ]);
        $mate = Employee::factory()->create(['first_name' => 'Teammate', 'last_name' => 'Person']);
        $project = Project::factory()->create(['name' => 'Apollo']);

        $employee->projects()->attach($project->id, ['project_role' => 'Lead', 'assigned_date' => '2026-01-10', 'status' => 'active']);
        $mate->projects()->attach($project->id, ['project_role' => 'Tester', 'assigned_date' => '2026-01-11', 'status' => 'active']);
        EmployeeDocument::factory()->create(['employee_id' => $employee->id, 'title' => 'Signed Contract']);

        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('Platform')
            ->assertSee('Staff Engineer')
            ->assertSee('Apollo')
            ->assertSee('Lead')
            ->assertSee('Teammate Person')
            ->assertSee('Signed Contract');
    }

    public function test_employee_listing_uses_eager_loading(): void
    {
        Employee::factory()->count(10)->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $employees = Employee::listing();
        $employees->each(fn ($e) => [$e->department->name, $e->designation->title]);

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        // count + select + departments + designations = 4 (without eager loading it would be 22+)
        $this->assertLessThanOrEqual(5, $count);
    }

    public function test_project_page_loads_nested_relations(): void
    {
        $employee = Employee::factory()->create();
        $project = Project::factory()->create();
        $employee->projects()->attach($project->id, ['project_role' => 'Analyst', 'assigned_date' => '2026-02-02', 'status' => 'active']);

        $loaded = Project::with(['employees.department', 'employees.designation'])->find($project->id);

        $this->assertTrue($loaded->employees->first()->relationLoaded('department'));
        $this->assertTrue($loaded->employees->first()->relationLoaded('designation'));
    }
}
