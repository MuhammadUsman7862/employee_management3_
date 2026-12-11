<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeListingTest extends TestCase
{
    use RefreshDatabase;

    private Department $engineering;
    private Department $hr;
    private Department $finance;
    private Designation $developer;
    private Designation $manager;
    private Designation $analyst;

    protected function setUp(): void
    {
        parent::setUp();

        $this->engineering = Department::factory()->create(['name' => 'Engineering']);
        $this->hr          = Department::factory()->create(['name' => 'Human Resources']);
        $this->finance     = Department::factory()->create(['name' => 'Finance']);

        $this->developer = Designation::factory()->create(['title' => 'Developer']);
        $this->manager   = Designation::factory()->create(['title' => 'Manager']);
        $this->analyst   = Designation::factory()->create(['title' => 'Analyst']);
    }

    private function employee(array $attributes = []): Employee
    {
        static $number = 0;
        $number++;

        return Employee::factory()->create(array_merge([
            'department_id'  => $this->engineering->id,
            'designation_id' => $this->developer->id,
            'email'          => "person{$number}@example.com",
            'employee_code'  => 'EMP-T' . str_pad((string) $number, 5, '0', STR_PAD_LEFT),
        ], $attributes));
    }

    /** ids of all employees that match the filters (50 per page so one page is enough) */
    private function ids(array $filters): array
    {
        return Employee::listing($filters, 50)->pluck('id')->all();
    }

    /* ---------------- 1. Pagination ---------------- */

    public function test_employees_are_paginated(): void
    {
        foreach (range(1, 15) as $i) {
            $this->employee();
        }

        $page = Employee::listing([], 10);
        $this->assertSame(15, $page->total());
        $this->assertCount(10, $page->items());
        $this->assertSame(2, $page->lastPage());

        $this->get('/employees?page=2')
            ->assertOk()
            ->assertViewHas('employees', fn ($p) => $p->count() === 5 && $p->currentPage() === 2);

        $this->get('/employees?per_page=25')
            ->assertViewHas('employees', fn ($p) => $p->count() === 15 && $p->perPage() === 25);
    }

    /* ---------------- 2. Search ---------------- */

    public function test_search_by_name_email_and_employee_code(): void
    {
        $sana  = $this->employee(['first_name' => 'Sana', 'last_name' => 'Khan', 'email' => 'sana.k@example.com', 'employee_code' => 'EMP-ALPHA1']);
        $bilal = $this->employee(['first_name' => 'Bilal', 'last_name' => 'Raza', 'email' => 'bilal@mail.com', 'employee_code' => 'EMP-BRAVO2']);

        $this->assertSame([$sana->id], $this->ids(['search' => 'sana']));
        $this->assertSame([$sana->id], $this->ids(['search' => 'Sana Khan']));
        $this->assertSame([$bilal->id], $this->ids(['search' => 'bilal@mail']));
        $this->assertSame([$bilal->id], $this->ids(['search' => 'BRAVO2']));
        $this->assertSame([], $this->ids(['search' => 'nobody']));
    }

    public function test_search_can_be_limited_to_chosen_fields(): void
    {
        $sana = $this->employee(['first_name' => 'Sana', 'last_name' => 'Khan', 'email' => 'sana.k@example.com', 'employee_code' => 'EMP-ALPHA1']);

        $this->assertSame([], $this->ids(['search' => 'ALPHA1', 'search_in' => ['name']]));
        $this->assertSame([$sana->id], $this->ids(['search' => 'ALPHA1', 'search_in' => ['code']]));
        $this->assertSame([$sana->id], $this->ids(['search' => 'sana', 'search_in' => ['email']]));
        $this->assertSame([], $this->ids(['search' => 'sana', 'search_in' => ['code']]));
    }

    public function test_empty_filters_are_ignored(): void
    {
        $this->employee();
        $this->employee();

        $this->assertCount(2, $this->ids(['search' => '', 'department_id' => [], 'status' => [], 'joined_from' => null]));
    }

    /* ---------------- 3 and 6. Filters, with OR inside one filter ---------------- */

    public function test_department_filter_accepts_several_values_with_or(): void
    {
        $inEngineering = $this->employee(['department_id' => $this->engineering->id]);
        $inHr          = $this->employee(['department_id' => $this->hr->id]);
        $inFinance     = $this->employee(['department_id' => $this->finance->id]);

        $this->assertEqualsCanonicalizing(
            [$inEngineering->id, $inHr->id],
            $this->ids(['department_id' => [$this->engineering->id, $this->hr->id]])
        );
        $this->assertSame([$inFinance->id], $this->ids(['department_id' => [$this->finance->id]]));
    }

    public function test_designation_filter_accepts_several_values_with_or(): void
    {
        $dev     = $this->employee(['designation_id' => $this->developer->id]);
        $manager = $this->employee(['designation_id' => $this->manager->id]);
        $analyst = $this->employee(['designation_id' => $this->analyst->id]);

        $this->assertEqualsCanonicalizing(
            [$dev->id, $manager->id],
            $this->ids(['designation_id' => [$this->developer->id, $this->manager->id]])
        );
        $this->assertSame([$analyst->id], $this->ids(['designation_id' => [$this->analyst->id]]));
    }

    public function test_employment_status_filter_accepts_several_values_with_or(): void
    {
        $active    = $this->employee(['employment_status' => 'active']);
        $probation = $this->employee(['employment_status' => 'probation']);
        $onLeave   = $this->employee(['employment_status' => 'on_leave']);
        $resigned  = $this->employee(['employment_status' => 'resigned']);

        $this->assertEqualsCanonicalizing([$probation->id, $onLeave->id], $this->ids(['status' => ['probation', 'on_leave']]));
        $this->assertSame([$resigned->id], $this->ids(['status' => ['resigned']]));
        $this->assertCount(4, $this->ids(['status' => Employee::EMPLOYMENT_STATUSES]));
    }

    public function test_joining_date_range_is_inclusive(): void
    {
        $old = $this->employee(['hire_date' => '2020-01-10']);
        $mid = $this->employee(['hire_date' => '2022-06-15']);
        $new = $this->employee(['hire_date' => '2024-03-01']);

        $this->assertEqualsCanonicalizing([$mid->id, $new->id], $this->ids(['joined_from' => '2022-01-01']));
        $this->assertEqualsCanonicalizing([$old->id, $mid->id], $this->ids(['joined_to' => '2022-06-15']));
        $this->assertSame([$mid->id], $this->ids(['joined_from' => '2022-06-15', 'joined_to' => '2022-06-15']));
        $this->assertEqualsCanonicalizing([$old->id, $mid->id, $new->id], $this->ids(['joined_from' => '2020-01-01', 'joined_to' => '2024-12-31']));
    }

    /* ---------------- 5. Combined filters (AND between different filters) ---------------- */

    public function test_multiple_filters_can_be_combined(): void
    {
        $match = $this->employee(['first_name' => 'Hira', 'department_id' => $this->engineering->id, 'employment_status' => 'on_leave', 'hire_date' => '2023-05-05']);

        $this->employee(['first_name' => 'Hira', 'department_id' => $this->hr->id, 'employment_status' => 'on_leave', 'hire_date' => '2023-05-05']);     // wrong department
        $this->employee(['first_name' => 'Hira', 'department_id' => $this->engineering->id, 'employment_status' => 'active', 'hire_date' => '2023-05-05']); // wrong status
        $this->employee(['first_name' => 'Hira', 'department_id' => $this->engineering->id, 'employment_status' => 'on_leave', 'hire_date' => '2019-01-01']); // wrong date
        $this->employee(['first_name' => 'Omar', 'department_id' => $this->engineering->id, 'employment_status' => 'on_leave', 'hire_date' => '2023-05-05']); // wrong name

        $this->assertSame([$match->id], $this->ids([
            'search'        => 'hira',
            'department_id' => [$this->engineering->id, $this->finance->id],
            'status'        => ['on_leave', 'probation'],
            'joined_from'   => '2023-01-01',
            'joined_to'     => '2023-12-31',
        ]));
    }

    /* ---------------- 4. Sorting ---------------- */

    public function test_sort_by_name(): void
    {
        $zara      = $this->employee(['first_name' => 'Zara', 'last_name' => 'Ali']);
        $adamZane  = $this->employee(['first_name' => 'Adam', 'last_name' => 'Zane']);
        $adamBrown = $this->employee(['first_name' => 'Adam', 'last_name' => 'Brown']);

        $this->assertSame([$adamBrown->id, $adamZane->id, $zara->id], $this->ids(['sort' => 'name', 'direction' => 'asc']));
        $this->assertSame([$zara->id, $adamZane->id, $adamBrown->id], $this->ids(['sort' => 'name', 'direction' => 'desc']));
        $this->assertSame([$adamBrown->id, $adamZane->id, $zara->id], $this->ids([])); // default
    }

    public function test_sort_by_joining_date(): void
    {
        $old = $this->employee(['hire_date' => '2020-01-10']);
        $mid = $this->employee(['hire_date' => '2022-06-15']);
        $new = $this->employee(['hire_date' => '2024-03-01']);

        $this->assertSame([$old->id, $mid->id, $new->id], $this->ids(['sort' => 'joining_date', 'direction' => 'asc']));
        $this->assertSame([$new->id, $mid->id, $old->id], $this->ids(['sort' => 'joining_date', 'direction' => 'desc']));
    }

    public function test_sort_by_department_name(): void
    {
        $charlie = $this->employee(['first_name' => 'Charlie', 'department_id' => $this->engineering->id]);
        $bravo   = $this->employee(['first_name' => 'Bravo', 'department_id' => $this->finance->id]);
        $alpha   = $this->employee(['first_name' => 'Alpha', 'department_id' => $this->hr->id]);

        // Engineering, Finance, Human Resources
        $this->assertSame([$charlie->id, $bravo->id, $alpha->id], $this->ids(['sort' => 'department', 'direction' => 'asc']));
        $this->assertSame([$alpha->id, $bravo->id, $charlie->id], $this->ids(['sort' => 'department', 'direction' => 'desc']));
    }

    public function test_unknown_sort_value_falls_back_to_name(): void
    {
        $b = $this->employee(['first_name' => 'Bbb']);
        $a = $this->employee(['first_name' => 'Aaa']);

        $this->assertSame([$a->id, $b->id], $this->ids(['sort' => 'salary; drop table employees', 'direction' => 'sideways']));
    }

    /* ---------------- 11. Validation ---------------- */

    public function test_invalid_filters_send_the_person_back_with_errors(): void
    {
        $bad = [
            'sort'          => ['sort' => 'salary'],
            'direction'     => ['direction' => 'up'],
            'per_page'      => ['per_page' => 7],
            'department_id' => ['department_id' => 3],                       // must be a list
            'department_id ' => ['department_id' => [999999]],                // does not exist
            'designation_id' => ['designation_id' => [999999]],
            'status.0'      => ['status' => ['retired']],
            'joined_from'   => ['joined_from' => 'not-a-date'],
            'joined_to'     => ['joined_from' => '2024-05-01', 'joined_to' => '2024-01-01'],
            'search'        => ['search' => str_repeat('a', 101)],
            'trashed'       => ['trashed' => 'all'],
            'search_in.0'   => ['search_in' => ['phone']],
        ];

        foreach ($bad as $errorKey => $query) {
            $this->get(route('employees.index', $query))
                ->assertRedirect(route('employees.index'))
                ->assertSessionHasErrors(trim($errorKey));
        }
    }

    public function test_valid_filters_are_accepted_and_unknown_parameters_are_ignored(): void
    {
        $this->get(route('employees.index', [
            'search'         => 'ali',
            'search_in'      => ['name', 'email', 'code'],
            'department_id'  => [$this->engineering->id, $this->hr->id],
            'designation_id' => [$this->developer->id],
            'status'         => ['active', 'probation'],
            'joined_from'    => '2020-01-01',
            'joined_to'      => '2030-01-01',
            'sort'           => 'department',
            'direction'      => 'desc',
            'per_page'       => 25,
            'trashed'        => 'with',
            'something_else' => 'ignored',
        ]))->assertOk()->assertSessionHasNoErrors();
    }

    /* ---------------- 12. Filters are kept in the pagination links ---------------- */

    public function test_filters_are_preserved_when_moving_between_pages(): void
    {
        foreach (range(1, 12) as $i) {
            $this->employee(['department_id' => $this->engineering->id, 'employment_status' => 'active']);
        }
        $this->employee(['department_id' => $this->hr->id]); // must never appear

        $response = $this->get(route('employees.index', [
            'department_id' => [$this->engineering->id],
            'status'        => ['active'],
            'sort'          => 'name',
            'direction'     => 'desc',
        ]))->assertOk();

        $next = $response->viewData('employees')->nextPageUrl();
        $this->assertNotNull($next);

        parse_str((string) parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame([(string) $this->engineering->id], $query['department_id']);
        $this->assertSame(['active'], $query['status']);
        $this->assertSame('name', $query['sort']);
        $this->assertSame('desc', $query['direction']);
        $this->assertSame('2', $query['page']);

        // Following the link gives page 2 of the SAME filtered list.
        $this->get($next)
            ->assertOk()
            ->assertViewHas('employees', fn ($p) => $p->currentPage() === 2 && $p->count() === 2 && $p->total() === 12);
    }

    public function test_selected_filters_are_passed_back_to_the_form(): void
    {
        $this->get(route('employees.index', ['department_id' => [$this->hr->id], 'search' => 'sana']))
            ->assertViewHas('filters', fn ($f) => $f['department_id'] == [(string) $this->hr->id] && $f['search'] === 'sana');
    }

    /* ---------------- 9 and 10. Eager loading and number of queries ---------------- */

    public function test_page_runs_the_same_number_of_queries_however_many_employees_there_are(): void
    {
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('employees.index'))->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };

        foreach (range(1, 3) as $i) {
            $this->employee(['department_id' => $this->hr->id, 'designation_id' => $this->manager->id]);
        }
        $few = $countQueries();

        foreach (range(1, 20) as $i) {
            $this->employee();
        }
        $many = $countQueries();

        $this->assertSame($few, $many);
        // count + employees + departments + designations + the two dropdown lists
        $this->assertLessThanOrEqual(6, $many);
    }

    public function test_page_never_loads_relations_lazily(): void
    {
        foreach (range(1, 12) as $i) {
            $this->employee();
        }

        Model::preventLazyLoading();

        try {
            $this->get(route('employees.index', ['sort' => 'department', 'status' => ['active']]))->assertOk();
            $this->get(route('employees.index', ['trashed' => 'with', 'page' => 2]))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    /* ---------------- Employment status on the form ---------------- */

    public function test_employment_status_can_be_set_and_defaults_to_active(): void
    {
        $payload = [
            'first_name'     => 'Nida',
            'last_name'      => 'Shah',
            'email'          => 'nida@example.com',
            'hire_date'      => '2025-01-01',
            'salary'         => 50000,
            'department_id'  => $this->engineering->id,
            'designation_id' => $this->developer->id,
        ];

        $this->post('/employees', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employees', ['email' => 'nida@example.com', 'employment_status' => 'active']);

        $this->post('/employees', array_merge($payload, ['email' => 'nida2@example.com', 'employment_status' => 'probation']));
        $this->assertDatabaseHas('employees', ['email' => 'nida2@example.com', 'employment_status' => 'probation']);

        $this->post('/employees', array_merge($payload, ['email' => 'nida3@example.com', 'employment_status' => 'retired']))
            ->assertSessionHasErrors('employment_status');
    }
}
