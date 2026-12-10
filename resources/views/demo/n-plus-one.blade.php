@extends('layouts.app')
@section('title', 'N+1 Demo')

@section('content')
<h1 class="h3 mb-2">The N+1 problem</h1>
<p class="text-muted">
    N+1 means: 1 query to get a list, then N more queries (one per row) to get related data.
    With 10 employees that is 1 + 10 + 10 = 21 queries. The fix is <strong>eager loading</strong> with <code>with()</code>:
    the related rows are loaded in one extra query each, no matter how many employees there are.
</p>

@php
    $scenarios = [
        ['title' => 'Example 1: employees with department and designation',
         'badCode' => "Employee::take(10)->get();\n// in the loop: \$e->department->name  (1 query per employee)\n// in the loop: \$e->designation->title (1 query per employee)",
         'goodCode' => "Employee::with(['department', 'designation'])->take(10)->get();",
         'data' => $simple],
        ['title' => 'Example 2: nested. Departments, their employees, and each employee\'s designation',
         'badCode' => "Department::take(5)->get();\n// in the loop: \$d->employees         (1 query per department)\n// in the loop: \$e->designation->title (1 query per employee)",
         'goodCode' => "Department::with('employees.designation')->take(5)->get();   // nested eager loading",
         'data' => $nested],
    ];
@endphp

@php
    $columns = [
        'lazy'  => ['label' => 'Without eager loading (N+1)', 'color' => 'danger',  'code' => 'badCode'],
        'eager' => ['label' => 'With eager loading (fixed)',  'color' => 'success', 'code' => 'goodCode'],
    ];
@endphp

@foreach ($scenarios as $scenario)
    <h2 class="h5 mt-4">{{ $scenario['title'] }}</h2>
    <div class="row g-3">
        @foreach ($columns as $key => $column)
            @php
                $result  = $scenario['data'][$key];
                $label   = $column['label'];
                $color   = $column['color'];
                $codeKey = $column['code'];
            @endphp
            <div class="col-lg-6">
                <div class="card h-100 border-{{ $color }}">
                    <div class="card-header bg-{{ $color }} text-white">{{ $label }}</div>
                    <div class="card-body">
                        <div class="display-6">{{ $result['count'] }} <small class="fs-6">queries</small></div>
                        <div class="text-muted mb-2">{{ $result['ms'] }} ms</div>
                        <pre class="bg-light p-2 small">{{ $scenario[$codeKey] }}</pre>
                        <div class="small fw-bold">First queries sent to MySQL:</div>
                        <ol class="small">
                            @foreach ($result['queries'] as $sql)
                                <li><code>{{ $sql }}</code></li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endforeach

<div class="card card-body mt-4">
    <strong>How to read this page</strong>
    <ul class="mb-0">
        <li>The data shown by both versions is the same. Only the number of queries is different.</li>
        <li>In the bad version, the same query shape repeats again and again (only the id changes).</li>
        <li>Reload after adding more employees: the bad count keeps growing, the fixed count stays the same.</li>
    </ul>
</div>
@endsection
