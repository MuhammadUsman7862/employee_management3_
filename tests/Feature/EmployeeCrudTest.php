<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateAsAdmin();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'first_name' => 'ali',
            'last_name' => 'khan',
            'email' => 'Ali.Khan@Example.com',
            'phone' => '03001234567',
            'date_of_birth' => '1998-04-12',
            'hire_date' => '2024-01-15',
            'salary' => 85000.5,
            'is_active' => 1,
            'address' => 'Wah Cantt',
            'department_id' => Department::factory()->create()->id,
            'designation_id' => Designation::factory()->create()->id,
        ], $override);
    }

    /* ---------------- CRUD ---------------- */

    public function test_index_page_lists_employees(): void
    {
        $employee = Employee::factory()->create();

        $this->get('/employees')
            ->assertOk()
            ->assertSee($employee->email);
    }

    public function test_employee_can_be_created(): void
    {
        $response = $this->post('/employees', $this->payload());

        $employee = Employee::firstOrFail();
        $response->assertRedirect(route('employees.show', $employee));

        $this->assertDatabaseHas('employees', ['email' => 'ali.khan@example.com']);
        $this->assertStringStartsWith('EMP-', $employee->employee_code);
    }

    public function test_employee_creation_is_validated(): void
    {
        $this->post('/employees', [])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'hire_date', 'salary', 'department_id', 'designation_id']);

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_email_must_be_unique(): void
    {
        Employee::factory()->create(['email' => 'taken@example.com']);

        $this->post('/employees', $this->payload(['email' => 'taken@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_employee_can_be_viewed(): void
    {
        $employee = Employee::factory()->create();

        $this->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee($employee->employee_code);
    }

    public function test_employee_can_be_updated(): void
    {
        $employee = Employee::factory()->create();

        $this->put(route('employees.update', $employee), $this->payload([
            'first_name' => 'sara',
            'email' => $employee->email, // same email is allowed for the same employee
            'department_id' => $employee->department_id,
            'designation_id' => $employee->designation_id,
            'is_active' => 0,
        ]))->assertRedirect(route('employees.show', $employee));

        $employee->refresh();
        $this->assertSame('Sara', $employee->first_name);
        $this->assertFalse($employee->is_active);
    }

    /* ---------------- Soft delete and restore ---------------- */

    public function test_employee_is_soft_deleted(): void
    {
        $employee = Employee::factory()->create();

        $this->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.index'));

        $this->assertSoftDeleted('employees', ['id' => $employee->id]);
        $this->assertNull(Employee::find($employee->id));
        $this->assertNotNull(Employee::withTrashed()->find($employee->id));
    }

    public function test_soft_deleted_employee_can_be_restored(): void
    {
        $employee = Employee::factory()->create();
        $employee->delete();

        $this->patch(route('employees.restore', $employee->id))
            ->assertRedirect(route('employees.index'));

        $this->assertNotSoftDeleted('employees', ['id' => $employee->id]);
        $this->assertNotNull(Employee::find($employee->id));
    }

    public function test_employee_can_be_permanently_deleted(): void
    {
        $employee = Employee::factory()->create();
        $employee->delete();

        $this->delete(route('employees.force-delete', $employee->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    /* ---------------- Search and filters ---------------- */

    public function test_search_by_name_and_email(): void
    {
        Employee::factory()->create(['first_name' => 'Zainab', 'last_name' => 'Malik', 'email' => 'zainab@example.com']);
        Employee::factory()->create(['first_name' => 'Bilal', 'last_name' => 'Raza', 'email' => 'bilal@example.com']);

        $this->assertSame(['Zainab'], Employee::search('zainab')->pluck('first_name')->all());
        $this->assertSame(['Zainab'], Employee::search('Zainab Malik')->pluck('first_name')->all());
        $this->assertSame(['Bilal'], Employee::search('bilal@example')->pluck('first_name')->all());
        $this->assertCount(2, Employee::search('')->get());
    }

    public function test_department_filter_scope(): void
    {
        $engineering = Department::factory()->create(['name' => 'Engineering']);
        $finance = Department::factory()->create(['name' => 'Finance']);

        Employee::factory()->create(['first_name' => 'Eng', 'department_id' => $engineering->id]);
        Employee::factory()->create(['first_name' => 'Fin', 'department_id' => $finance->id]);

        $this->assertSame(['Eng'], Employee::inDepartments($engineering->id)->pluck('first_name')->all());
    }

    public function test_listing_filters_work(): void
    {
        $department = Department::factory()->create();
        $inDept = Employee::factory()->create(['department_id' => $department->id]);
        $resigned = Employee::factory()->create(['employment_status' => 'resigned']);
        $trashed = Employee::factory()->create();
        $trashed->delete();

        $byDept = Employee::listing(['department_id' => $department->id]);
        $this->assertSame([$inDept->id], $byDept->pluck('id')->all());

        $this->assertSame([$resigned->id], Employee::listing(['status' => ['resigned']])->pluck('id')->all());
        $this->assertSame([$trashed->id], Employee::listing(['trashed' => 'only'])->pluck('id')->all());
        $this->assertCount(3, Employee::listing(['trashed' => 'with']));
    }

    public function test_search_works_from_the_index_page(): void
    {
        Employee::factory()->create(['first_name' => 'Hamza', 'last_name' => 'Tariq']);
        Employee::factory()->create(['first_name' => 'Noor', 'last_name' => 'Fatima']);

        $this->get('/employees?search=hamza')
            ->assertOk()
            ->assertSee('Hamza')
            ->assertDontSee('Noor');
    }

    /* ---------------- Casting, accessors, mutators ---------------- */

    public function test_attribute_casting(): void
    {
        $employee = Employee::factory()->create([
            'salary' => 50000,
            'hire_date' => '2024-02-01',
            'is_active' => 1,
        ])->fresh();

        $this->assertSame('50000.00', $employee->salary);
        $this->assertInstanceOf(Carbon::class, $employee->hire_date);
        $this->assertSame('2024-02-01', $employee->hire_date->format('Y-m-d'));
        $this->assertTrue($employee->is_active);
    }

    public function test_accessor_and_mutators(): void
    {
        $employee = Employee::factory()->create([
            'first_name' => '  usman ',
            'last_name' => 'ALI',
            'email' => '  USMAN@Example.COM ',
        ]);

        $this->assertSame('Usman Ali', $employee->full_name);
        $this->assertSame('usman@example.com', $employee->email);
    }

    public function test_mass_assignment_ignores_unlisted_columns(): void
    {
        $employee = Employee::factory()->create();
        $employee->fill(['id' => 9999, 'deleted_at' => now()]);

        $this->assertNotSame(9999, $employee->id);
        $this->assertNull($employee->deleted_at);
    }

    /* ---------------- Documents ---------------- */

    public function test_document_can_be_uploaded_and_deleted(): void
    {
        Storage::fake('public');
        $employee = Employee::factory()->create();

        $this->post(route('employees.documents.store', $employee), [
            'title' => 'CV',
            'file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $document = EmployeeDocument::firstOrFail();
        $this->assertSame($employee->id, $document->employee_id);
        Storage::disk('public')->assertExists($document->file_path);

        $this->delete(route('documents.destroy', $document))->assertRedirect();

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        Storage::disk('public')->assertMissing($document->file_path);
    }

    public function test_invalid_document_type_is_rejected(): void
    {
        Storage::fake('public');
        $employee = Employee::factory()->create();

        $this->post(route('employees.documents.store', $employee), [
            'title' => 'Bad',
            'file' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('file');
    }
}
