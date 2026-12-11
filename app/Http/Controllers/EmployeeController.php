<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeIndexRequest;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(EmployeeIndexRequest $request): View
    {
        $filters = $request->filters();

        return view('employees.index', [
            'employees'    => Employee::listing($filters, (int) ($filters['per_page'] ?? 10)),
            // Only the two columns the dropdowns need.
            'departments'  => Department::orderBy('name')->get(['id', 'name']),
            'designations' => Designation::orderBy('title')->get(['id', 'title']),
            'statuses'     => Employee::EMPLOYMENT_STATUSES,
            'filters'      => $filters,
        ]);
    }

    public function create(): View
    {
        return view('employees.create', [
            'employee'     => new Employee(),
            'departments'  => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $data = $this->prepare($request, $data);

        $employee = Employee::create($data);

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee created successfully.');
    }

    public function show(Employee $employee): View
    {
        // Eager loading. 'projects.employees' is NESTED: projects, and the team of each project.
        $employee->load([
            'department' => fn ($q) => $q->withCount('employees'),
            'designation',
            'documents',
            'projects.employees',
        ]);

        $availableProjects = Project::whereNotIn('id', $employee->projects->pluck('id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('employees.show', compact('employee', 'availableProjects'));
    }

    public function edit(Employee $employee): View
    {
        return view('employees.edit', [
            'employee'     => $employee,
            'departments'  => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('title')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate($this->rules($employee));
        $data = $this->prepare($request, $data);

        $employee->update($data);

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee updated successfully.');
    }

    /** Soft delete: the row stays in the table with deleted_at filled. */
    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('success', 'Employee moved to trash. You can restore it later.');
    }

    public function restore(Employee $employee): RedirectResponse
    {
        $employee->restore();

        return redirect()->route('employees.index')
            ->with('success', 'Employee restored successfully.');
    }

    public function forceDelete(Employee $employee): RedirectResponse
    {
        $employee->forceDelete();

        return redirect()->route('employees.index', ['trashed' => 'only'])
            ->with('success', 'Employee deleted permanently.');
    }

    private function prepare(Request $request, array $data): array
    {
        $data['is_active'] = $request->boolean('is_active');

        // No status sent: keep the database default (create) or the current value (update).
        if (blank($data['employment_status'] ?? null)) {
            unset($data['employment_status']);
        }

        return $data;
    }

    private function rules(?Employee $employee = null): array
    {
        return [
            'first_name'     => ['required', 'string', 'max:100'],
            'last_name'      => ['required', 'string', 'max:100'],
            'email'          => ['required', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee)],
            'phone'          => ['nullable', 'string', 'max:30'],
            'date_of_birth'  => ['nullable', 'date', 'before:today'],
            'hire_date'      => ['required', 'date'],
            'salary'         => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'employment_status' => ['nullable', Rule::in(Employee::EMPLOYMENT_STATUSES)],
            'address'        => ['nullable', 'string', 'max:1000'],
            'department_id'  => ['required', 'exists:departments,id'],
            'designation_id' => ['required', 'exists:designations,id'],
        ];
    }
}
