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
            <label for="employee_id">Employee ID</label>
            <input
                type="text"
                id="employee_id"
                name="employee_id"
                value="{{ old('employee_id') }}"
                placeholder="e.g. EMP-001"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div style="position: relative;">
                <input type="password" id="password" name="password" placeholder="••••••••" required style="padding-right: 56px;">
                <button
                    type="button"
                    onclick="togglePassword('password', this)"
                    style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 0.85rem; padding: 0;"
                >
                    Show
                </button>
            </div>
            <div style="text-align: right; margin-top: 6px; font-size: 0.85rem;">
                Forgot your Employee ID or Password?
                {{-- Wired to the recovery page in Step 6 --}}
                <a href="#" class="text-link" onclick="alert('Account recovery is being set up — please contact your admin for now.'); return false;">
                    Click here
                </a>
            </div>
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

<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.textContent = isHidden ? 'Hide' : 'Show';
}
</script>
@endsection