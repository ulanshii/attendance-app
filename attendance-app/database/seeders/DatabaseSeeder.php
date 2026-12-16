<?php

namespace Database\Seeders;

use App\Models\QrCode;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'RAIN',
            'email' => 'raincea21@gmail.com',
            'password' => Hash::make('Chuchii@112005'),
            'role' => 'admin',
            'status' => 'approved',
            'shift_start' => '08:00:00',
            'shift_end' => '17:00:00',
            'rest_day' => 'Sunday',
            'daily_rate' => 0,
        ]);

        QrCode::create([
            'token' => 'ATTENDANCE-' . strtoupper(Str::random(10)),
            'is_active' => true,
        ]);
    }
}