@extends('layouts.app')
@section('title', 'Designations')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Designations</h1>
    <a href="{{ route('designations.create') }}" class="btn btn-primary">+ Add Designation</a>
</div>
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="search" class="form-control" placeholder="Search by title" value="{{ request('search') }}">
    <button class="btn btn-dark">Search</button>
</form>
<div class="card">
    <table class="table mb-0 align-middle">
        <thead class="table-light"><tr><th>Title</th><th>Level</th><th>Employees</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($designations as $designation)
            <tr>
                <td>{{ $designation->title }}</td>
                <td>{{ $designation->level }}</td>
                <td>{{ $designation->employees_count }}</td>
                <td class="text-end">
                    <a href="{{ route('designations.edit', $designation) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    <form method="POST" action="{{ route('designations.destroy', $designation) }}" class="d-inline"
                          onsubmit="return confirm('Delete this designation?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No designations found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $designations->links() }}</div>
@endsection
