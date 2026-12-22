<?php

namespace Tests\Feature;

use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignationCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateAsAdmin();
    }

    public function test_index_lists_and_searches_designations(): void
    {
        Designation::factory()->create(['title' => 'Architect']);
        Designation::factory()->create(['title' => 'Clerk']);

        $this->get('/designations')->assertOk()->assertSee('Architect')->assertSee('Clerk');
        $this->get('/designations?search=arch')->assertOk()->assertSee('Architect')->assertDontSee('Clerk');
    }

    public function test_designation_can_be_created(): void
    {
        $this->post('/designations', ['title' => 'Director', 'level' => 5])
            ->assertRedirect(route('designations.index'));

        $this->assertDatabaseHas('designations', ['title' => 'Director', 'level' => 5]);
    }

    public function test_validation_rules(): void
    {
        Designation::factory()->create(['title' => 'Director']);

        $this->post('/designations', ['title' => '', 'level' => 3])->assertSessionHasErrors('title');
        $this->post('/designations', ['title' => 'Director', 'level' => 3])->assertSessionHasErrors('title');
        $this->post('/designations', ['title' => 'New', 'level' => 99])->assertSessionHasErrors('level');
    }

    public function test_designation_can_be_updated(): void
    {
        $designation = Designation::factory()->create(['title' => 'Old']);

        $this->put(route('designations.update', $designation), ['title' => 'New', 'level' => 2])
            ->assertRedirect(route('designations.index'));

        $this->assertDatabaseHas('designations', ['id' => $designation->id, 'title' => 'New']);
    }

    public function test_unused_designation_can_be_deleted(): void
    {
        $designation = Designation::factory()->create();

        $this->delete(route('designations.destroy', $designation))->assertRedirect(route('designations.index'));

        $this->assertDatabaseMissing('designations', ['id' => $designation->id]);
    }

    public function test_designation_in_use_cannot_be_deleted(): void
    {
        $employee = Employee::factory()->create();

        $this->delete(route('designations.destroy', $employee->designation_id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('designations', ['id' => $employee->designation_id]);
    }
}
