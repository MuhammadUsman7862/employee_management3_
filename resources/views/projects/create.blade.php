@extends('layouts.app')
@section('title', 'Add Project')

@section('content')
<h1 class="h3 mb-3">Add Project</h1>
<form method="POST" action="{{ route('projects.store') }}" class="card card-body">
    @csrf
    @include('projects._form')
    <div class="mt-3"><button class="btn btn-primary">Save</button> <a href="{{ route('projects.index') }}" class="btn btn-link">Cancel</a></div>
</form>
@endsection
