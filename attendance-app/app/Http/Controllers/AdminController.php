<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\LeaveRequest;
use App\Models\QrCode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $tz = config('app.timezone');
        $today = Carbon::now($tz);
        $todayStr =$today->toDateString();
        $currentMonth =$today->format('Y-m');

        $pendingUsers = User::where('role', 'employee')
            ->where('status', 'pending')
            ->latest()
            ->get();

        $employees = User::where('role', 'employee')
            ->where('status', 'approved')
            ->orderBy('name')
            ->get();

        $pendingLeaves = LeaveRequest::with('user')
            ->where('status', 'pending')
            ->latest()
            ->get();

        $activeQr = QrCode::where('is_active', true)->latest()->first();

        // Today's Live KPI Stats
        $todayLogs = AttendanceLog::with('user')
            ->where('log_date', $todayStr)
            ->orderBy('time_in', 'desc')
            ->get();

        $totalEmployees =$employees->count();
        $onTimeToday =$todayLogs->where('status', 'Present')->count();
        $lateToday =$todayLogs->where('status', 'Late')->count();

        $onLeaveToday = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr)
            ->count();

        $absentToday = max(0,$totalEmployees - $todayLogs->count() -$onLeaveToday);

        $kpis = [
            'total_employees' => $totalEmployees,
            'on_time' => $onTimeToday,
            'absent' => $absentToday,
            'late' => $lateToday,
            'pending_approvals' => $pendingUsers->count(),
            'time_off' => $onLeaveToday,
            'pending_leaves' => $pendingLeaves->count(),
        ];

        // Last 7 Days Attendance Rate for the Chart
        $chartLabels = [];$chartRates = [];

        for ($i = 6; $i >= 0; $i--) {$date = $today->copy()->subDays($i);
            $count = AttendanceLog::where('log_date',$date->toDateString())->count();
            $rate =$totalEmployees > 0 ? round(($count / $totalEmployees) * 100) : 0;

            $chartLabels[] =$date->format('d M');
            $chartRates[] =$rate;
        }

        return view('admin.dashboard', compact(
            'pendingUsers',
            'employees',
            'pendingLeaves',
            'activeQr',
            'todayLogs',
            'kpis',
            'chartLabels',
            'chartRates',
            'currentMonth'
        ));
    }

    public function approveUser(User $user)
{
    $user->update([
        'status' => 'approved',
        'approved_at' => now(),
    ]);

    return back()->with('success', "{$user->name} has been approved.");
}

public function rejectUser(User $user)
{
    $user->update([
        'status' => 'rejected',
        'approved_at' => null,
    ]);

    return back()->with('success', "{$user->name} has been rejected.");
}

    public function updateEmployee(Request $request, User$user)
    {
        $data =$request->validate([
            'shift_start' => ['required'],
            'shift_end' => ['required'],
            'rest_day' => ['required', 'string'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $user->update($data);

        return back()->with('success', "Updated schedule & rate for {$user->name}.");
    }

    public function regenerateQr()
    {
        QrCode::where('is_active', true)->update(['is_active' => false]);

        QrCode::create([
            'token' => 'ATTENDANCE-' . strtoupper(Str::random(12)),
            'is_active' => true,
        ]);

        return back()->with('success', 'New workplace QR generated. The previous QR is now invalid.');
    }

    public function resetAttendance(User $user)
    {
        if ($user->role === 'admin') {
            return back()->with('error', 'Cannot reset attendance for an admin account.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            $user->attendanceLogs()->delete();

            $user->update([
                'approved_at' => now(),
            ]);
        });

        return back()->with('success', "{$user->name}'s worked days have been reset to 0.");
    }
}