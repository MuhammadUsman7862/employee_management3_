@extends('layouts.app')
@section('title', 'Employees')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Employees</h1>
    <a href="{{ route('employees.create') }}" class="btn btn-primary">+ Add Employee</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card card-body"><small class="text-muted">Total</small><strong>{{ $stats['total'] }}</strong></div></div>
    <div class="col-6 col-md-3"><div class="card card-body"><small class="text-muted">Active</small><strong>{{ $stats['active'] }}</strong></div></div>
    <div class="col-6 col-md-3"><div class="card card-body"><small class="text-muted">Inactive</small><strong>{{ $stats['inactive'] }}</strong></div></div>
    <div class="col-6 col-md-3"><div class="card card-body"><small class="text-muted">In trash</small><strong>{{ $stats['trashed'] }}</strong></div></div>
</div>

<form method="GET" action="{{ route('employees.index') }}" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-3">
            <input type="text" name="search" class="form-control" placeholder="Search name, email, phone, code..."
                   value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <select name="department_id" class="form-select">
                <option value="">All departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="designation_id" class="form-select">
                <option value="">All designations</option>
                @foreach ($designations as $designation)
                    <option value="{{ $designation->id }}" @selected(($filters['designation_id'] ?? '') == $designation->id)>{{ $designation->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Any status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="trashed" class="form-select">
                <option value="">Not deleted</option>
                <option value="only" @selected(($filters['trashed'] ?? '') === 'only')>Only trashed</option>
                <option value="with" @selected(($filters['trashed'] ?? '') === 'with')>Include trashed</option>
            </select>
        </div>
        <div class="col-md-1 d-grid"><button class="btn btn-dark">Go</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th><th>Name</th><th>Department</th><th>Designation</th><th>Projects</th>
                    <th>Hired</th><th>Salary</th><th>Status</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($employees as $employee)
                <tr class="{{ $employee->trashed() ? 'table-secondary' : '' }}">
                    <td>{{ $employee->employee_code }}</td>
                    <td>{{ $employee->full_name }}<div class="small text-muted">{{ $employee->email }}</div></td>
                    <td>
                        @if ($employee->department)
                            <a href="{{ route('departments.show', $employee->department) }}">{{ $employee->department->name }}</a>
                        @endif
                    </td>
                    <td>{{ $employee->designation?->title }}</td>
                    <td>{{ $employee->projects_count }}</td>
                    <td>{{ $employee->hire_date->format('d M Y') }}</td>
                    <td>{{ number_format($employee->salary, 2) }}</td>
                    <td>
                        @if ($employee->trashed())
                            <span class="badge bg-secondary">Trashed</span>
                        @elseif ($employee->is_active)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-warning text-dark">Inactive</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if ($employee->trashed())
                            <form method="POST" action="{{ route('employees.restore', $employee) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-success">Restore</button>
                            </form>
                            <form method="POST" action="{{ route('employees.force-delete', $employee) }}" class="d-inline"
                                  onsubmit="return confirm('Delete permanently? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger">Delete forever</button>
                            </form>
                        @else
                            <a href="{{ route('employees.show', $employee) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            <a href="{{ route('employees.edit', $employee) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('employees.destroy', $employee) }}" class="d-inline"
                                  onsubmit="return confirm('Move this employee to trash?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No employees found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $employees->links() }}</div>
@endsection
