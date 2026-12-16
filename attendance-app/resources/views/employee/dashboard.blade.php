@extends('layouts.app')
@section('title', 'Employee Dashboard — My Attendance')

@section('content')
<div class="breadcrumb">
    <span>ATTENDANCE</span>
    <span>/</span>
    <span class="current">My Attendance</span>
</div>

{{-- Row 1: Hero Bento (Live Clock Card + 3x2 Personal KPI Cards) --}}
<section class="hero-bento">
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
            <div class="clock-today">Today's Shift:</div>
            <div id="live-date" class="clock-date">Loading date...</div>
            <div class="card-subtitle" style="margin-top: 4px;">
                {{ \Carbon\Carbon::parse(auth()->user()->shift_start)->format('h:i A') }}
                –
                {{ \Carbon\Carbon::parse(auth()->user()->shift_end)->format('h:i A') }}
                (Rest: {{ auth()->user()->rest_day }})
            </div>
        </div>

        <a href="#scanner-section" class="btn btn-primary btn-block">
            <i data-lucide="scan-line"></i>
            Scan Workplace QR
        </a>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $stats['days_worked'] }}</div>
                <div class="kpi-icon"><i data-lucide="briefcase"></i></div>
            </div>
            <div>
                <div class="kpi-title">Days Worked</div>
                <div class="kpi-meta">
                    <span class="meta-dot up">✓</span>
                    <span>For {{ $month }}</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $stats['rest_days'] }}</div>
                <div class="kpi-icon"><i data-lucide="coffee"></i></div>
            </div>
            <div>
                <div class="kpi-title">Rest Days</div>
                <div class="kpi-meta">
                    <span class="meta-dot info">•</span>
                    <span>Every {{ auth()->user()->rest_day }}</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $stats['approved_leave_days'] }}</div>
                <div class="kpi-icon"><i data-lucide="calendar-check"></i></div>
            </div>
            <div>
                <div class="kpi-title">Approved Leaves</div>
                <div class="kpi-meta">
                    <span class="meta-dot up">✓</span>
                    <span>Excused from absents</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $stats['absent_days'] }}</div>
                <div class="kpi-icon"><i data-lucide="user-x"></i></div>
            </div>
            <div>
                <div class="kpi-title">Absents</div>
                <div class="kpi-meta">
                    <span class="meta-dot down">!</span>
                    <span>Unexcused past days</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $stats['total_late_minutes'] }}</div>
                <div class="kpi-icon"><i data-lucide="clock-alert"></i></div>
            </div>
            <div>
                <div class="kpi-title">Total Late (mins)</div>
                <div class="kpi-meta">
                    <span class="meta-dot down">•</span>
                    <span>Minutes past shift start</span>
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <div class="kpi-value">{{ $stats['total_ot_hours'] }}h</div>
                <div class="kpi-icon"><i data-lucide="zap"></i></div>
            </div>
            <div>
                <div class="kpi-title">Total Overtime</div>
                <div class="kpi-meta">
                    <span class="meta-dot up">+</span>
                    <span>{{ $stats['total_ot_minutes'] }} total mins</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Row 2: Live QR Scanner + Leave Request Form --}}
<section class="grid-2">
    <div id="scanner-section" class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">QR Time In / Time Out</h2>
                <p class="card-subtitle">Point your camera at the active workplace QR code</p>
            </div>
            @if ($todayLog && $todayLog->time_out)
                <span class="badge badge-approved">Shift Completed</span>
            @elseif ($todayLog)
                <span class="badge badge-pending">Timed In</span>
            @else
                <span class="badge badge-rejected">Not Timed In</span>
            @endif
        </div>

        {{-- Today's Status Summary --}}
        <div class="form-row" style="margin-bottom: 14px;">
            <div class="kpi-card" style="padding: 14px;">
                <div class="card-subtitle">Today's Time In</div>
                <div style="font-size: 1.15rem; font-weight: 700; margin-top: 2px;">
                    {{ $todayLog && $todayLog->time_in ? $todayLog->time_in->format('h:i A') : '--:--' }}
                </div>
            </div>
            <div class="kpi-card" style="padding: 14px;">
                <div class="card-subtitle">Today's Time Out</div>
                <div style="font-size: 1.15rem; font-weight: 700; margin-top: 2px;">
                    {{ $todayLog && $todayLog->time_out ? $todayLog->time_out->format('h:i A') : '--:--' }}
                </div>
            </div>
        </div>

        <div class="inline-actions">
            <button type="button" id="start-scan-btn" class="btn btn-primary btn-block">
                <i data-lucide="camera"></i>
                Start Camera Scanner
            </button>
            <button type="button" id="stop-scan-btn" class="btn btn-danger btn-block hidden">
                <i data-lucide="camera-off"></i>
                Stop Camera
            </button>
        </div>

        <div id="qr-reader" data-scan-url="{{ route('attendance.scan') }}"></div>
        <div id="scan-result" class="hidden"></div>
    </div>

    <div id="leave-section" class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Request Time-Off / Leave</h2>
                <p class="card-subtitle">Submitted requests go directly to admin for approval</p>
            </div>
        </div>

        <form action="{{ route('leaves.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="leave_type">Leave Type</label>
                <select id="leave_type" name="leave_type" required>
                    <option value="Sick Leave">Sick Leave</option>
                    <option value="Vacation Leave">Vacation Leave</option>
                    <option value="Emergency Leave">Emergency Leave</option>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" required>
                </div>

                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" required>
                </div>
            </div>

            <div class="form-group">
                <label for="reason">Reason</label>
                <textarea id="reason" name="reason" placeholder="Briefly explain your leave request..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <i data-lucide="send"></i>
                Submit Leave Request
            </button>
        </form>
    </div>
</section>

{{-- Row 3: Monthly Attendance Logs & Personal Excel Export --}}
<section id="history-section" class="card">
    <div class="table-toolbar">
        <div>
            <h2 class="card-title">Attendance History ({{ $month }})</h2>
            <p class="card-subtitle">Filter by month or download your personal attendance sheet</p>
        </div>

        <div class="toolbar-controls">
            <form action="{{ route('dashboard') }}" method="GET" class="inline-actions">
                <input type="month" name="month" value="{{ $month }}" class="inline-input" required>
                <button type="submit" class="btn btn-secondary">
                    <i data-lucide="filter"></i>
                    Filter
                </button>
            </form>

            <a href="{{ route('export.employee', ['month' => $month]) }}" class="btn btn-primary">
                <i data-lucide="file-spreadsheet"></i>
                Export (.xlsx)
            </a>
        </div>
    </div>

    @if ($logs->isEmpty())
        <p class="card-subtitle">No attendance logs recorded for {{ $month }} yet.</p>
    @else
        <div class="table-responsive">
            <table id="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Late (mins)</th>
                        <th>OT (mins)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr data-search="{{ $log->log_date }} {{ $log->status }}">
                            <td><strong>{{ \Carbon\Carbon::parse($log->log_date)->format('M d, Y (D)') }}</strong></td>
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

{{-- Row 4: Recent Leave Requests --}}
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">My Recent Leave Requests</h2>
            <p class="card-subtitle">Track approval status from management</p>
        </div>
    </div>

    @if ($leaveRequests->isEmpty())
        <p class="card-subtitle">You haven't submitted any leave requests yet.</p>
    @else
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Dates</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($leaveRequests as $leave)
                        <tr>
                            <td><strong>{{ $leave->leave_type }}</strong></td>
                            <td>{{ $leave->start_date->format('M d') }} – {{ $leave->end_date->format('M d, Y') }}</td>
                            <td>{{ $leave->reason }}</td>
                            <td>
                                <span class="badge badge-{{ $leave->status }}">{{ $leave->status }}</span>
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
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
    <script src="{{ asset('js/scanner.js') }}" defer></script>
@endpush