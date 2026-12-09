@extends('layouts.app')
@section('title', $employee->full_name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ $employee->full_name }} <small class="text-muted">{{ $employee->employee_code }}</small></h1>
    <div>
        <a href="{{ route('employees.edit', $employee) }}" class="btn btn-outline-primary">Edit</a>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="card card-body mb-4">
    <dl class="row mb-0">
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $employee->email }}</dd>
        <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ $employee->phone ?? '-' }}</dd>
        <dt class="col-sm-3">Department</dt><dd class="col-sm-9">{{ $employee->department?->name }}</dd>
        <dt class="col-sm-3">Designation</dt><dd class="col-sm-9">{{ $employee->designation?->title }}</dd>
        <dt class="col-sm-3">Date of birth</dt><dd class="col-sm-9">{{ $employee->date_of_birth?->format('d M Y') ?? '-' }}</dd>
        <dt class="col-sm-3">Hire date</dt><dd class="col-sm-9">{{ $employee->hire_date->format('d M Y') }}</dd>
        <dt class="col-sm-3">Salary</dt><dd class="col-sm-9">{{ number_format($employee->salary, 2) }}</dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $employee->is_active ? 'Active' : 'Inactive' }}</dd>
        <dt class="col-sm-3">Address</dt><dd class="col-sm-9">{{ $employee->address ?? '-' }}</dd>
    </dl>
</div>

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
