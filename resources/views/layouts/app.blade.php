<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Employee Management System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('employees.index') : route('portal.index')) : route('login') }}">EMS</a>
        <div class="navbar-nav">
            @auth
                @if (auth()->user()->isAdmin())
                    <a class="nav-link" href="{{ route('employees.index') }}">Employees</a>
                    <a class="nav-link" href="{{ route('departments.index') }}">Departments</a>
                    <a class="nav-link" href="{{ route('designations.index') }}">Designations</a>
                    <a class="nav-link" href="{{ route('projects.index') }}">Projects</a>
                    <a class="nav-link" href="{{ route('demo.n-plus-one') }}">N+1 Demo</a>
                @else
                    <a class="nav-link" href="{{ route('portal.index') }}">My Portal</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="nav-item">
                    @csrf
                    <button class="nav-link btn btn-link">Sign out</button>
                </form>
            @else
                <a class="nav-link" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </div>
</nav>

<div class="container pb-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</div>
</body>
</html>
