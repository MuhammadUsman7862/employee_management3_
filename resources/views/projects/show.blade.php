@extends('layouts.app')
@section('title', $project->name)

@section('content')
@php
    $badges = ['active' => 'success', 'on_hold' => 'warning text-dark', 'completed' => 'secondary'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $project->name }}</h1>
    <div>
        <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline-primary">Edit</a>
        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="card card-body mb-4">
    <dl class="row mb-0">
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ ucfirst(str_replace('_', ' ', $project->status)) }}</dd>
        <dt class="col-sm-3">Start date</dt><dd class="col-sm-9">{{ $project->start_date?->format('d M Y') ?? '-' }}</dd>
        <dt class="col-sm-3">End date</dt><dd class="col-sm-9">{{ $project->end_date?->format('d M Y') ?? '-' }}</dd>
        <dt class="col-sm-3">Description</dt><dd class="col-sm-9">{{ $project->description ?? '-' }}</dd>
        <dt class="col-sm-3">Team size</dt><dd class="col-sm-9">{{ $project->employees->count() }}</dd>
    </dl>
</div>

<h2 class="h5">Assign an employee</h2>
<div class="card card-body mb-4">
    <form method="POST" action="{{ route('projects.assignments.store', $project) }}" class="row g-2">
        @csrf
        <div class="col-md-3">
            <select name="employee_id" class="form-select" required>
                <option value="">Select employee</option>
                @foreach ($availableEmployees as $candidate)
                    <option value="{{ $candidate->id }}">{{ $candidate->full_name }} ({{ $candidate->employee_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="text" name="project_role" class="form-control" placeholder="Role, e.g. Developer" required></div>
        <div class="col-md-2"><input type="date" name="assigned_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                @foreach ($statuses as $status)
                    <option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-dark">Assign</button></div>
    </form>
</div>

<h2 class="h5">Team</h2>
<div class="card">
    <table class="table mb-0 align-middle">
        <thead class="table-light">
            <tr><th>Employee</th><th>Department</th><th>Designation</th><th>Role</th><th>Assigned</th><th>Status</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        @forelse ($project->employees as $employee)
            <tr>
                <td><a href="{{ route('employees.show', $employee) }}">{{ $employee->full_name }}</a></td>
                <td>{{ $employee->department?->name }}</td>
                <td>{{ $employee->designation?->title }}</td>
                <td>{{ $employee->pivot->project_role }}</td>
                <td>{{ $employee->pivot->assigned_date->format('d M Y') }}</td>
                <td>
                    <form method="POST" action="{{ route('projects.assignments.update', [$project, $employee]) }}" class="d-flex gap-1">
                        @csrf @method('PATCH')
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected($employee->pivot->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                            @endforeach
                        </select>
                    </form>
                </td>
                <td class="text-end">
                    <form method="POST" action="{{ route('projects.assignments.destroy', [$project, $employee]) }}" class="d-inline"
                          onsubmit="return confirm('Remove this assignment?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-3">No employees assigned yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
