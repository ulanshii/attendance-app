@extends('layouts.app')
@section('title', 'Admin Dashboard — Attendance Insights')

@section('content')
<div class="breadcrumb no-print">
    <span>ATTENDANCE</span>
    <span>/</span>
    <span class="current">Attendance Insights</span>
</div>

{{-- Row 1: Hero Bento (Live Clock Card + 3x2 KPI Cards) --}}
<section class="hero-bento no-print">
    <div class="card clock-card">
        <div class="clock-top">
            <div class="clock-sun">
                <i data-lucide="sun"></i>
            </div>
            <div>
                <div id="live-clock" class="clock-time">--:--:--</div>
                <div class="clock-label">Realtime Insight</div>
            </div>
        </div>

        <div class="clock-date-block">
            <div class="clock-today">Today:</div>
            <div id="live-date" class="clock-date">Loading date...</div>
        </div>

        <a href="#qr-section" class="btn btn-primary btn-block">
            <i data-lucide="qr-code"></i>
            Workplace QR Code
        </a>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $kpis['total_employees'] }}</div>
                <div class="kpi-icon"><i data-lucide="users"></i></div>
            </div>
            <div>
                <div class="kpi-title">Total Employees</div>
                <div class="kpi-meta">
                    <span class="meta-dot up">+</span>
                    <span>{{ $kpis['pending_approvals'] }} pending approval</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $kpis['on_time'] }}</div>
                <div class="kpi-icon"><i data-lucide="clock-4"></i></div>
            </div>
            <div>
                <div class="kpi-title">On Time</div>
                <div class="kpi-meta">
                    <span class="meta-dot up">✓</span>
                    <span>Timed in before shift start</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $kpis['absent'] }}</div>
                <div class="kpi-icon"><i data-lucide="cloud-off"></i></div>
            </div>
            <div>
                <div class="kpi-title">Not Timed In</div>
                <div class="kpi-meta">
                    <span class="meta-dot down">!</span>
                    <span>Excluding approved leaves</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $kpis['late'] }}</div>
                <div class="kpi-icon"><i data-lucide="history"></i></div>
            </div>
            <div>
                <div class="kpi-title">Late Arrival</div>
                <div class="kpi-meta">
                    <span class="meta-dot down">•</span>
                    <span>Logged past shift start</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $kpis['pending_approvals'] }}</div>
                <div class="kpi-icon"><i data-lucide="user-plus"></i></div>
            </div>
            <div>
                <div class="kpi-title">Account Queue</div>
                <div class="kpi-meta">
                    <span class="meta-dot info">i</span>
                    <span>Waiting admin review</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $kpis['time_off'] }}</div>
                <div class="kpi-icon"><i data-lucide="calendar-days"></i></div>
            </div>
            <div>
                <div class="kpi-title">Time-off Today</div>
                <div class="kpi-meta">
                    <span class="meta-dot info">•</span>
                    <span>{{ $kpis['pending_leaves'] }} leave request(s) pending</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Row 2: Attendance Comparison Chart + Printable Workplace QR --}}
<section class="split-row">
    <div class="card no-print">
        <div class="card-header">
            <div>
                <h2 class="card-title">Attendance Comparison Chart</h2>
                <p class="card-subtitle">Daily attendance rate across the last 7 days</p>
            </div>
            <span class="badge badge-present">Live 7-Day Trend</span>
        </div>

        <div class="chart-wrap">
            <canvas id="attendanceChart"
                    data-labels='@json($chartLabels)'
                    data-rates='@json($chartRates)'></canvas>
        </div>
    </div>

    <div id="qr-section" class="card print-qr-card text-center">
        <div class="card-header" style="justify-content: center;">
            <div>
                <h2 class="card-title">Workplace QR Code</h2>
                <p class="card-subtitle no-print">Employees scan this to Time In &amp; Time Out</p>
            </div>
        </div>

        @if ($activeQr)
            <div class="qr-stage">
                <div id="admin-qr-code" data-token="{{ $activeQr->token }}"></div>
                <div class="qr-token">{{ $activeQr->token }}</div>
            </div>
        @else
            <p class="card-subtitle">No active QR code yet. Generate one below.</p>
        @endif

        <div class="inline-actions no-print mt-2" style="justify-content: center;">
            <button type="button" id="print-qr-btn" class="btn btn-secondary">
                <i data-lucide="printer"></i>
                Print QR
            </button>

            <form action="{{ route('admin.qr.regenerate') }}" method="POST"
                  onsubmit="return confirm('Generate a new QR? The old printed QR will immediately stop working.');">
                @csrf
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="refresh-cw"></i>
                    Regenerate QR
                </button>
            </form>
        </div>
    </div>
</section>

{{-- Row 3: Pending Employee Accounts & Pending Leave Requests --}}
<section class="grid-2 no-print">
    <div id="approvals-section" class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pending Employee Approvals</h2>
                <p class="card-subtitle">Approve new registrations before they can scan</p>
            </div>
            <span class="badge badge-pending">{{ $pendingUsers->count() }} Pending</span>
        </div>

        @if ($pendingUsers->isEmpty())
            <p class="card-subtitle">All caught up — no pending registrations.</p>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingUsers as $pending)
                            <tr>
                                <td>
                                    <strong>{{ $pending->name }}</strong>
                                    <div class="card-subtitle">{{ $pending->email }}</div>
                                </td>
                                <td>{{ $pending->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="inline-actions">
                                        <form action="{{ route('admin.users.approve', $pending) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                        </form>
                                        <form action="{{ route('admin.users.reject', $pending) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div id="leaves-section" class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pending Leave Requests</h2>
                <p class="card-subtitle">Approved leaves are excluded from absent counts</p>
            </div>
            <span class="badge badge-pending">{{ $pendingLeaves->count() }} Pending</span>
        </div>

        @if ($pendingLeaves->isEmpty())
            <p class="card-subtitle">No pending leave requests right now.</p>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Type &amp; Dates</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingLeaves as $leave)
                            <tr>
                                <td>
                                    <strong>{{ $leave->user->name }}</strong>
                                    <div class="card-subtitle">{{ $leave->reason }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-pending">{{ $leave->leave_type }}</span>
                                    <div class="card-subtitle" style="margin-top: 4px;">
                                        {{ $leave->start_date->format('M d') }} – {{ $leave->end_date->format('M d, Y') }}
                                    </div>
                                </td>
                                <td>
                                    <div class="inline-actions">
                                        <form action="{{ route('admin.leaves.approve', $leave) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                        </form>
                                        <form action="{{ route('admin.leaves.reject', $leave) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

{{-- Row 4: Employees, Shift Schedules & Payroll Export --}}
<section id="employees-section" class="card no-print">
    <div class="table-toolbar">
        <div>
            <h2 class="card-title">Employees &amp; Payroll Configuration</h2>
            <p class="card-subtitle">Set individual shifts (8h work + 1h break), rest days, and daily rates</p>
        </div>

        <div class="toolbar-controls">
            <input type="text" id="employee-search" class="inline-input" placeholder="Search employee..." style="min-width: 180px;">

            <form action="{{ route('admin.export.payroll') }}" method="GET" class="inline-actions">
                <input type="month" name="month" value="{{ $currentMonth }}" class="inline-input" required>
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="file-spreadsheet"></i>
                    Export Payroll (.xlsx)
                </button>
            </form>
        </div>
    </div>

    @if ($employees->isEmpty())
        <p class="card-subtitle">No approved employees yet.</p>
    @else
        <div class="table-responsive">
            <table id="employees-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Shift Start</th>
                        <th>Shift End</th>
                        <th>Rest Day</th>
                        <th>Daily Rate (PHP)</th>
                        <th>Save</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($employees as $emp)
                        <tr data-search="{{ $emp->name }} {{ $emp->email }}">
                            <td>
                                <strong>{{ $emp->name }}</strong>
                                <div class="card-subtitle">{{ $emp->email }}</div>
                            </td>
                            <td colspan="5">
                    <!-- Form 1: Your existing Update button -->
                    <form action="{{ route('admin.users.update', $emp) }}" method="POST" class="inline-actions" style="justify-content: space-between;">
                        @csrf
                        <input type="time" name="shift_start" value="{{ substr($emp->shift_start, 0, 5) }}" class="inline-input" required>
                        <input type="time" name="shift_end" value="{{ substr($emp->shift_end, 0, 5) }}" class="inline-input" required>
                        <select name="rest_day" class="inline-input" required>
                            @foreach (['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day)
                                <option value="{{ $day }}" {{ $emp->rest_day === $day ? 'selected' : '' }}>{{ $day }}</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" min="0" name="daily_rate" value="{{ $emp->daily_rate }}" class="inline-input" style="max-width: 115px;" required>
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <i data-lucide="save"></i>
                            Update
                        </button>
                    </form>

                    <!-- Form 2: New Reset Days Worked button -->
                    <form
                        action="{{ route('admin.users.reset-attendance', $emp) }}"
                        method="POST"
                        style="margin-top: 8px; display: flex; justify-content: flex-end;"
                        onsubmit="return confirm('Reset all worked days for this employee to 0? This cannot be undone.');"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="btn btn-sm"
                            style="background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.35);"
                        >
                            <i data-lucide="rotate-ccw"></i>
                            Reset Days Worked
                        </button>
                    </form>
                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- Row 5: Today's Live Attendance Overview --}}
<section class="card no-print">
    <div class="card-header">
        <div>
            <h2 class="card-title">Today's Attendance Overview</h2>
            <p class="card-subtitle">Real-time QR scans recorded today</p>
        </div>
        <span class="badge badge-approved">{{ $todayLogs->count() }} Checked In</span>
    </div>

    @if ($todayLogs->isEmpty())
        <p class="card-subtitle">No employees have scanned in yet today.</p>
    @else
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Late (mins)</th>
                        <th>OT (mins)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($todayLogs as $log)
                        <tr>
                            <td><strong>{{ $log->user->name }}</strong></td>
                            <td>{{ $log->time_in ? $log->time_in->format('h:i A') : '--' }}</td>
                            <td>{{ $log->time_out ? $log->time_out->format('h:i A') : '--' }}</td>
                            <td>{{ $log->late_minutes }}</td>
                            <td>{{ $log->overtime_minutes }}</td>
                            <td>
                                <span class="badge {{ $log->status === 'Late' ? 'badge-late' : 'badge-present' }}">
                                    {{ $log->status }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <script src="{{ asset('js/admin.js') }}" defer></script>
@endpush