@extends('layouts.app')
@section('title', 'Edit Project')

@section('content')
<h1 class="h3 mb-3">Edit Project</h1>
<form method="POST" action="{{ route('projects.update', $project) }}" class="card card-body">
    @csrf @method('PUT')
    @include('projects._form')
    <div class="mt-3"><button class="btn btn-primary">Update</button> <a href="{{ route('projects.show', $project) }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
