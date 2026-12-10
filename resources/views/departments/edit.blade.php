@extends('layouts.app')
@section('title', 'Edit Department')

@section('content')
<h1 class="h3 mb-3">Edit Department</h1>
<form method="POST" action="{{ route('departments.update', $department) }}" class="card card-body">
    @csrf @method('PUT')
    @include('departments._form')
    <div><button class="btn btn-primary">Update</button> <a href="{{ route('departments.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
