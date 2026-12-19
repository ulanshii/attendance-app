<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'employee_id' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $loginInput = trim($credentials['employee_id']);

        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            // Only admins can sign in using an email
            $authenticated = Auth::attempt([
                'email' => strtolower($loginInput),
                'password' => $credentials['password'],
                'role' => 'admin',
            ]);
        } else {
            // Admins (ADMIN-01) and employees (EMP-001) can sign in using their ID
            $authenticated = Auth::attempt([
                'employee_id' => strtoupper($loginInput),
                'password' => $credentials['password'],
            ]);
        }

        if ($authenticated) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            if ($user->status !== 'approved') {
                return redirect()->route('pending');
            }

            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'employee_id' => 'Invalid Employee ID or password. (Employees must sign in with their Employee ID.)',
        ])->onlyInput('employee_id');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        // Auto-generate EMP-001, EMP-002, EMP-003...
        $lastNumber = User::where('employee_id', 'like', 'EMP-%')
            ->pluck('employee_id')
            ->map(fn ($id) => (int) substr($id, 4))
            ->max() ?? 0;

        $nextEmployeeId = 'EMP-' . str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);

        $user = User::create([
            'employee_id' => $nextEmployeeId,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'employee',
            'status' => 'pending',
        ]);

        Auth::login($user);

        return redirect()->route('pending');
    }

    public function showPending()
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->status === 'approved') {
            return redirect()->route('dashboard');
        }

        return view('auth.pending', ['status' => $user->status]);
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'new_password' => ['required', 'min:6', 'confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}