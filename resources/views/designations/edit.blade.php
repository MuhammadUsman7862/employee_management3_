@extends('layouts.app')
@section('title', 'Edit Designation')

@section('content')
<h1 class="h3 mb-3">Edit Designation</h1>
<form method="POST" action="{{ route('designations.update', $designation) }}" class="card card-body">
    @csrf @method('PUT')
    @include('designations._form')
    <div><button class="btn btn-primary">Update</button> <a href="{{ route('designations.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
