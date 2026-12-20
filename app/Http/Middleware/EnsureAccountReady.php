<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountReady
{
    /** Tamatkan sesi akaun yang dinyahaktifkan, dan wajibkan password sementara ditukar. */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['account' => 'This account has been deactivated.']);
        }
        if ($user->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
