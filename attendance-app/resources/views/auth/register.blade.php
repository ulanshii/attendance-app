@extends('layouts.app')
@section('title', 'Register — Attendance Tracker')

@section('content')
<div class="auth-card">
    <div class="auth-header">
        <a href="{{ route('login') }}" class="brand">
            <span>ATTENDANCE</span>
            
        </a>
        <h1>Create Account</h1>
        <p class="card-subtitle">Your account requires admin approval before scanning in</p>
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

    <form action="{{ route('register') }}" method="POST">
        @csrf
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Juan Dela Cruz" required>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="juan@company.com" required>
        </div>

        <div class="form-group">
            <label for="password">Password (min 6 chars)</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">
            <i data-lucide="user-plus"></i>
            Submit for Approval
        </button>
    </form>

    <p class="auth-footer">
        Already approved? <a href="{{ route('login') }}" class="text-link">Sign in</a>
    </p>
</div>
@endsection