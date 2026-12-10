@extends('layouts.app')
@section('title', 'Projects')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Projects</h1>
    <a href="{{ route('projects.create') }}" class="btn btn-primary">+ Add Project</a>
</div>
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="search" class="form-control" placeholder="Search by name" value="{{ request('search') }}">
    <button class="btn btn-dark">Search</button>
</form>
<div class="card">
    <table class="table mb-0 align-middle">
        <thead class="table-light"><tr><th>Name</th><th>Status</th><th>Start</th><th>Employees</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($projects as $project)
            <tr>
                <td><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a></td>
                <td>{{ ucfirst(str_replace('_', ' ', $project->status)) }}</td>
                <td>{{ $project->start_date?->format('d M Y') ?? '-' }}</td>
                <td>{{ $project->employees_count }}</td>
                <td class="text-end">
                    <a href="{{ route('projects.show', $project) }}" class="btn btn-sm btn-outline-secondary">View</a>
                    <a href="{{ route('projects.edit', $project) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" class="d-inline"
                          onsubmit="return confirm('Delete this project and its assignments?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No projects found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $projects->links() }}</div>
@endsection
