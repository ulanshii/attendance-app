<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportController extends Controller
{
    public function exportEmployee(Request $request)
    {
        $tz = config('app.timezone');
        $month = $request->query('month', Carbon::now($tz)->format('Y-m'));

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = Carbon::now($tz)->format('Y-m');
        }

        $user = Auth::user();
        $stats = EmployeeController::calculateMonthlyStats($user, $month);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('My Attendance');

        $sheet->setCellValue('A1', "Attendance Report: {$user->name} ({$month})");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = ['Date', 'Time In', 'Time Out', 'Late (mins)', 'OT (mins)', 'Status'];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:F3')->getFont()->setBold(true);

        $row = 4;
        foreach ($stats['logs'] as $log) {
            $sheet->fromArray([
                $log->log_date,
                $log->time_in ? $log->time_in->format('h:i A') : '--',
                $log->time_out ? $log->time_out->format('h:i A') : '--',
                $log->late_minutes,
                $log->overtime_minutes,
                $log->status,
            ], null, "A{$row}");
            $row++;
        }

        $row += 1;
        $sheet->setCellValue("A{$row}", 'Monthly Summary');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $summaryRows = [
            ['Days Worked', $stats['days_worked']],
            ['Rest Days', $stats['rest_days']],
            ['Approved Leaves', $stats['approved_leave_days']],
            ['Absents', $stats['absent_days']],
            ['Total Late (mins)', $stats['total_late_minutes']],
            ['Total OT (hrs)', $stats['total_ot_hours']],
        ];
        $sheet->fromArray($summaryRows, null, 'A' . ($row + 1));

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Attendance_{$user->name}_{$month}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPayroll(Request $request)
    {
        $tz = config('app.timezone');
        $month = $request->query('month', Carbon::now($tz)->format('Y-m'));

        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = Carbon::now($tz)->format('Y-m');
        }

        $employees = User::where('role', 'employee')
            ->where('status', 'approved')
            ->orderBy('name')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Payroll Summary');

        $sheet->setCellValue('A1', "Payroll Summary ({$month})");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = [
            'Employee Name',
            'Email',
            'Daily Rate (PHP)',
            'Days Worked',
            'Approved Leaves',
            'Absents',
            'Total Late (mins)',
            'Total OT (hrs)',
            'Basic Pay (PHP)',
            'OT Pay 1.25x (PHP)',
            'Late Deduction (PHP)',
            'Net Pay (PHP)',
        ];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:L3')->getFont()->setBold(true);

        $row = 4;
        foreach ($employees as $emp) {
            $stats = EmployeeController::calculateMonthlyStats($emp, $month);

            $dailyRate = (float) $emp->daily_rate;
            $hourlyRate = $dailyRate / 8;
            $perMinuteRate = $hourlyRate / 60;

            $basicPay = round($stats['days_worked'] * $dailyRate, 2);
            $otPay = round(($stats['total_ot_minutes'] / 60) * $hourlyRate * 1.25, 2);
            $lateDeduction = round($stats['total_late_minutes'] * $perMinuteRate, 2);
            $netPay = round(max(0, $basicPay + $otPay - $lateDeduction), 2);

            $sheet->fromArray([
                $emp->name,
                $emp->email,
                $dailyRate,
                $stats['days_worked'],
                $stats['approved_leave_days'],
                $stats['absent_days'],
                $stats['total_late_minutes'],
                $stats['total_ot_hours'],
                $basicPay,
                $otPay,
                $lateDeduction,
                $netPay,
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Payroll_{$month}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}