<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->enum('role', ['admin', 'employee'])->default('employee')->after('email');
        $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->after('role');
        $table->time('shift_start')->default('08:00:00')->after('status');
        $table->time('shift_end')->default('17:00:00')->after('shift_start'); // 8h work + 1h break
        $table->string('rest_day')->default('Sunday')->after('shift_end');
        $table->decimal('daily_rate', 10, 2)->default(0)->after('rest_day'); // For admin payroll
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['role', 'status', 'shift_start', 'shift_end', 'rest_day', 'daily_rate']);
    });
}
};
