# BE18 - Advanced Employee Listing Module

This version adds a search, filter, sort and pagination page for employees.
It is a COMPLETE project folder: copy it over your project like before.

---------------------------------------------------------------------
## STEP-BY-STEP
---------------------------------------------------------------------

### Step 1 - Copy the files
Unzip, open the `ems` folder inside, and copy `app`, `database`, `resources`, `routes` and `tests`
into your project (merge and replace).

### Step 2 - Update the database
Your old data is only sample data, so the easiest way is:

    composer dump-autoload
    php artisan migrate:fresh --seed

This adds the new column `employment_status` and 3 indexes to the `employees` table, and creates
25 employees with different statuses and joining dates.

If you want to KEEP your current rows, run these instead:

    php artisan migrate
    php artisan db:seed --class=EmployeeStatusSeeder

(`EmployeeStatusSeeder` gives your existing employees random statuses and joining dates so the filters have data to show.)

### Step 3 - Run the tests
    php artisan test

### Step 4 - Try the page
    php artisan serve

Open http://127.0.0.1:8000/employees and try each item:

1. **Pagination**: change "Per page" to 10 / 25 / 50 and click the page numbers.
2. **Search**: type part of a name, email or employee code. Untick "Email" or "Employee code" to search only some fields.
3. **Department filter**: hold Ctrl and pick two departments. You get employees from either one (OR).
4. **Designation filter**: same idea.
5. **Employment status**: tick two boxes, for example Probation and On leave.
6. **Joining date**: set From and To (the To date is included).
7. **Combine**: use search + department + status + dates together. Different filters are combined with AND.
8. **Sort**: click the column titles Name, Department, Joined. Click again to reverse. Or use the Sort by / Order lists.
9. **Keep filters**: apply some filters, go to page 2, then 3. The filters stay. Open an employee and use the browser Back button: filters are still in the URL.
10. **Validation**: edit the URL by hand, for example `/employees?sort=salary` or `?joined_to=abc`. You are sent back to the clean list with an error message.

### Step 5 - Look at the URL
After you click "Apply filters" the address bar looks like this:

    /employees?search=ali&search_in[]=name&department_id[]=1&department_id[]=3&status[]=on_leave&joined_from=2023-01-01&sort=name&direction=asc&per_page=10

The whole state of the page is in the URL, so you can bookmark it or send it to someone.

---------------------------------------------------------------------
## HOW EACH REQUIREMENT IS COVERED
---------------------------------------------------------------------

| # | Requirement | Where |
|---|-------------|-------|
| 1 | Pagination | `Employee::listing()` uses `paginate()`; view uses `$employees->links()` |
| 2 | Search by name, email, code | `scopeSearch()` with the `search_in[]` choice |
| 3 | Filters: department, designation, employment status, joining date range | `scopeInDepartments`, `scopeWithDesignations`, `scopeWithStatuses`, `scopeJoinedBetween` |
| 4 | Sorting by name, joining date, department | `scopeSortBy()` |
| 5 | Combine filters | `scopeFilter()` chains them: all of them must match (AND) |
| 6 | Several values for one filter, OR logic | `whereIn()`: `department_id[]=1&department_id[]=3` means department 1 OR 3 |
| 7 | `when()` | `scopeFilter()`, `scopeJoinedBetween()`, `scopeSearch()` and `listing()` |
| 8 | Reusable local scopes | all the `scope...` methods in `Employee` |
| 9 | Eager loading | `with(['department:id,name', 'designation:id,title'])` and `withCount('projects')` |
| 10 | Avoid unnecessary queries | see the list below |
| 11 | Validate parameters | `app/Http/Requests/EmployeeIndexRequest.php` |
| 12 | Keep filters in page links | `->withQueryString()` in `listing()`; sort links use `fullUrlWithQuery()` |

---------------------------------------------------------------------
## THE KEY IDEAS
---------------------------------------------------------------------

### AND between filters, OR inside one filter
- Different filters narrow the result: department AND status AND date.
- Several values of the SAME filter widen it: department 1 OR department 3.

Generated SQL for: search "hira", departments 1 and 3, statuses on_leave and probation, joined in 2023

    select employees.*, (select count(*) from projects inner join employee_project ... ) as projects_count
    from employees
    where (first_name like '%hira%' or last_name like '%hira%' or email like '%hira%' or employee_code like '%hira%')
      and department_id in (1, 3)
      and employment_status in ('on_leave', 'probation')
      and hire_date >= '2023-01-01' and hire_date < '2024-01-01'
      and employees.deleted_at is null
    order by first_name asc, last_name asc, id asc
    limit 10 offset 0

Look at how `or` is only inside the brackets for search, and `in (...)` is the OR for the lists.

### when() builds the query step by step
    $query->when(filled($filters['search'] ?? null), fn ($q) => $q->search($filters['search']))
          ->when(! empty($filters['department_id']), fn ($q) => $q->inDepartments($filters['department_id']))

If the filter is empty, the line adds nothing. No if/else blocks and no half-built queries.

### Local scopes
A method named `scopeSomething` becomes `->something()` on the model query. Small named pieces can be reused and combined:

    Employee::inDepartments([1, 3])->withStatuses('active')->joinedBetween('2023-01-01', null)->get();

### Sorting by department without a join
    ->orderBy(Department::query()->select('name')->whereColumn('departments.id', 'employees.department_id'), 'asc')

A small sub-query gives the department name for each employee row, so there is no join, no duplicate columns and no raw SQL.
Only `name`, `joining_date` and `department` are accepted (a whitelist), so a user cannot sort by any other column.
The final `orderBy('id')` makes the order stable. Without it, rows with the same name could jump between pages.

### Validation
`EmployeeIndexRequest` checks every parameter: types, allowed values, date order, max lengths, and that selected
department / designation ids really exist (ONE query for all ids together, not one per id).
If something is wrong you are redirected to the clean list with the messages. Unknown parameters are ignored.

### Keeping filters in the links
`->withQueryString()` copies the current query string (arrays included) into every pagination link.
The filter form uses GET and has no `page` field, so applying new filters starts again from page 1.

---------------------------------------------------------------------
## HOW UNNECESSARY QUERIES ARE AVOIDED
---------------------------------------------------------------------
1. `with()` loads departments and designations for the whole page in 2 queries, not 2 per row (no N+1).
2. `with('department:id,name')` loads only the 2 columns the page needs.
3. `withCount('projects')` is a sub-query inside the main query: zero extra queries.
4. The four count cards were removed from this page. "Showing 1 to 10 of 25" uses the total the paginator already has.
5. The dropdowns load only `id` and `name` / `title`.
6. Validation checks all selected ids with one query.
7. Indexes (migration) on `hire_date`, `employment_status` and `first_name + last_name` help the filters and sorting.
   The foreign key columns `department_id` and `designation_id` are indexed by MySQL automatically.
8. The end date uses `hire_date < next day` instead of `date(hire_date) <= ...`, so MySQL can use the index.

Total for one page: 6 queries (count, employees, departments, designations, two dropdown lists), whether you have 10 or 10,000 employees.
Two tests prove this: one counts queries, one turns on `Model::preventLazyLoading()` and loads the page.

---------------------------------------------------------------------
## WHAT TO LOOK AT IN HEIDISQL
---------------------------------------------------------------------
- Table `employees`, Data tab: the new `employment_status` column.
- Table `employees`, Indexes tab: `employees_employment_status_index`, `employees_hire_date_index`, `employees_first_name_last_name_index`.
- Query tab: run the SQL from this guide, then put the word `EXPLAIN` in front of it to see which index MySQL uses:

      explain select * from employees where employment_status in ('on_leave','probation') and deleted_at is null;

---------------------------------------------------------------------
## TRY IT IN TINKER
---------------------------------------------------------------------
    php artisan tinker

    use App\Models\Employee;

    Employee::inDepartments([1, 3])->toSql();
    Employee::search('ali', ['name'])->toSql();
    Employee::withStatuses(['on_leave', 'probation'])->joinedBetween('2023-01-01', '2023-12-31')->count();
    Employee::filter(['department_id' => [1, 2], 'status' => ['active']])->sortBy('department', 'desc')->toSql();
    Employee::listing(['search' => 'a', 'sort' => 'joining_date', 'direction' => 'desc'], 5)->pluck('first_name');

---------------------------------------------------------------------
## NOTES ABOUT "STATUS"
---------------------------------------------------------------------
The employee now has two different fields:
- `employment_status`: active, probation, on leave or resigned (HR state). This is what the list filters by.
- `is_active` ("Account enabled"): can the person use the system. It is still on the employee form.
