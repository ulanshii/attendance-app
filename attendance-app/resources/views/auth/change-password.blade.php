@extends('layouts.app')
@section('title', 'Change Password — Attendance Tracker')

@section('content')
<div class="breadcrumb">
    <span>ATTENDANCE</span>
    <span>/</span>
    <span class="current">Security & Password</span>
</div>

<div class="card" style="max-width: 480px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Change Password</h2>
            <p class="card-subtitle">Keep your account secure with a strong password.</p>
        </div>
    </div>

    <form action="{{ route('password.update') }}" method="POST">
        @csrf
        <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" required>
        </div>

        <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" required>
        </div>

        <div class="form-group">
            <label for="new_password_confirmation">Confirm New Password</label>
            <input type="password" id="new_password_confirmation" name="new_password_confirmation" required>
        </div>

        <button type="submit" class="btn btn-primary mt-2">
            <i data-lucide="shield-check"></i>
            Update Password
        </button>
    </form>
</div>
@endsection