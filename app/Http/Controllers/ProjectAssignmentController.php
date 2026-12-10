<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectAssignmentController extends Controller
{
    /** Assign an employee to a project (from the project page). */
    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'employee_id'   => ['required', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'project_role'  => ['required', 'string', 'max:100'],
            'assigned_date' => ['required', 'date'],
            'status'        => ['required', Rule::in(ProjectAssignment::STATUSES)],
        ]);

        return $this->assign($project, Employee::findOrFail($data['employee_id']), $data);
    }

    /** Assign a project to an employee (from the employee page). */
    public function storeForEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'project_id'    => ['required', 'exists:projects,id'],
            'project_role'  => ['required', 'string', 'max:100'],
            'assigned_date' => ['required', 'date'],
            'status'        => ['required', Rule::in(ProjectAssignment::STATUSES)],
        ]);

        return $this->assign(Project::findOrFail($data['project_id']), $employee, $data);
    }

    /** Change role, date or status of an existing assignment (pivot fields). */
    public function update(Request $request, Project $project, Employee $employee): RedirectResponse
    {
        abort_unless($this->isAssigned($project, $employee), 404);

        $data = $request->validate([
            'project_role'  => ['sometimes', 'required', 'string', 'max:100'],
            'assigned_date' => ['sometimes', 'required', 'date'],
            'status'        => ['sometimes', 'required', Rule::in(ProjectAssignment::STATUSES)],
        ]);

        if ($data !== []) {
            $project->employees()->updateExistingPivot($employee->id, $data);
        }

        return back()->with('success', 'Assignment updated.');
    }

    /** Remove an assignment (deletes only the pivot row, not the employee or the project). */
    public function destroy(Project $project, Employee $employee): RedirectResponse
    {
        $project->employees()->detach($employee->id);

        return back()->with('success', 'Assignment removed.');
    }

    private function assign(Project $project, Employee $employee, array $data): RedirectResponse
    {
        if ($this->isAssigned($project, $employee)) {
            return back()->with('error', "{$employee->full_name} is already assigned to {$project->name}.");
        }

        $project->employees()->attach($employee->id, [
            'project_role'  => $data['project_role'],
            'assigned_date' => $data['assigned_date'],
            'status'        => $data['status'],
        ]);

        return back()->with('success', "{$employee->full_name} assigned to {$project->name}.");
    }

    private function isAssigned(Project $project, Employee $employee): bool
    {
        return $project->employees()->where('employees.id', $employee->id)->exists();
    }
}
