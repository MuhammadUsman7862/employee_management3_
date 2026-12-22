@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <h1 class="h3 mb-3">Sign in</h1>
        <form method="POST" action="{{ route('login.store') }}" class="card card-body">
            @csrf
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control mb-3" required autofocus autocomplete="username">

            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" class="form-control mb-3" required autocomplete="current-password">

            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>
    </div>
</div>
@endsection
