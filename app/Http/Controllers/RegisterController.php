<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Pendaftaran sendiri untuk pelajar. Akaun admin hanya dicipta oleh admin atau melalui terminal. */
class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'matric_staff_no' => ['required', 'string', 'max:50', 'unique:users,matric_staff_no'],
            'password' => ['required', 'confirmed', Password::defaults(), 'max:72'],
        ], attributes: ['matric_staff_no' => 'matric no.']);

        $user = User::create([
            'name' => trim($data['name']),
            'matric_staff_no' => trim($data['matric_staff_no']),
            'password_hash' => Hash::make($data['password']),
            'role' => 'Student',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Your account has been created. Welcome!');
    }
}
