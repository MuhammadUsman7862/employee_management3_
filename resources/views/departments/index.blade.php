@extends('layouts.app')
@section('title', 'Departments')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Departments</h1>
    <a href="{{ route('departments.create') }}" class="btn btn-primary">+ Add Department</a>
</div>
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="search" class="form-control" placeholder="Search by name" value="{{ request('search') }}">
    <button class="btn btn-dark">Search</button>
</form>
<div class="card">
    <table class="table mb-0 align-middle">
        <thead class="table-light"><tr><th>Name</th><th>Description</th><th>Employees</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($departments as $department)
            <tr>
                <td>{{ $department->name }}</td>
                <td>{{ $department->description }}</td>
                <td>{{ $department->employees_count }}</td>
                <td class="text-end">
                    <a href="{{ route('departments.show', $department) }}" class="btn btn-sm btn-outline-secondary">View</a>
                    <a href="{{ route('departments.edit', $department) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    <form method="POST" action="{{ route('departments.destroy', $department) }}" class="d-inline"
                          onsubmit="return confirm('Delete this department?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No departments found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $departments->links() }}</div>
@endsection
