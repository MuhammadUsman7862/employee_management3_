<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $departments = Department::query()
            ->search($request->input('search'))
            ->withCount('employees')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('departments.create', ['department' => new Department()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Department::create($request->validate($this->rules()));

        return redirect()->route('departments.index')->with('success', 'Department created.');
    }

    public function show(Department $department): View
    {
        // One query for the department, one for its employees, one for their designations.
        $department->load([
            'employees' => fn ($q) => $q->with('designation')->withCount('projects')->orderBy('first_name'),
        ]);

        return view('departments.show', compact('department'));
    }

    public function edit(Department $department): View
    {
        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->update($request->validate($this->rules($department)));

        return redirect()->route('departments.index')->with('success', 'Department updated.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->hasEmployees()) {
            return back()->with('error', 'This department still has employees (including trashed ones). Move them first.');
        }

        $department->delete();

        return redirect()->route('departments.index')->with('success', 'Department deleted.');
    }

    private function rules(?Department $department = null): array
    {
        return [
            'name'        => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
