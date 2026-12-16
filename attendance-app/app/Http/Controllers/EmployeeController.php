<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeController extends Controller
{
    public function dashboard(Request $request)
    {
        $tz = config('app.timezone');
        $month = $request->query('month', Carbon::now($tz)->format('Y-m'));

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = Carbon::now($tz)->format('Y-m');
        }

        $user = Auth::user();
        $todayStr = Carbon::now($tz)->toDateString();

        $todayLog = AttendanceLog::where('user_id', $user->id)
            ->where('log_date', $todayStr)
            ->first();

        $stats = self::calculateMonthlyStats($user, $month);

        $leaveRequests = LeaveRequest::where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get();

        return view('employee.dashboard', [
            'month' => $month,
            'todayLog' => $todayLog,
            'stats' => $stats,
            'logs' => $stats['logs'],
            'leaveRequests' => $leaveRequests,
        ]);
    }

    public static function calculateMonthlyStats(User $user, string $month): array
    {
        $tz = config('app.timezone');
        $startOfMonth = Carbon::createFromFormat('Y-m', $month, $tz)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $today = Carbon::now($tz)->startOfDay();

        $logs = AttendanceLog::where('user_id', $user->id)
            ->whereBetween('log_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderBy('log_date', 'desc')
            ->get();

        $logsByDate = $logs->keyBy('log_date');

        $approvedLeaves = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $endOfMonth->toDateString())
            ->whereDate('end_date', '>=', $startOfMonth->toDateString())
            ->get();

        $daysWorked = 0;
        $restDays = 0;
        $approvedLeaveDays = 0;
        $absentDays = 0;

        $calcEnd = $endOfMonth->lt($today) ? $endOfMonth : $today;

        $joinSource = $user->approved_at ?? $user->created_at;
        $effectiveJoin = $joinSource
            ? $joinSource->copy()->timezone($tz)->startOfDay()
            : $startOfMonth->copy();

        $calcStart = $effectiveJoin->gt($startOfMonth) ? $effectiveJoin : $startOfMonth->copy();

        if ($calcStart->lte($calcEnd)) {
            $cursor = $calcStart->copy();

            while ($cursor->lte($calcEnd)) {
                $dateStr = $cursor->toDateString();

                if ($logsByDate->has($dateStr)) {
                    $daysWorked++;
                } elseif (strcasecmp($cursor->format('l'), (string) $user->rest_day) === 0) {
                    $restDays++;
                } else {
                    $onLeave = $approvedLeaves->contains(function ($leave) use ($cursor) {
                        return $cursor->between($leave->start_date, $leave->end_date);
                    });

                    if ($onLeave) {
                        $approvedLeaveDays++;
                    } elseif ($user->status === 'approved' && $cursor->lt($today)) {
                        $absentDays++;
                    }
                }

                $cursor->addDay();
            }
        }

        $totalLateMinutes = (int) $logs->sum('late_minutes');
        $totalOtMinutes = (int) $logs->sum('overtime_minutes');

        return [
            'logs' => $logs,
            'days_worked' => $daysWorked,
            'rest_days' => $restDays,
            'approved_leave_days' => $approvedLeaveDays,
            'absent_days' => $absentDays,
            'total_late_minutes' => $totalLateMinutes,
            'total_ot_minutes' => $totalOtMinutes,
            'total_ot_hours' => round($totalOtMinutes / 60, 2),
        ];
    }
}