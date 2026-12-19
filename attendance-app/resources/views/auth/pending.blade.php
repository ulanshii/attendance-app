@extends('layouts.app')
@section('title', 'Account Status — Attendance Tracker')

@section('content')
<div class="auth-card text-center">
    <div class="auth-header">
        <span class="brand">
            <span>ATTENDANCE</span>
        </span>
    </div>

    @if (auth()->user()->status === 'rejected')
        <span class="badge badge-rejected">Rejected</span>
        <h1 class="mt-2">Access Denied</h1>
        <p class="card-subtitle mt-2">Your registration was not approved by the admin. Please reach out to management.</p>
    @else
        <span class="badge badge-pending">Pending Approval</span>
        <h1 class="mt-2">Waiting for Admin</h1>
        <p class="card-subtitle mt-2">Your account is in the review queue. Once approved, click below to enter your dashboard.</p>

        <div class="mt-2" style="padding: 12px; border-radius: 8px; background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.12);">
            <small class="card-subtitle" style="display: block;">Your Employee ID (save this to sign in)</small>
            <strong style="font-size: 1.25rem; letter-spacing: 1px;">{{ auth()->user()->employee_id }}</strong>
        </div>

        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-block mt-2">
            <i data-lucide="refresh-cw"></i>
            Check Status Again
        </a>
    @endif

    <form action="{{ route('logout') }}" method="POST" class="mt-2">
        @csrf
        <button type="submit" class="btn btn-secondary btn-block">
            <i data-lucide="log-out"></i>
            Sign Out
        </button>
    </form>
</div>
@endsection