<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['account' => ['required', 'string', 'max:50'], 'password' => ['required', 'string']]);
        if (! Auth::attempt(['matric_staff_no' => $data['account'], 'password' => $data['password'], 'is_active' => true])) {
            return back()->withErrors(['account' => 'Incorrect Matric / Staff No. or password.'])->onlyInput('account');
        }
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have signed out successfully.');
    }
}
