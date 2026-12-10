@extends('layouts.app')
@section('title', 'Edit Employee')

@section('content')
<h1 class="h3 mb-3">Edit {{ $employee->full_name }}</h1>
<form method="POST" action="{{ route('employees.update', $employee) }}" class="card card-body">
    @csrf @method('PUT')
    @include('employees._form')
    <div class="mt-3">
        <button class="btn btn-primary">Update</button>
        <a href="{{ route('employees.index') }}" class="btn btn-link">Cancel</a>
    </div>
</form>
@endsection
