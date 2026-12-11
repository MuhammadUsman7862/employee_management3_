@extends('layouts.app')
@section('title', 'Employees')

@section('content')
@php
    $searchIn            = $filters['search_in'] ?? ['name', 'email', 'code'];
    $selectedDepartments = array_map('intval', $filters['department_id'] ?? []);
    $selectedDesignations = array_map('intval', $filters['designation_id'] ?? []);
    $selectedStatuses    = $filters['status'] ?? [];
    $sort                = $filters['sort'] ?? 'name';
    $direction           = $filters['direction'] ?? 'asc';
    $perPage             = (int) ($filters['per_page'] ?? 10);

    $statusBadges = ['active' => 'success', 'probation' => 'info text-dark', 'on_leave' => 'warning text-dark', 'resigned' => 'secondary'];

    // Clicking a column header: same filters, new sort, back to page 1.
    $sortLink = fn (string $column) => request()->fullUrlWithQuery([
        'sort'      => $column,
        'direction' => ($sort === $column && $direction === 'asc') ? 'desc' : 'asc',
        'page'      => null,
    ]);
    $arrow = fn (string $column) => $sort === $column ? ($direction === 'asc' ? ' ▲' : ' ▼') : '';

    $hasFilters = collect($filters)->except(['sort', 'direction', 'per_page', 'search_in'])
        ->filter(fn ($value) => filled($value))->isNotEmpty();
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Employees</h1>
    <a href="{{ route('employees.create') }}" class="btn btn-primary">+ Add Employee</a>
</div>

<form method="GET" action="{{ route('employees.index') }}" class="card card-body mb-3">
    <div class="row g-3">
        <div class="col-lg-4">
            <label class="form-label fw-bold">Search</label>
            <input type="text" name="search" class="form-control" placeholder="Type a name, email or code"
                   value="{{ $filters['search'] ?? '' }}">
            <div class="mt-1 small">
                Search in:
                @foreach (['name' => 'Name', 'email' => 'Email', 'code' => 'Employee code'] as $key => $label)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="search_in[]" value="{{ $key }}" id="in_{{ $key }}"
                               @checked(in_array($key, $searchIn, true))>
                        <label class="form-check-label" for="in_{{ $key }}">{{ $label }}</label>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-lg-4">
            <label class="form-label fw-bold">Departments <small class="text-muted fw-normal">(hold Ctrl to pick several)</small></label>
            <select name="department_id[]" multiple size="4" class="form-select">
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected(in_array($department->id, $selectedDepartments, true))>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-lg-4">
            <label class="form-label fw-bold">Designations <small class="text-muted fw-normal">(hold Ctrl to pick several)</small></label>
            <select name="designation_id[]" multiple size="4" class="form-select">
                @foreach ($designations as $designation)
                    <option value="{{ $designation->id }}" @selected(in_array($designation->id, $selectedDesignations, true))>{{ $designation->title }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-lg-4">
            <label class="form-label fw-bold">Employment status</label>
            <div>
                @foreach ($statuses as $status)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="status[]" value="{{ $status }}" id="st_{{ $status }}"
                               @checked(in_array($status, $selectedStatuses, true))>
                        <label class="form-check-label" for="st_{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</label>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-lg-4">
            <label class="form-label fw-bold">Joining date</label>
            <div class="input-group">
                <span class="input-group-text">From</span>
                <input type="date" name="joined_from" class="form-control" value="{{ $filters['joined_from'] ?? '' }}">
                <span class="input-group-text">To</span>
                <input type="date" name="joined_to" class="form-control" value="{{ $filters['joined_to'] ?? '' }}">
            </div>
        </div>

        <div class="col-lg-4">
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label fw-bold">Sort by</label>
                    <select name="sort" class="form-select">
                        <option value="name" @selected($sort === 'name')>Name</option>
                        <option value="joining_date" @selected($sort === 'joining_date')>Joining date</option>
                        <option value="department" @selected($sort === 'department')>Department</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold">Order</label>
                    <select name="direction" class="form-select">
                        <option value="asc" @selected($direction === 'asc')>Ascending</option>
                        <option value="desc" @selected($direction === 'desc')>Descending</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold">Per page</label>
                    <select name="per_page" class="form-select">
                        @foreach ([10, 25, 50] as $size)
                            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold">Deleted</label>
                    <select name="trashed" class="form-select">
                        <option value="">Not deleted</option>
                        <option value="only" @selected(($filters['trashed'] ?? '') === 'only')>Only trashed</option>
                        <option value="with" @selected(($filters['trashed'] ?? '') === 'with')>Include trashed</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-dark">Apply filters</button>
        @if ($hasFilters)
            <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="text-muted">
        Showing {{ $employees->firstItem() ?? 0 }} to {{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }} employees
        @if ($hasFilters) <span class="badge bg-info text-dark">filtered</span> @endif
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th><a href="{{ $sortLink('name') }}" class="text-decoration-none text-dark">Name{{ $arrow('name') }}</a></th>
                    <th><a href="{{ $sortLink('department') }}" class="text-decoration-none text-dark">Department{{ $arrow('department') }}</a></th>
                    <th>Designation</th>
                    <th>Projects</th>
                    <th><a href="{{ $sortLink('joining_date') }}" class="text-decoration-none text-dark">Joined{{ $arrow('joining_date') }}</a></th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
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
                    <td>
                        @if ($employee->trashed())
                            <span class="badge bg-dark">Trashed</span>
                        @else
                            <span class="badge bg-{{ $statusBadges[$employee->employment_status] ?? 'light text-dark' }}">{{ ucfirst(str_replace('_', ' ', $employee->employment_status)) }}</span>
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
                <tr><td colspan="8" class="text-center text-muted py-4">No employees match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $employees->links() }}</div>
@endsection
