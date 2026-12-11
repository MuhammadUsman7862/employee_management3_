@extends('layouts.app')
@section('title', $employee->full_name)

@section('content')
@php
    $badges = ['active' => 'success', 'on_hold' => 'warning text-dark', 'completed' => 'secondary'];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $employee->full_name }} <small class="text-muted">{{ $employee->employee_code }}</small></h1>
    <div>
        <a href="{{ route('employees.edit', $employee) }}" class="btn btn-outline-primary">Edit</a>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-body h-100">
            <h2 class="h6 text-muted">Personal and job details</h2>
            <dl class="row mb-0">
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $employee->email }}</dd>
                <dt class="col-sm-4">Phone</dt><dd class="col-sm-8">{{ $employee->phone ?? '-' }}</dd>
                <dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8">{{ $employee->date_of_birth?->format('d M Y') ?? '-' }}</dd>
                <dt class="col-sm-4">Hire date</dt><dd class="col-sm-8">{{ $employee->hire_date->format('d M Y') }}</dd>
                <dt class="col-sm-4">Salary</dt><dd class="col-sm-8">{{ number_format($employee->salary, 2) }}</dd>
                <dt class="col-sm-4">Employment status</dt><dd class="col-sm-8">{{ ucfirst(str_replace('_', ' ', $employee->employment_status)) }}</dd>
                <dt class="col-sm-4">Account</dt><dd class="col-sm-8">{{ $employee->is_active ? 'Enabled' : 'Disabled' }}</dd>
                <dt class="col-sm-4">Address</dt><dd class="col-sm-8">{{ $employee->address ?? '-' }}</dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card card-body h-100">
            <h2 class="h6 text-muted">Department</h2>
            <a href="{{ route('departments.show', $employee->department) }}" class="fw-bold">{{ $employee->department->name }}</a>
            <div class="small text-muted mb-2">{{ $employee->department->description }}</div>
            <div>{{ $employee->department->employees_count }} employees in this department</div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card card-body h-100">
            <h2 class="h6 text-muted">Designation</h2>
            <div class="fw-bold">{{ $employee->designation->title }}</div>
            <div class="small text-muted mb-2">{{ $employee->designation->description }}</div>
            <div>Level {{ $employee->designation->level }}</div>
        </div>
    </div>
</div>

<h2 class="h5">Projects</h2>
<div class="card mb-3">
    <table class="table mb-0 align-middle">
        <thead class="table-light">
            <tr><th>Project</th><th>Role</th><th>Assigned</th><th>Status</th><th>Teammates</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        @forelse ($employee->projects as $project)
            <tr>
                <td><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a></td>
                <td>{{ $project->pivot->project_role }}</td>
                <td>{{ $project->pivot->assigned_date->format('d M Y') }}</td>
                <td><span class="badge bg-{{ $badges[$project->pivot->status] ?? 'light text-dark' }}">{{ ucfirst(str_replace('_', ' ', $project->pivot->status)) }}</span></td>
                <td class="small">
                    {{ $project->employees->where('id', '!=', $employee->id)->map->full_name->join(', ') ?: 'Only this employee' }}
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
            <tr><td colspan="6" class="text-center text-muted py-3">Not assigned to any project.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($availableProjects->isNotEmpty())
<div class="card card-body mb-4">
    <form method="POST" action="{{ route('employees.assignments.store', $employee) }}" class="row g-2">
        @csrf
        <div class="col-md-3">
            <select name="project_id" class="form-select" required>
                <option value="">Select project</option>
                @foreach ($availableProjects as $candidate)
                    <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="text" name="project_role" class="form-control" placeholder="Role, e.g. Tester" required></div>
        <div class="col-md-2"><input type="date" name="assigned_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                @foreach (\App\Models\ProjectAssignment::STATUSES as $status)
                    <option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-dark">Assign to project</button></div>
    </form>
</div>
@endif

<h2 class="h5">Documents</h2>
<div class="card card-body mb-3">
    <form method="POST" action="{{ route('employees.documents.store', $employee) }}" enctype="multipart/form-data" class="row g-2">
        @csrf
        <div class="col-md-4"><input type="text" name="title" class="form-control" placeholder="Document title" required></div>
        <div class="col-md-5"><input type="file" name="file" class="form-control" required></div>
        <div class="col-md-3 d-grid"><button class="btn btn-dark">Upload</button></div>
    </form>
</div>

<div class="card">
    <table class="table mb-0 align-middle">
        <thead class="table-light"><tr><th>Title</th><th>File</th><th>Size</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($employee->documents as $document)
            <tr>
                <td>{{ $document->title }}</td>
                <td>{{ $document->original_name }}</td>
                <td>{{ $document->human_size }}</td>
                <td class="text-end">
                    <a href="{{ route('documents.download', $document) }}" class="btn btn-sm btn-outline-secondary">Download</a>
                    <form method="POST" action="{{ route('documents.destroy', $document) }}" class="d-inline"
                          onsubmit="return confirm('Delete this document?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No documents yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
