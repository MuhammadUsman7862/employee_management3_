@extends('layouts.app')
@section('title', 'Add Department')

@section('content')
<h1 class="h3 mb-3">Add Department</h1>
<form method="POST" action="{{ route('departments.store') }}" class="card card-body">
    @csrf
    @include('departments._form')
    <div><button class="btn btn-primary">Save</button> <a href="{{ route('departments.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
