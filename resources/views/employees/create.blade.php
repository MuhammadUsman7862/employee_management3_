@extends('layouts.app')
@section('title', 'Add Employee')

@section('content')
<h1 class="h3 mb-3">Add Employee</h1>
<form method="POST" action="{{ route('employees.store') }}" class="card card-body">
    @csrf
    @include('employees._form')
    <div class="mt-3">
        <button class="btn btn-primary">Save</button>
        <a href="{{ route('employees.index') }}" class="btn btn-link">Cancel</a>
    </div>
</form>
@endsection
