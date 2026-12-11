<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $projects = Project::query()
            ->search($request->input('search'))
            ->withCount('employees')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('projects.create', ['project' => new Project()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = Project::create($request->validate($this->rules()));

        return redirect()->route('projects.show', $project)->with('success', 'Project created.');
    }

    public function show(Project $project): View
    {
        // NESTED eager loading: project -> employees -> department and designation.
        $project->load([
            'employees' => fn ($q) => $q->with(['department:id,name', 'designation:id,title'])->orderBy('first_name'),
        ]);

        $availableEmployees = Employee::query()
            ->active()
            ->whereNotIn('id', $project->employees->pluck('id'))
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code']);

        return view('projects.show', [
            'project'            => $project,
            'availableEmployees' => $availableEmployees,
            'statuses'           => ProjectAssignment::STATUSES,
        ]);
    }

    public function edit(Project $project): View
    {
        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($request->validate($this->rules($project)));

        return redirect()->route('projects.show', $project)->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        // The pivot rows are removed by the database (cascadeOnDelete).
        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    private function rules(?Project $project = null): array
    {
        return [
            'name'        => ['required', 'string', 'max:255', Rule::unique('projects', 'name')->ignore($project)],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', Rule::when(request()->filled('start_date'), ['after_or_equal:start_date'])],
            'status'      => ['required', Rule::in(Project::STATUSES)],
        ];
    }
}
