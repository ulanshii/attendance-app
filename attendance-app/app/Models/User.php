<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'password',
        'role',
        'status',
        'shift_start',
        'shift_end',
        'rest_day',
        'daily_rate',
        'approved_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'approved_at' => 'datetime',
        ];
    }

    public function attendanceLogs()
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function countAbsentsForMonth(?int $year = null, ?int $month = null, int $cutoffHour = 18): int
    {
        if ($this->status !== 'approved') {
            return 0;
        }

        $now = Carbon::now();
        $year = $year ?? $now->year;
        $month = $month ?? $now->month;

        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();

        // Future month -> 0 absents
        if ($monthStart->gt($now->copy()->startOfDay())) {
            return 0;
        }

        // Use the employee's shift_end if set, otherwise fallback to 18:00 (6:00 PM)
        $cutoffTimeStr = !empty($this->shift_end) ? $this->shift_end : sprintf('%02d:00:00', $cutoffHour);
        $todayCutoff = Carbon::parse($now->toDateString() . ' ' . $cutoffTimeStr);

        // Current month -> only count today after shift_end has passed
        if ($monthEnd->gte($now->copy()->startOfDay())) {
            $endDate = $now->gte($todayCutoff)
                ? $now->copy()->startOfDay()
                : $now->copy()->subDay()->startOfDay();
        } else {
            $endDate = $monthEnd;
        }

        // Start counting from approved_at (fallback to created_at for older approved users)
        $effectiveJoin = ($this->approved_at ?? $this->created_at)->copy();
        $joinCutoff = Carbon::parse($effectiveJoin->toDateString() . ' ' . $cutoffTimeStr);
        $joinedDay = $effectiveJoin->gte($joinCutoff)
            ? $effectiveJoin->copy()->addDay()->startOfDay()
            : $effectiveJoin->copy()->startOfDay();

        $startDate = $joinedDay->gt($monthStart) ? $joinedDay : $monthStart;

        if ($startDate->gt($endDate)) {
            return 0;
        }

        // Dates with an attendance log
        $presentDates = $this->attendanceLogs()
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->flip();

        // Dates covered by approved leave requests
        $leaveDates = collect();
        $approvedLeaves = $this->leaveRequests()
            ->where('status', 'approved')
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->get(['start_date', 'end_date']);

        foreach ($approvedLeaves as $leave) {
            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $leaveDay) {
                $leaveDates->put($leaveDay->toDateString(), true);
            }
        }

        $restDay = strtolower(trim($this->rest_day ?? 'Sunday'));
        $absents = 0;

        for ($day = $startDate->copy(); $day->lte($endDate); $day->addDay()) {
            // Skip the employee's rest_day (matches full name like "Sunday" or short like "Sun")
            if (strtolower($day->format('l')) === $restDay || strtolower($day->format('D')) === $restDay) {
                continue;
            }

            $dateStr = $day->toDateString();
            if (!$presentDates->has($dateStr) && !$leaveDates->has($dateStr)) {
                $absents++;
            }
        }

        return $absents;
    }
}