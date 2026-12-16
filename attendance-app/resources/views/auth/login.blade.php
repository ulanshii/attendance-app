@extends('layouts.app')
@section('title', 'Sign In — Attendance Tracker')

@section('content')
<div class="auth-card">
    <div class="auth-header">
        <a href="{{ route('login') }}" class="brand">
            <span>ATTENDANCE</span>
            
        </a>
        <h1>Welcome Back</h1>
        <p class="card-subtitle">Sign in to access your attendance workspace</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" style="margin-bottom: 16px;">
            <div>
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST">
        @csrf
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@company.com" required autofocus>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">
            <i data-lucide="log-in"></i>
            Sign In
        </button>
    </form>

    <p class="auth-footer">
        New employee? <a href="{{ route('register') }}" class="text-link">Request an account</a>
    </p>
</div>
@endsection