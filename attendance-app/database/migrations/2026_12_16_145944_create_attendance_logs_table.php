<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::create('attendance_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
        $table->date('log_date');
        $table->timestamp('time_in')->nullable();  // Exact phone scan timestamp
        $table->timestamp('time_out')->nullable(); // Exact phone scan timestamp
        $table->integer('late_minutes')->default(0);
        $table->integer('overtime_minutes')->default(0);
        $table->enum('status', ['Present', 'Late', 'Absent', 'Rest Day', 'On Leave'])->default('Present');
        $table->timestamps();

        $table->unique(['user_id', 'log_date']);
    });
}

};
