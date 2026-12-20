<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password');
    }

    public function update(Request $request)
    {
        // Bcrypt hanya membaca 72 bait pertama, jadi password lebih panjang ditolak.
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults(), 'max:72'],
        ], [
            'current_password.current_password' => 'The current password is incorrect.',
            'password.different' => 'The new password must be different from the current one.',
            'password.confirmed' => 'The new passwords do not match.',
        ], ['password' => 'new password']);

        $forced = $request->user()->must_change_password;
        $request->user()->update(['password_hash' => Hash::make($data['password']), 'must_change_password' => false]);
        $request->session()->regenerate();

        return redirect()->route($forced ? 'dashboard' : 'password.edit')->with('status', 'Password changed. Other devices have been signed out.');
    }
}
