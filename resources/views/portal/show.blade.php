@extends('layouts.app')
@section('title', 'Employee portal')

@section('content')
<h1 class="h3 mb-3">Welcome, {{ $employee->full_name }}</h1>
<div class="card card-body">
    <dl class="row mb-0">
        <dt class="col-sm-3">Employee code</dt>
        <dd class="col-sm-9">{{ $employee->employee_code }}</dd>
        <dt class="col-sm-3">Email</dt>
        <dd class="col-sm-9">{{ $employee->email }}</dd>
        <dt class="col-sm-3">Department</dt>
        <dd class="col-sm-9">{{ $employee->department?->name ?? '-' }}</dd>
        <dt class="col-sm-3">Designation</dt>
        <dd class="col-sm-9">{{ $employee->designation?->title ?? '-' }}</dd>
    </dl>
</div>
@endsection
