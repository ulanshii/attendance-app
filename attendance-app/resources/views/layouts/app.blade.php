<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — Attendance Tracker')</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js" defer></script>
    <script src="{{ asset('js/theme.js') }}" defer></script>
</head>
<body>
    @auth
        @if (request()->routeIs('pending'))
            <div class="auth-page">
                <div class="auth-theme-corner">
                    <button type="button" class="icon-pill-btn" data-theme-toggle title="Toggle Light/Dark Mode"></button>
                </div>
                @yield('content')
            </div>
        @else
            <div class="app-shell">
                {{-- Slim Floating Icon Sidebar --}}
                <aside class="sidebar no-print">
                    <div class="sidebar-group">
                        <a href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('dashboard') }}"
                           class="side-btn {{ request()->routeIs('admin.dashboard', 'dashboard') ? 'active' : '' }}"
                           title="Dashboard">
                            <i data-lucide="layout-grid"></i>
                        </a>

                        @if (auth()->user()->role === 'admin')
                            <a href="#qr-section" class="side-btn" title="Workplace QR Code">
                                <i data-lucide="qr-code"></i>
                            </a>
                            <a href="#approvals-section" class="side-btn" title="Pending Approvals">
                                <i data-lucide="user-check"></i>
                            </a>
                            <a href="#leaves-section" class="side-btn" title="Leave Requests">
                                <i data-lucide="calendar-clock"></i>
                            </a>
                            <a href="#employees-section" class="side-btn" title="Employees & Payroll">
                                <i data-lucide="users"></i>
                            </a>
                        @else
                            <a href="#scanner-section" class="side-btn" title="Scan QR">
                                <i data-lucide="scan-line"></i>
                            </a>
                            <a href="#leave-section" class="side-btn" title="Request Leave">
                                <i data-lucide="calendar-plus"></i>
                            </a>
                            <a href="#history-section" class="side-btn" title="Attendance Logs">
                                <i data-lucide="file-spreadsheet"></i>
                            </a>
                        @endif
                    </div>

                    <div class="sidebar-divider"></div>

                    <div class="sidebar-group">
                        <a href="{{ route('password.form') }}"
                           class="side-btn {{ request()->routeIs('password.form') ? 'active' : '' }}"
                           title="Change Password">
                            <i data-lucide="shield-check"></i>
                        </a>
                    </div>

                    <div class="sidebar-bottom">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="side-btn" title="Logout">
                                <i data-lucide="log-out"></i>
                            </button>
                        </form>
                    </div>
                </aside>

                {{-- Main Content Area --}}
                <div class="main-area">
                    <header class="topbar no-print">
                        <a href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('dashboard') }}" class="brand">
                            <span>ATTENDANCE</span>
                            
                        </a>

                        <div class="topbar-search">
                            <i data-lucide="search"></i>
                            <input type="text" id="global-quick-search" placeholder="Quick Search...">
                        </div>

                        <div class="topbar-right">
                            <button type="button" class="icon-pill-btn" data-theme-toggle title="Toggle Light/Dark Mode"></button>

                            <div class="user-chip">
                                <div class="user-avatar">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </div>
                                <div class="user-meta">
                                    <span class="user-name">{{ auth()->user()->name }}</span>
                                    <span class="user-email">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </header>

                    @if (session('success'))
                        <div class="alert alert-success no-print">
                            <i data-lucide="check-circle-2"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-error no-print">
                            <i data-lucide="alert-circle"></i>
                            <div>
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        @endif
    @else
        <div class="auth-page">
            <div class="auth-theme-corner">
                <button type="button" class="icon-pill-btn" data-theme-toggle title="Toggle Light/Dark Mode"></button>
            </div>
            @yield('content')
        </div>
    @endauth

    @stack('scripts')
</body>
</html>