<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\QrCode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function scan(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'scanned_at' => ['required', 'date'], // Captured on the phone the exact second QR is detected
        ]);

        // 1. Verify the scanned QR matches the currently active workplace QR
        $validQr = QrCode::where('token', $data['token'])
            ->where('is_active', true)
            ->first();

        if (!$validQr) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or expired QR code. Please scan the latest workplace QR.',
            ], 422);
        }

        // 2. Use the phone's exact scan timestamp (converted to app timezone)
        $tz = config('app.timezone');
        $scanTime = Carbon::parse($data['scanned_at'])->setTimezone($tz);

        // Basic anti-cheat: block timestamps more than 5 minutes in the future
        if ($scanTime->gt(Carbon::now($tz)->addMinutes(5))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Device clock is ahead of server time. Please set your phone time to Automatic.',
            ], 422);
        }

        $user = Auth::user();
        $logDate = $scanTime->toDateString();

        $log = AttendanceLog::where('user_id', $user->id)
            ->where('log_date', $logDate)
            ->first();

        // 3A. TIME IN (No record yet for this date)
        if (!$log) {
            $shiftStart = Carbon::parse("{$logDate} {$user->shift_start}", $tz);
            $lateMinutes = 0;

            if ($scanTime->gt($shiftStart)) {
                $lateMinutes = abs((int) floor($shiftStart->diffInMinutes($scanTime)));
            }

            $log = AttendanceLog::create([
                'user_id' => $user->id,
                'log_date' => $logDate,
                'time_in' => $scanTime,
                'late_minutes' => $lateMinutes,
                'overtime_minutes' => 0,
                'status' => $lateMinutes > 0 ? 'Late' : 'Present',
            ]);

            return response()->json([
                'status' => 'success',
                'action' => 'time_in',
                'message' => $lateMinutes > 0
                    ? "Timed IN at {$scanTime->format('h:i A')} ({$lateMinutes} min(s) late)."
                    : "Timed IN on time at {$scanTime->format('h:i A')}.",
                'log' => $log,
            ]);
        }

        // 3B. TIME OUT (Already timed in, not yet timed out)
        if (is_null($log->time_out)) {
            // Prevent accidental double-scan within 60 seconds of timing in
            if (abs($log->time_in->diffInSeconds($scanTime)) < 60) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You just timed in! Wait at least 1 minute before timing out.',
                ], 422);
            }

            // Shift end already reflects 8h work + 1h break (e.g., 08:00 to 17:00)
            $shiftStart = Carbon::parse("{$logDate} {$user->shift_start}", $tz);
            $shiftEnd = Carbon::parse("{$logDate} {$user->shift_end}", $tz);

            // Support graveyard/overnight shifts where shift_end is after midnight
            if ($shiftEnd->lte($shiftStart)) {
                $shiftEnd->addDay();
            }

            $overtimeMinutes = 0;
            if ($scanTime->gt($shiftEnd)) {
                $overtimeMinutes = abs((int) floor($shiftEnd->diffInMinutes($scanTime)));
            }

            $log->update([
                'time_out' => $scanTime,
                'overtime_minutes' => $overtimeMinutes,
            ]);

            $otHours = round($overtimeMinutes / 60, 2);

            return response()->json([
                'status' => 'success',
                'action' => 'time_out',
                'message' => $overtimeMinutes > 0
                    ? "Timed OUT at {$scanTime->format('h:i A')} (OT: {$otHours} hr(s))."
                    : "Timed OUT at {$scanTime->format('h:i A')}.",
                'log' => $log,
            ]);
        }

        // 3C. Already completed both Time In and Time Out today
        return response()->json([
            'status' => 'info',
            'message' => 'You have already completed your Time In and Time Out for today.',
        ], 409);
    }
}