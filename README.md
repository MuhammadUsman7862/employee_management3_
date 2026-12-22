# BE16 - Employee Management System with Eloquent ORM

This package replaces raw SQL / Query Builder code with Eloquent models.
It is a set of files you copy into a Laravel project (Laravel 10, 11 or 12, PHP 8.2+).

---------------------------------------------------------------------
## STEP-BY-STEP GUIDE
---------------------------------------------------------------------

### Step 1 - Get a Laravel project
Use your existing Employee Management System project.
If you want a clean one to test with:

    composer create-project laravel/laravel ems
    cd ems

### Step 2 - Copy the files
Unzip this package and copy its folders (`app`, `database`, `resources`, `routes`, `tests`)
into your project root. Choose "merge" and "replace" when asked.

Files that REPLACE a default Laravel file (back up yours first if you changed them):
- `routes/web.php`
- `app/Providers/AppServiceProvider.php`  (turns on Bootstrap pagination)
- `database/seeders/DatabaseSeeder.php`

### Step 3 - Set up the database
Open `.env` and set your database. MySQL example:

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=ems
    DB_USERNAME=root
    DB_PASSWORD=

Create an empty database named `ems` first.
(SQLite also works: `DB_CONNECTION=sqlite` and delete the other DB_ lines.)

### Step 4 - Run the migrations
    php artisan migrate

This creates the EMS tables, including `users` for administrator and employee portal accounts.

If you already have these tables from the old version and it is only test data, run:

    php artisan migrate:fresh

If you must keep your data, do NOT run the files above. Instead create one small migration:

    php artisan make:migration add_soft_deletes_to_employees_table

    // up():   Schema::table('employees', fn ($t) => $t->softDeletes());
    // down(): Schema::table('employees', fn ($t) => $t->dropSoftDeletes());

and adjust the `$fillable` lists in the models to match your real column names.

### Step 5 - Add sample data
    php artisan db:seed

You get 5 departments, 6 designations, 25 employees, and 3 employees already in the trash
(so you can practise restoring).

Create an administrator login (the command prompts for name, email, and a password):

    php artisan ems:create-user --admin

To create an employee login, use an active employee's database ID. The email must match that employee's email:

    php artisan ems:create-user --employee-id=1

### Step 6 - Link storage (needed for document uploads)
    php artisan storage:link

### Step 7 - Start the app
    php artisan serve

Open http://127.0.0.1:8000 and sign in. Administrators land on employee management; employees land on their own portal.

### Step 8 - Run the automated tests
    php artisan test

All tests use an in-memory database and do not touch your real data.
(If your `phpunit.xml` has the SQLite lines commented out, uncomment
`DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`.)

### Step 9 - Test by hand (assignment point 12)
Tick each item as you check it in the browser.

Employees
- [ ] Create an employee. Code `EMP-XXXXXX` is generated. Email is saved in lowercase.
- [ ] Try a duplicate email -> error message.
- [ ] Edit an employee, change department and salary.
- [ ] Delete an employee -> goes to trash (row stays in the table with `deleted_at` filled).
- [ ] Filter "Only trashed" -> click Restore -> employee is back.
- [ ] Delete again, then "Delete forever" -> row is gone from the database.
- [ ] Search: type `ali`, then a department name, then two words like `ali engineering`.
- [ ] Use the department / designation / status filters together.
- [ ] Open an employee, upload a PDF, download it, delete it.

Departments and designations
- [ ] Create, edit, search, delete an empty one.
- [ ] Try to delete one that has employees (even trashed ones) -> blocked with a message.

### Step 10 - Practise in Tinker
    php artisan tinker

    App\Models\Employee::count();
    App\Models\Employee::search('ali')->get();
    App\Models\Employee::active()->inDepartment(1)->get();
    $e = App\Models\Employee::first();
    $e->full_name;
    $e->delete();                                  // soft delete
    App\Models\Employee::onlyTrashed()->get();
    App\Models\Employee::withTrashed()->find($e->id)->restore();
    App\Models\Employee::first()->salary;          // "50000.00" (cast)
    App\Models\Employee::first()->hire_date;       // Carbon date (cast)
    App\Models\Employee::first()->department->name;
    App\Models\Department::withCount('employees')->get();

---------------------------------------------------------------------
## HOW EACH REQUIREMENT IS COVERED
---------------------------------------------------------------------

| # | Requirement | Where |
|---|-------------|-------|
| 1 | Models | `app/Models/Employee.php`, `Department.php`, `Designation.php`, `EmployeeDocument.php` |
| 2 | Employee CRUD | `EmployeeController` (create, read, update, delete with Eloquent) |
| 3 | Department CRUD | `DepartmentController` |
| 4 | Designation CRUD | `DesignationController` |
| 5 | $fillable | Every model uses `$fillable` (safe list of columns for mass assignment) |
| 6 | Casting | Employee: `date`, `decimal:2`, `boolean`. Designation: `integer`. Document: `integer` |
| 7 | Soft deletes | `SoftDeletes` trait + `$table->softDeletes()` in the employees migration |
| 8 | Restore | `EmployeeController@restore` -> `$employee->restore()` |
| 9 | Search | `Employee::search()` scope + `Employee::listing()` |
| 10 | Reusable query logic | Scopes: `active`, `inactive`, `inDepartment`, `withDesignation`, `search`. Methods: `listing`, `stats`, `generateCode`, `Department::hasEmployees` |
| 11 | No raw SQL | No `DB::` or `whereRaw` anywhere. Everything uses Eloquent |
| 12 | Testing | `tests/Feature/*CrudTest.php` (automatic) + manual checklist above |

Extra topics from the lesson that are used:
- Relationships: `belongsTo`, `hasMany`, `withCount`, `whereHas`, eager loading with `with()`
- Accessor: `full_name`. Mutators: first name, last name (Title Case) and email (lowercase)
- Model events: `creating` (auto code), `forceDeleting`, `deleted`, `restored`, and file cleanup in `EmployeeDocument`
- Timestamps: on by default (`created_at`, `updated_at`)
- Table / primary key: Laravel conventions are followed (`employees` / `id`). If your table had
  another name you would add `protected $table = 'tbl_employees';` and `protected $primaryKey = 'emp_id';`

---------------------------------------------------------------------
## $fillable vs $guarded
---------------------------------------------------------------------
- `$fillable` = allow-list. Only these columns can be set by `create()`, `update()`, `fill()`.
  Used here because it is the safest choice. A new column is protected until you add it.
- `$guarded` = block-list. Everything is allowed except the listed columns.
  `protected $guarded = [];` allows everything and is risky with user input.
Never use both on the same model.

---------------------------------------------------------------------
## Eloquent vs Query Builder (short notes)
---------------------------------------------------------------------
| | Eloquent | Query Builder |
|---|---|---|
| Returns | Model objects | Plain objects (stdClass) |
| Relationships | Built in | Write joins yourself |
| Soft deletes, casts, events, accessors | Yes | No |
| Speed on very large data / reports | A little slower | A little faster |
| Best for | Normal app CRUD and business logic | Heavy reports, bulk updates, complex joins |

Rule of thumb: use Eloquent by default, use Query Builder only when you need raw speed or a very complex report.

---------------------------------------------------------------------
## Troubleshooting
---------------------------------------------------------------------
- "Class not found": run `composer dump-autoload`.
- "Table already exists" on migrate: see Step 4 (use `migrate:fresh` on test data).
- Uploaded file download shows 404: run `php artisan storage:link`.
- Pagination looks broken: make sure `AppServiceProvider.php` was copied.
- Layout has no styling: the layout loads Bootstrap from a CDN, so you need internet access.
