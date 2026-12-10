@extends('layouts.app')
@section('title', $department->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $department->name }}</h1>
    <div>
        <a href="{{ route('departments.edit', $department) }}" class="btn btn-outline-primary">Edit</a>
        <a href="{{ route('departments.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-body h-100">
            <small class="text-muted">Description</small>
            <div>{{ $department->description ?? '-' }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100"><small class="text-muted">Employees</small><strong>{{ $department->employees->count() }}</strong></div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100"><small class="text-muted">Active</small><strong>{{ $department->employees->where('is_active', true)->count() }}</strong></div>
    </div>
</div>

<h2 class="h5">Employees in this department</h2>
<div class="card">
    <table class="table mb-0 align-middle">
        <thead class="table-light">
            <tr><th>Code</th><th>Name</th><th>Designation</th><th>Projects</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse ($department->employees as $employee)
            <tr>
                <td>{{ $employee->employee_code }}</td>
                <td><a href="{{ route('employees.show', $employee) }}">{{ $employee->full_name }}</a></td>
                <td>{{ $employee->designation?->title }}</td>
                <td>{{ $employee->projects_count }}</td>
                <td>{{ $employee->is_active ? 'Active' : 'Inactive' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No employees in this department.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
