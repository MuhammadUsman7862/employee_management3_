@extends('layouts.app')
@section('title', 'Add Designation')

@section('content')
<h1 class="h3 mb-3">Add Designation</h1>
<form method="POST" action="{{ route('designations.store') }}" class="card card-body">
    @csrf
    @include('designations._form')
    <div><button class="btn btn-primary">Save</button> <a href="{{ route('designations.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
